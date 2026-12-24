<?php
namespace App\Services\Modules;
use App\Models\InstalledModule;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

/**
 * Secure ZIP module-package installer (v5).
 *
 * Security model (read before extending):
 * - Super admin only (users.is_admin). Upload never executes module code:
 *   nothing is included, required, autoloaded or registered by this class.
 * - Packages are extracted ONLY into storage/app/modules-quarantine/{slug}
 *   after manifest validation, path-traversal/symlink rejection, size/file
 *   caps and a static dangerous-pattern scan whose report is stored on the
 *   InstalledModule row. Activation is a separate explicit action that moves
 *   the directory to storage/app/modules/{slug}; packages with critical scan
 *   findings cannot be activated at all.
 * - The scan is a heuristic tripwire, NOT a proof of safety: obfuscated PHP
 *   can evade pattern matching. Treat activation as "running third-party
 *   code with full application privileges" and review the source manually.
 * - v6: activation requires an explicit trust confirmation, validates the
 *   package against the ModuleLoader contract, records a tree checksum
 *   (tamper detection at load time) and rolls back to quarantine when
 *   validation fails. Only ModuleLoader loads active packages; code in
 *   quarantine is never autoloaded, included or registered.
 * - v8: deep token-based scan (ModuleScanner, token_get_all on strings —
 *   package code is never executed), requested permissions = manifest
 *   declarations + permissions inferred from code, and activation can
 *   require the admin to approve that exact list. The scan is NOT a proof
 *   of safety: obfuscated PHP can evade it. See ModuleScanner.
 */
class ModulePackageInstaller
{
    public const CORE_VERSION = '9.0.0';
    public const MAX_ZIP_BYTES = 10 * 1024 * 1024;        // 10 MB upload
    public const MAX_FILES = 500;
    public const MAX_UNCOMPRESSED_BYTES = 50 * 1024 * 1024; // zip-bomb cap
    public const MAX_FILE_BYTES = 5 * 1024 * 1024;

    /** Extensions allowed inside a package; everything else is rejected. */
    private const ALLOWED_EXTENSIONS = [
        'php', 'json', 'md', 'txt', 'css', 'js', 'html', 'htm', 'xml', 'yml', 'yaml',
        'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico', 'woff', 'woff2', 'ttf',
    ];

    /**
     * Dangerous-pattern scan: [regex, severity, label].
     * critical = blocks activation; warning = shown in the report.
     */
    private const SCAN_PATTERNS = [
        ['/\beval\s*\(/i', 'critical', 'eval()'],
        ['/\bcreate_function\s*\(/i', 'critical', 'create_function()'],
        ['/\b(shell_exec|passthru|proc_open|popen)\s*\(/i', 'critical', 'اجرای فرمان سیستم'],
        ['/(?<![\w$>:-])exec\s*\(/i', 'critical', 'exec()'],
        ['/(?<![\w$>:-])system\s*\(/i', 'critical', 'system()'],
        ['/base64_decode\s*\([^)]*\)\s*\)?\s*;/is', 'warning', 'base64_decode (بررسی دستی)'],
        ['/\bassert\s*\(\s*[\'"]/i', 'critical', 'assert() با رشته'],
        ['/\b(include|require)(_once)?\s*\(?\s*\$/i', 'critical', 'include با مسیر متغیر'],
        ['/\$\$[a-zA-Z_]/', 'warning', 'متغیر متغیر ($$)'],
        ['/\.env\b/', 'critical', 'دسترسی به فایل .env'],
        ['/\b(unlink|rmdir)\s*\(/i', 'warning', 'حذف فایل (unlink/rmdir) — باید داخل مسیر ماژول باشد'],
        ['/\b(file_put_contents|fwrite|rename|copy|move_uploaded_file)\s*\(/i', 'warning', 'نوشتن/جابه‌جایی فایل'],
        ['/\b(curl_exec|file_get_contents)\s*\(\s*[\'"]https?:/i', 'warning', 'درخواست شبکه خروجی'],
        ['/<script/i', 'warning', 'تگ script در فایل متنی/SVG'],
        ['/\bDB::(statement|unprepared)\s*\(/i', 'warning', 'SQL خام'],
        ['/\bArtisan::call\s*\(/i', 'warning', 'اجرای فرمان Artisan'],
        ['/`[^`]*\$/', 'critical', 'اجرای فرمان با backtick'],
        ['/\b(getenv|\$_ENV|\$_SERVER)\b/', 'warning', 'خواندن متغیر محیطی/سرور'],
        ['/\bconfig\s*\(\s*[\'"]app\.key/', 'critical', 'خواندن APP_KEY'],
        ['/\b(Http|Storage|DB|File)::/', 'warning', 'دسترسی مستقیم به Http/Storage/DB/File'],
        ['/\b(file_get_contents|fopen|readfile)\s*\(\s*\$/i', 'warning', 'خواندن فایل با مسیر متغیر'],
        ['/\b(register_shutdown_function|set_error_handler)\s*\(/i', 'warning', 'ثبت handler سراسری'],
        ['/\bheader\s*\(\s*[\'"]Location:/i', 'warning', 'ریدایرکت دستی با header()'],
    ];

    private function assertSuperAdmin(?User $user): void
    {
        if (!$user || $user->is_admin !== true) {
            throw new RuntimeException('فقط مدیر ارشد می‌تواند بسته ماژول نصب کند.');
        }
    }

    public function quarantineRoot(): string { return storage_path('app/modules-quarantine'); }
    public function modulesRoot(): string { return storage_path('app/modules'); }

    /**
     * Validate + scan + extract an uploaded ZIP into quarantine and record it.
     * Never activates and never executes anything from the package.
     */
    public function installToQuarantine(UploadedFile $upload, ?User $actor): InstalledModule
    {
        $this->assertSuperAdmin($actor);
        if (!$upload->isValid() || $upload->getSize() > self::MAX_ZIP_BYTES) {
            throw new RuntimeException('فایل ZIP معتبر نیست یا از سقف ۱۰ مگابایت بزرگ‌تر است.');
        }
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('افزونه zip در PHP فعال نیست.');
        }
        $zip = new ZipArchive();
        if ($zip->open($upload->getRealPath()) !== true) {
            throw new RuntimeException('فایل ZIP باز نشد.');
        }
        try {
            $entries = $this->inspectEntries($zip);
            [$manifest, $prefix] = $this->readManifest($zip, $entries);
            $this->validateManifest($manifest);
            $slug = $manifest['slug'];

            $existing = InstalledModule::where('slug', $slug)->first();
            if ($existing && $existing->isActive()) {
                throw new RuntimeException('ماژولی فعال با این slug وجود دارد؛ ابتدا آن را غیرفعال کنید.');
            }

            $findings = $this->scan($zip, $entries, $prefix);
            $dest = $this->quarantineRoot().'/'.$slug;
            $this->assertInside($dest, $this->quarantineRoot());
            // v6: keep the previous quarantined version for rollback
            // instead of deleting it outright.
            if (File::isDirectory($dest)) $this->backupDirectory($dest, $slug);
            File::ensureDirectoryExists($dest);
            try {
                $this->extract($zip, $entries, $prefix, $dest);
            } catch (\Throwable $e) {
                File::deleteDirectory($dest); // never leave a half-extracted package
                throw $e;
            }
        } finally {
            $zip->close();
        }

        $report = [
            'scanned_at' => now()->toIso8601String(),
            'scanner' => 'token_get_all (v8)',
            'files' => count($entries),
            'findings' => $findings,
            'critical' => count(array_filter($findings, fn ($f) => $f['severity'] === 'critical')),
            'warnings' => count(array_filter($findings, fn ($f) => $f['severity'] === 'warning')),
            // Permissions the admin must approve before activation.
            'requested_permissions' => ModuleScanner::requestedPermissions($manifest, $findings),
            'approved_permissions' => [],
            'disclaimer' => 'اسکن ایستا اثبات امنیت نیست؛ کد مبهم می‌تواند از آن عبور کند. پیش از فعال‌سازی کد منبع را دستی بررسی کنید.',
        ];
        $module = InstalledModule::updateOrCreate(
            ['slug' => $slug],
            [
                'name' => $manifest['name'],
                'version' => $manifest['version'],
                'core_version' => $manifest['core_version'],
                'status' => InstalledModule::STATUS_QUARANTINED,
                'path' => 'modules-quarantine/'.$slug,
                'manifest' => $manifest,
                'scan_report' => $report,
                'installed_by' => $actor->id,
                'activated_at' => null,
                'checksum' => ModuleLoader::treeChecksum($this->quarantineRoot().'/'.$slug),
                'activated_by' => null,
                'trust_confirmed_at' => null,
                'last_error' => null,
            ]
        );
        ActivityLogger::log('module.quarantine', $module, "بسته ماژول {$slug} در قرنطینه قرار گرفت ({$report['critical']} یافته بحرانی)");
        return $module;
    }

    /**
     * Move a quarantined/disabled package to modules/{slug} so ModuleLoader
     * loads it from the next request. Blocked on critical findings and
     * without an explicit trust confirmation from a super admin. Any
     * validation failure after the move rolls the package back to
     * quarantine and records last_error.
     */
    /**
     * @param  string[]|null  $approvedPermissions  permission codes the admin
     *        approved; when given (and approval is required by config) it
     *        must cover every requested permission. null keeps the legacy
     *        trust-confirmation behaviour for older callers.
     */
    public function activate(InstalledModule $module, ?User $actor, bool $trustConfirmed = false, ?array $approvedPermissions = null): InstalledModule
    {
        $this->assertSuperAdmin($actor);
        if ($module->isActive()) return $module;
        if (!$trustConfirmed) {
            throw new RuntimeException('فعال‌سازی نیازمند تأیید صریح اعتماد به کد این ماژول است؛ کد منبع و گزارش اسکن را بررسی و تأیید کنید.');
        }
        $requested = array_column(
            (array) ($module->scan_report['requested_permissions'] ?? []), 'code');
        if ($requested === [] && !empty($module->manifest['permissions'])) {
            $requested = array_values(array_filter(array_map(
                fn ($permission) => is_string($permission) ? trim($permission) : '',
                (array) $module->manifest['permissions'])));
        }
        if ($approvedPermissions !== null
            && config('arman.v8.modules.require_permission_approval', true)) {
            $missing = array_diff($requested, array_map('strval', $approvedPermissions));
            if ($missing !== []) {
                throw new RuntimeException('مجوزهای درخواستی ماژول تأیید نشده‌اند: '.implode('، ', $missing));
            }
        }
        if ($module->hasCriticalFindings()) {
            throw new RuntimeException('این بسته یافته امنیتی بحرانی دارد و قابل فعال‌سازی نیست؛ گزارش اسکن را بررسی کنید.');
        }
        $from = storage_path('app/'.$module->path);
        $to = $this->modulesRoot().'/'.$module->slug;
        $this->assertInside($from, $this->quarantineRoot());
        $this->assertInside($to, $this->modulesRoot());
        if (!File::isDirectory($from)) throw new RuntimeException('پوشه قرنطینه ماژول یافت نشد.');
        // Contract validation BEFORE anything becomes loadable.
        $problems = ModuleLoader::validatePackage($module, $from);
        if ($problems !== []) {
            throw new RuntimeException('بسته با قرارداد لودر ماژول سازگار نیست: '.implode(' ', $problems));
        }
        File::ensureDirectoryExists($this->modulesRoot());
        if (File::isDirectory($to)) $this->backupDirectory($to, $module->slug);
        if (!File::moveDirectory($from, $to)) throw new RuntimeException('انتقال ماژول انجام نشد.');
        try {
            $checksum = ModuleLoader::treeChecksum($to);
            if ($checksum === null) throw new RuntimeException('checksum ماژول محاسبه نشد.');
            $module->forceFill([
                'status' => InstalledModule::STATUS_ACTIVE,
                'path' => 'modules/'.$module->slug,
                'activated_at' => now(),
                'activated_by' => $actor->id,
                'trust_confirmed_at' => now(),
                'scan_report' => array_merge((array) $module->scan_report, [
                    'approved_permissions' => $approvedPermissions ?? $requested,
                    'permissions_approved_by' => $actor->id,
                    'permissions_approved_at' => now()->toIso8601String(),
                ]),
                'checksum' => $checksum,
                'last_error' => null,
            ])->save();
        } catch (\Throwable $e) {
            // Rollback: nothing half-active may stay in modules/.
            File::ensureDirectoryExists($this->quarantineRoot());
            if (File::isDirectory($to)) File::moveDirectory($to, $from);
            $module->forceFill([
                'status' => InstalledModule::STATUS_DISABLED,
                'path' => 'modules-quarantine/'.$module->slug,
                'last_error' => mb_substr($e->getMessage(), 0, 1000),
            ])->save();
            throw new RuntimeException('فعال‌سازی ناموفق بود و ماژول به قرنطینه برگشت: '.$e->getMessage());
        }
        ActivityLogger::log('module.activate', $module, "ماژول {$module->slug} با تأیید اعتماد فعال شد");
        return $module;
    }

    /** Move an active package back to quarantine (code stops being in modules/). */
    public function deactivate(InstalledModule $module, ?User $actor): InstalledModule
    {
        $this->assertSuperAdmin($actor);
        if (!$module->isActive()) return $module;
        $from = storage_path('app/'.$module->path);
        $to = $this->quarantineRoot().'/'.$module->slug;
        $this->assertInside($from, $this->modulesRoot());
        $this->assertInside($to, $this->quarantineRoot());
        File::ensureDirectoryExists($this->quarantineRoot());
        if (File::isDirectory($to)) File::deleteDirectory($to);
        if (File::isDirectory($from) && !File::moveDirectory($from, $to)) {
            throw new RuntimeException('غیرفعال‌سازی ماژول انجام نشد.');
        }
        $module->forceFill([
            'status' => InstalledModule::STATUS_DISABLED,
            'path' => 'modules-quarantine/'.$module->slug,
            'activated_at' => null,
        ])->save();
        ActivityLogger::log('module.deactivate', $module, "ماژول {$module->slug} غیرفعال شد");
        return $module;
    }

    /** Delete package files (only inside quarantine/modules roots) and the record. */
    public function delete(InstalledModule $module, ?User $actor): void
    {
        $this->assertSuperAdmin($actor);
        if ($module->isActive()) {
            throw new RuntimeException('ماژول فعال را ابتدا غیرفعال کنید؛ حذف مستقیم کد در حال اجرا مجاز نیست.');
        }
        $dir = storage_path('app/'.$module->path);
        // The recorded path must stay inside one of the two managed roots.
        $inside = $this->isInside($dir, $this->quarantineRoot()) || $this->isInside($dir, $this->modulesRoot());
        if (!$inside) throw new RuntimeException('مسیر ثبت‌شده ماژول خارج از پوشه‌های مجاز است؛ حذف انجام نشد.');
        if (File::isDirectory($dir)) File::deleteDirectory($dir);
        ActivityLogger::log('module.delete', $module, "ماژول {$module->slug} حذف شد");
        $module->delete();
    }

    // ---- ZIP inspection ----

    /** @return array<int,array{name:string,size:int}> validated file entries */
    private function inspectEntries(ZipArchive $zip): array
    {
        // V8 config may only tighten the hard caps, never loosen them.
        $maxFiles = min(self::MAX_FILES, max(1, (int) config('arman.v8.modules.max_files', self::MAX_FILES)));
        if ($zip->numFiles > $maxFiles) {
            throw new RuntimeException('تعداد فایل‌های بسته بیش از حد مجاز است.');
        }
        $entries = [];
        $seen = [];
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = str_replace('\\', '/', (string) ($stat['name'] ?? ''));
            if ($name === '' || str_ends_with($name, '/')) continue; // directory entry
            $this->assertSafeEntryName($name);
            // Reject symlinks/hardlinks encoded in unix external attributes.
            $opsys = 0; $attrs = 0;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attrs) && $opsys === ZipArchive::OPSYS_UNIX) {
                $mode = ($attrs >> 16) & 0xFFFF;
                $type = $mode & 0o170000;
                if ($type === 0o120000) {
                    throw new RuntimeException("فایل پیوند نمادین (symlink) در بسته مجاز نیست: {$name}");
                }
            }
            // Duplicate / case-colliding entries can smuggle a second
            // version of a file past the scan on case-insensitive disks.
            $lower = strtolower($name);
            if (isset($seen[$lower])) throw new RuntimeException("فایل تکراری در بسته: {$name}");
            $seen[$lower] = true;
            if (!empty($stat['encryption_method'])) {
                throw new RuntimeException("فایل رمزگذاری‌شده در بسته مجاز نیست: {$name}");
            }
            $size = (int) ($stat['size'] ?? 0);
            if ($size > self::MAX_FILE_BYTES) throw new RuntimeException("فایل بیش از حد بزرگ است: {$name}");
            $total += $size;
            if ($total > self::MAX_UNCOMPRESSED_BYTES) {
                throw new RuntimeException('حجم بازشده بسته بیش از حد مجاز است (احتمال zip bomb).');
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                throw new RuntimeException("پسوند فایل مجاز نیست: {$name}");
            }
            $entries[] = ['name' => $name, 'size' => $size];
        }
        if ($entries === []) throw new RuntimeException('بسته خالی است.');
        return $entries;
    }

    private function assertSafeEntryName(string $name): void
    {
        if (str_contains($name, "\0")
            || str_starts_with($name, '/')
            || preg_match('/^[a-zA-Z]:\//', $name)
            || in_array('..', explode('/', $name), true)
            || in_array('.env', explode('/', $name), true)
            || in_array('.git', explode('/', $name), true)) {
            throw new RuntimeException("مسیر ناامن در بسته: {$name}");
        }
    }

    /**
     * manifest.json at the ZIP root, or inside a single top-level folder.
     * @return array{0:array,1:string} [manifest, entry prefix to strip]
     */
    private function readManifest(ZipArchive $zip, array $entries): array
    {
        $names = array_column($entries, 'name');
        $prefix = '';
        if (!in_array('manifest.json', $names, true)) {
            $candidates = array_filter($names, fn ($n) => preg_match('#^[^/]+/manifest\.json$#', $n));
            if (count($candidates) !== 1) {
                throw new RuntimeException('فایل manifest.json در ریشه بسته (یا پوشه اصلی آن) یافت نشد.');
            }
            $manifestPath = array_values($candidates)[0];
            $prefix = substr($manifestPath, 0, -strlen('manifest.json'));
        } else {
            $manifestPath = 'manifest.json';
        }
        $raw = $zip->getFromName($manifestPath);
        $manifest = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($manifest)) throw new RuntimeException('manifest.json معتبر نیست.');
        // Every file must live under the module root (the manifest folder).
        foreach ($names as $name) {
            if ($prefix !== '' && !str_starts_with($name, $prefix)) {
                throw new RuntimeException("فایل خارج از ریشه ماژول: {$name}");
            }
        }
        return [$manifest, $prefix];
    }

    private function validateManifest(array $manifest): void
    {
        foreach (['name', 'slug', 'version', 'core_version'] as $key) {
            if (empty($manifest[$key]) || !is_string($manifest[$key])) {
                throw new RuntimeException("در manifest.json فیلد {$key} لازم است.");
            }
        }
        if (!preg_match('/^[a-z0-9][a-z0-9-]{1,63}$/', $manifest['slug'])) {
            throw new RuntimeException('slug ماژول فقط حروف کوچک انگلیسی، عدد و خط تیره می‌تواند باشد.');
        }
        if (!preg_match('/^\d+\.\d+\.\d+([-.+][0-9A-Za-z.-]+)?$/', $manifest['version'])) {
            throw new RuntimeException('نسخه ماژول باید به شکل x.y.z باشد.');
        }
        if (!$this->coreCompatible($manifest['core_version'])) {
            throw new RuntimeException('این ماژول با هسته نسخه ۶ سازگار نیست (core_version: '.$manifest['core_version'].').');
        }
        if (mb_strlen($manifest['name']) > 120) {
            throw new RuntimeException('نام ماژول بیش از حد طولانی است.');
        }
        // Reserved slugs belong to core modules / routes.
        $reserved = array_merge(array_keys((array) config('modules', [])),
            ['admin', 'api', 'install', 'account', 'checkout', 'cart', 'arman']);
        if (in_array($manifest['slug'], $reserved, true)) {
            throw new RuntimeException('این slug برای ماژول‌های هسته رزرو شده است.');
        }
        // v6 loader contract fields (all optional, validated when present).
        $namespace = $manifest['namespace'] ?? null;
        if ($namespace !== null && (!is_string($namespace)
            || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\\\\[A-Za-z_][A-Za-z0-9_]*)*\\\\?$/', $namespace))) {
            throw new RuntimeException('namespace مانیفست معتبر نیست.');
        }
        $provider = $manifest['provider'] ?? null;
        if ($provider !== null && (!is_string($provider)
            || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\\\\[A-Za-z_][A-Za-z0-9_]*)+$/', $provider))) {
            throw new RuntimeException('provider مانیفست باید نام کامل کلاس باشد.');
        }
        foreach (['routes', 'views'] as $key) {
            if (isset($manifest[$key]) && (!is_string($manifest[$key])
                || !ModuleLoader::isSafeRelativePath($manifest[$key]))) {
                throw new RuntimeException("مسیر {$key} در مانیفست ناامن است.");
            }
        }
        $autoload = $manifest['autoload']['psr-4'] ?? null;
        if ($autoload !== null) {
            if (!is_array($autoload)) throw new RuntimeException('autoload مانیفست معتبر نیست.');
            foreach ($autoload as $prefix => $path) {
                if (!is_string($path) || !ModuleLoader::isSafeRelativePath($path === '' ? '.' : $path)) {
                    throw new RuntimeException('مسیر autoload در مانیفست ناامن است.');
                }
            }
        }
        if (isset($manifest['permissions'])) {
            if (!is_array($manifest['permissions']) || count($manifest['permissions']) > 50) {
                throw new RuntimeException('permissions مانیفست باید آرایه‌ای حداکثر ۵۰ عضوی باشد.');
            }
            foreach ($manifest['permissions'] as $permission) {
                if (!is_string($permission) || trim($permission) === '' || mb_strlen($permission) > 120) {
                    throw new RuntimeException('هر مجوز در مانیفست باید رشته‌ای حداکثر ۱۲۰ نویسه باشد.');
                }
            }
        }
        if (isset($manifest['lazy']) && !is_bool($manifest['lazy'])) {
            throw new RuntimeException('lazy مانیفست باید boolean باشد.');
        }
    }

    /**
     * Core 9.0.0. Accepts 9, 9.x, ^9.0, ~9.0, >=9.0 <10.0 and — because
     * the loader contract is backwards compatible — ^5.0..^8.0 packages
     * built for earlier cores.
     */
    public function coreCompatible(string $constraint): bool
    {
        $constraint = trim($constraint);
        if (in_array($constraint, ['5', '5.x', '5.*', '6', '6.x', '6.*', '7', '7.x', '7.*', '8', '8.x', '8.*', '9', '9.x', '9.*', '*'], true)) return true;
        if (preg_match('/^([\^~]?)(\d+)\.(\d+)(\.\d+)?$/', $constraint, $m)) {
            $major = (int) $m[2];
            if ($m[1] === '^') return in_array($major, [5, 6, 7, 8, 9], true);
            if ($m[1] === '~') return $major === 9;
            return $major === 9;
        }
        // Space/comma separated comparators, e.g. ">=5.0 <6.0".
        $parts = preg_split('/[\s,]+/', $constraint) ?: [];
        if ($parts === []) return false;
        foreach ($parts as $part) {
            if (!preg_match('/^(>=|<=|>|<|=)?(\d+\.\d+(?:\.\d+)?)$/', $part, $m)) return false;
            $cmp = version_compare(self::CORE_VERSION, $m[2]);
            $ok = match ($m[1] ?: '=') {
                '>=' => $cmp >= 0, '<=' => $cmp <= 0, '>' => $cmp > 0,
                '<' => $cmp < 0, default => $cmp === 0,
            };
            if (!$ok) return false;
        }
        return true;
    }

    /**
     * Deep static scan over text/code files (v8): PHP is tokenized with
     * token_get_all() via ModuleScanner — never executed. The legacy regex
     * patterns remain as a second net for non-PHP text and cross-checks.
     * @return array findings
     */
    private function scan(ZipArchive $zip, array $entries, string $prefix): array
    {
        $findings = [];
        foreach ($entries as $entry) {
            $ext = strtolower(pathinfo($entry['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['php', 'js', 'html', 'htm', 'svg', 'xml'], true)) continue;
            $content = $zip->getFromName($entry['name']);
            if (!is_string($content)) continue;
            $relative = $prefix !== '' ? substr($entry['name'], strlen($prefix)) : $entry['name'];
            if ($ext === 'php') {
                foreach (ModuleScanner::scanPhp($content, $relative) as $finding) {
                    $findings[] = $finding;
                }
                continue;
            }
            foreach (ModuleScanner::scanText($content, $relative) as $finding) {
                $findings[] = $finding;
            }
            foreach (self::SCAN_PATTERNS as [$regex, $severity, $label]) {
                if (preg_match_all($regex, $content, $matches, PREG_OFFSET_CAPTURE)) {
                    foreach (array_slice($matches[0], 0, 5) as [$match, $offset]) {
                        $findings[] = [
                            'file' => $relative,
                            'line' => substr_count(substr($content, 0, $offset), "\n") + 1,
                            'pattern' => $label,
                            'severity' => $severity,
                            'permission' => null,
                        ];
                    }
                }
            }
        }
        return $findings;
    }

    /** Extract entry-by-entry (never ZipArchive::extractTo) with path checks. */
    private function extract(ZipArchive $zip, array $entries, string $prefix, string $dest): void
    {
        foreach ($entries as $entry) {
            $relative = $prefix !== '' ? substr($entry['name'], strlen($prefix)) : $entry['name'];
            $this->assertSafeEntryName($relative);
            // fix48: native separators on Windows (dest comes from
            // storage_path() with '\', entry names use '/').
            $target = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $dest.'/'.$relative);
            $this->assertInside($target, $dest);
            File::ensureDirectoryExists(dirname($target));
            $stream = $zip->getStream($entry['name']);
            if ($stream === false) throw new RuntimeException('خواندن فایل از بسته ناموفق بود: '.$entry['name']);
            $out = @fopen($target, 'wb');
            if ($out === false) {
                fclose($stream);
                throw new RuntimeException('نوشتن فایل ماژول ناموفق بود: '.$relative);
            }
            stream_copy_to_stream($stream, $out);
            fclose($out);
            fclose($stream);
            @chmod($target, 0644);
        }
    }

    /** Move a replaced package version aside for rollback (pruned by cleanup). */
    private function backupDirectory(string $dir, string $slug): void
    {
        $root = (string) config('arman.modules.backup_path', storage_path('app/modules-backup'));
        File::ensureDirectoryExists($root);
        $target = $root.'/'.$slug.'-'.now()->format('Ymd-His').'-'.substr(md5($dir.microtime()), 0, 6);
        $this->assertInside($target, $root);
        if (!File::moveDirectory($dir, $target)) File::deleteDirectory($dir);
    }

    private function isInside(string $path, string $root): bool
    {
        $normalize = fn (string $p) => rtrim(str_replace('\\', '/', $p), '/');
        $path = $normalize($path);
        $root = $normalize($root);
        return $path === $root || str_starts_with($path, $root.'/');
    }

    private function assertInside(string $path, string $root): void
    {
        if (!$this->isInside($path, $root) || str_contains($path, '..')) {
            throw new RuntimeException('مسیر مقصد خارج از پوشه مجاز است.');
        }
    }
}
