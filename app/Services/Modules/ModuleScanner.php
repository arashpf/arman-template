<?php
namespace App\Services\Modules;

/**
 * Deep static scan of ZIP module packages (v8).
 *
 * Analysis is token-based: PHP sources are lexed with token_get_all()
 * (TOKEN_PARSE for syntax) and inspected as a token stream. Package code
 * is NEVER included, required, autoloaded or executed here.
 *
 * IMPORTANT: this scan is a heuristic tripwire, NOT a proof of safety.
 * Obfuscated or dynamically-built PHP can evade any static scan; there is
 * no sandbox in PHP. Activating a module means running third-party code
 * with full application privileges — review the source manually and only
 * approve permissions you understand.
 *
 * Findings: [{file,line,pattern,severity,permission?}]
 * Inferred permissions (from code) are merged with the manifest's declared
 * permissions; activation requires the admin to approve the full list.
 */
class ModuleScanner
{
    /** Permission catalogue: code => Persian label shown to the admin. */
    public const PERMISSIONS = [
        'filesystem.read' => 'خواندن فایل',
        'filesystem.write' => 'نوشتن/حذف فایل',
        'network.outbound' => 'درخواست شبکه خروجی',
        'database.access' => 'دسترسی مستقیم به دیتابیس',
        'database.raw_sql' => 'SQL خام',
        'process.exec' => 'اجرای فرمان سیستم',
        'code.eval' => 'اجرای کد پویا (eval و مشابه)',
        'env.read' => 'خواندن متغیرهای محیطی/اسرار',
        'admin.routes' => 'ثبت مسیر/صفحه مدیریتی',
        'mail.send' => 'ارسال ایمیل',
        'queue.jobs' => 'ثبت Job/فرمان زمان‌بندی',
        'reflection' => 'Reflection و دست‌کاری کلاس‌ها',
    ];

    /** Function name (lowercase) => [severity, label, permission]. */
    private const FUNCTIONS = [
        'eval' => ['critical', 'eval()', 'code.eval'],
        'create_function' => ['critical', 'create_function()', 'code.eval'],
        'shell_exec' => ['critical', 'اجرای فرمان سیستم', 'process.exec'],
        'passthru' => ['critical', 'اجرای فرمان سیستم', 'process.exec'],
        'proc_open' => ['critical', 'اجرای فرمان سیستم', 'process.exec'],
        'popen' => ['critical', 'اجرای فرمان سیستم', 'process.exec'],
        'exec' => ['critical', 'exec()', 'process.exec'],
        'system' => ['critical', 'system()', 'process.exec'],
        'unserialize' => ['warning', 'unserialize() روی داده نامطمئن خطرناک است', 'code.eval'],
        'mb_parse_str' => ['warning', 'mb_parse_str() می‌تواند متغیر تزریق کند', null],
        'parse_str' => ['warning', 'parse_str() می‌تواند متغیر تزریق کند', null],
        'extract' => ['warning', 'extract() می‌تواند متغیر تزریق کند', null],
        'getenv' => ['warning', 'خواندن متغیر محیطی', 'env.read'],
        'putenv' => ['warning', 'تغییر متغیر محیطی', 'env.read'],
        'unlink' => ['warning', 'حذف فایل', 'filesystem.write'],
        'rmdir' => ['warning', 'حذف پوشه', 'filesystem.write'],
        'file_put_contents' => ['warning', 'نوشتن فایل', 'filesystem.write'],
        'fwrite' => ['warning', 'نوشتن فایل', 'filesystem.write'],
        'rename' => ['warning', 'جابه‌جایی فایل', 'filesystem.write'],
        'copy' => ['warning', 'کپی فایل', 'filesystem.write'],
        'move_uploaded_file' => ['warning', 'جابه‌جایی فایل آپلودی', 'filesystem.write'],
        'file_get_contents' => ['warning', 'خواندن فایل/URL', 'filesystem.read'],
        'readfile' => ['warning', 'خواندن فایل', 'filesystem.read'],
        'fopen' => ['warning', 'بازکردن فایل', 'filesystem.read'],
        'curl_exec' => ['warning', 'درخواست شبکه (cURL)', 'network.outbound'],
        'fsockopen' => ['warning', 'اتصال شبکه خام', 'network.outbound'],
        'stream_socket_client' => ['warning', 'اتصال شبکه خام', 'network.outbound'],
        'mail' => ['warning', 'ارسال ایمیل مستقیم', 'mail.send'],
        'header' => ['warning', 'header() دستی', null],
        'register_shutdown_function' => ['warning', 'ثبت handler سراسری', null],
        'set_error_handler' => ['warning', 'ثبت handler سراسری', null],
        'base64_decode' => ['warning', 'base64_decode (بررسی دستی)', null],
        'call_user_func' => ['warning', 'فراخوانی پویای تابع', 'code.eval'],
        'call_user_func_array' => ['warning', 'فراخوانی پویای تابع', 'code.eval'],
        'preg_replace_callback' => ['warning', 'preg_replace_callback (بررسی دستی)', null],
    ];

    /** Static facade/class calls: class => [severity,label,permission]. */
    private const STATIC_CALLS = [
        'db' => ['warning', 'دسترسی مستقیم DB', 'database.access'],
        'schema' => ['warning', 'تغییر ساختار دیتابیس (Schema)', 'database.access'],
        'storage' => ['warning', 'دسترسی مستقیم Storage', 'filesystem.write'],
        'file' => ['warning', 'دسترسی مستقیم File', 'filesystem.write'],
        'http' => ['warning', 'درخواست شبکه Http', 'network.outbound'],
        'artisan' => ['warning', 'اجرای فرمان Artisan', 'process.exec'],
        'mail' => ['warning', 'ارسال ایمیل', 'mail.send'],
        'queue' => ['warning', 'ثبت Job در صف', 'queue.jobs'],
        'schedule' => ['warning', 'ثبت زمان‌بندی', 'queue.jobs'],
        'route' => ['warning', 'ثبت مسیر (Route)', 'admin.routes'],
        'config' => ['warning', 'خواندن/تغییر config', 'env.read'],
    ];

    /**
     * Scan one PHP source string. Returns findings for this file.
     * @return array<int,array{file:string,line:int,pattern:string,severity:string,permission:?string}>
     */
    public static function scanPhp(string $code, string $relativePath): array
    {
        $findings = [];
        $add = function (int $line, string $pattern, string $severity, ?string $permission = null) use (&$findings, $relativePath): void {
            $findings[] = ['file' => $relativePath, 'line' => max(1, $line),
                'pattern' => $pattern, 'severity' => $severity, 'permission' => $permission];
        };
        try {
            $tokens = token_get_all($code, TOKEN_PARSE);
        } catch (\ParseError $e) {
            $add($e->getLine(), 'خطای نحوی PHP', 'critical');
            $tokens = token_get_all($code);
        }
        if (!str_starts_with(ltrim($code), '<?php')) {
            $add(1, 'فایل PHP بدون <?php', 'warning');
        }

        $count = count($tokens);
        $nextMeaningful = function (int $i) use ($tokens, $count): ?int {
            for ($j = $i + 1; $j < $count; $j++) {
                if (is_array($tokens[$j]) && in_array($tokens[$j][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) continue;
                return $j;
            }
            return null;
        };
        $prevMeaningful = function (int $i) use ($tokens): ?int {
            for ($j = $i - 1; $j >= 0; $j--) {
                if (is_array($tokens[$j]) && in_array($tokens[$j][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) continue;
                return $j;
            }
            return null;
        };

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];
            if (is_string($token)) {
                if ($token === '`') {
                    $add(self::lineAt($code, $tokens, $i), 'اجرای فرمان با backtick', 'critical', 'process.exec');
                }
                continue;
            }
            [$type, $text, $line] = $token;
            switch ($type) {
                case T_EVAL:
                    $add($line, 'eval()', 'critical', 'code.eval');
                    break;
                case T_EXIT:
                    // exit/die in module code can kill the host request.
                    $add($line, 'exit/die در کد ماژول', 'warning');
                    break;
                case T_INCLUDE:
                case T_INCLUDE_ONCE:
                case T_REQUIRE:
                case T_REQUIRE_ONCE:
                    $next = $nextMeaningful($i);
                    $nextToken = $next !== null ? $tokens[$next] : null;
                    if (is_array($nextToken) && $nextToken[0] === T_VARIABLE) {
                        $add($line, 'include با مسیر متغیر', 'critical', 'code.eval');
                    } elseif ($nextToken === '(') {
                        $after = $nextMeaningful($next);
                        if ($after !== null && is_array($tokens[$after]) && $tokens[$after][0] === T_VARIABLE) {
                            $add($line, 'include با مسیر متغیر', 'critical', 'code.eval');
                        }
                    }
                    break;
                case T_VARIABLE:
                    if (in_array($text, ['$_ENV', '$_SERVER', '$_GET', '$_POST', '$_REQUEST', '$_COOKIE', '$_FILES', '$GLOBALS'], true)) {
                        $add($line, 'دسترسی مستقیم به '.$text, 'warning',
                            in_array($text, ['$_ENV', '$_SERVER'], true) ? 'env.read' : null);
                    }
                    // Dynamic function call: $fn(...)
                    $next = $nextMeaningful($i);
                    if ($next !== null && $tokens[$next] === '(') {
                        $prev = $prevMeaningful($i);
                        $prevType = $prev !== null && is_array($tokens[$prev]) ? $tokens[$prev][0] : null;
                        if (!in_array($prevType, [T_FUNCTION, T_OBJECT_OPERATOR, T_DOUBLE_COLON], true)) {
                            $add($line, 'فراخوانی تابع با نام متغیر ('.$text.'())', 'warning', 'code.eval');
                        }
                    }
                    // Variable variable: $$x
                    if ($next !== null && is_array($tokens[$next]) && $tokens[$next][0] === T_VARIABLE
                        && str_starts_with($text, '$$')) {
                        $add($line, 'متغیر متغیر ($$)', 'warning');
                    }
                    break;
                case T_NEW:
                    $next = $nextMeaningful($i);
                    if ($next !== null && is_array($tokens[$next]) && $tokens[$next][0] === T_VARIABLE) {
                        $add($line, 'ساخت نمونه از کلاس متغیر (new $class)', 'warning', 'reflection');
                    }
                    if ($next !== null && is_array($tokens[$next]) && $tokens[$next][0] === T_STRING
                        && in_array(strtolower($tokens[$next][1]), ['reflectionclass', 'reflectionmethod', 'reflectionfunction'], true)) {
                        $add($line, 'استفاده از Reflection', 'warning', 'reflection');
                    }
                    break;
                case T_STRING:
                    $lower = strtolower($text);
                    $next = $nextMeaningful($i);
                    $prev = $prevMeaningful($i);
                    $prevType = $prev !== null && is_array($tokens[$prev]) ? $tokens[$prev][0] : null;
                    $isCall = $next !== null && $tokens[$next] === '(';
                    $isStatic = $next !== null && is_array($tokens[$next]) && $tokens[$next][0] === T_DOUBLE_COLON;
                    // Plain function call (not method/static/definition).
                    if ($isCall && !in_array($prevType, [T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW], true)
                        && isset(self::FUNCTIONS[$lower])) {
                        [$severity, $label, $permission] = self::FUNCTIONS[$lower];
                        // file_get_contents('https://...') is network, not file.
                        if ($lower === 'file_get_contents') {
                            $arg = $nextMeaningful($next);
                            if ($arg !== null && is_array($tokens[$arg]) && $tokens[$arg][0] === T_CONSTANT_ENCAPSED_STRING
                                && preg_match('/^[\'"]https?:/i', $tokens[$arg][1])) {
                                $label = 'درخواست شبکه خروجی';
                                $permission = 'network.outbound';
                            }
                        }
                        if ($lower === 'assert') { /* handled below */ }
                        $add($line, $label, $severity, $permission);
                    }
                    if ($lower === 'assert' && $isCall) {
                        $arg = $nextMeaningful($next);
                        if ($arg !== null && is_array($tokens[$arg]) && $tokens[$arg][0] === T_CONSTANT_ENCAPSED_STRING) {
                            $add($line, 'assert() با رشته', 'critical', 'code.eval');
                        }
                    }
                    // Facade/static calls: DB::, Http::, Artisan::call, ...
                    if ($isStatic && isset(self::STATIC_CALLS[$lower])
                        && !in_array($prevType, [T_OBJECT_OPERATOR, T_DOUBLE_COLON], true)) {
                        [$severity, $label, $permission] = self::STATIC_CALLS[$lower];
                        $method = $nextMeaningful($next);
                        $methodName = $method !== null && is_array($tokens[$method]) ? strtolower($tokens[$method][1]) : '';
                        if ($lower === 'db' && in_array($methodName, ['statement', 'unprepared', 'raw'], true)) {
                            $label = 'SQL خام (DB::'.$methodName.')';
                            $permission = 'database.raw_sql';
                        }
                        if ($lower === 'config' && $methodName === 'get') {
                            $arg = $method !== null ? $nextMeaningful($method) : null;
                            $arg = $arg !== null ? $nextMeaningful($arg) : null;
                            if ($arg !== null && is_array($tokens[$arg])
                                && str_contains($tokens[$arg][1], 'app.key')) {
                                $add($line, 'خواندن APP_KEY', 'critical', 'env.read');
                                break;
                            }
                        }
                        $add($line, $label, $severity, $permission);
                    }
                    break;
                case T_CONSTANT_ENCAPSED_STRING:
                    $value = trim($text, "'\"");
                    if (str_contains($value, '.env')) {
                        $add($line, 'دسترسی به فایل .env', 'critical', 'env.read');
                    }
                    // Long base64 blob: possible obfuscated payload.
                    if (strlen($value) >= 200 && preg_match('/^[A-Za-z0-9+\/=]+$/', $value)) {
                        $add($line, 'رشته base64 طولانی (احتمال کد پنهان)', 'warning', 'code.eval');
                    }
                    break;
                case T_START_HEREDOC:
                    break;
            }
        }
        // base64_decode feeding eval anywhere in the file is critical.
        $patterns = array_column($findings, 'pattern');
        if (in_array('eval()', $patterns, true)
            && preg_match('/\bbase64_decode\s*\(/i', $code)) {
            $add(1, 'base64_decode + eval', 'critical', 'code.eval');
        }
        // Cap noise per file; critical findings are never dropped.
        $critical = array_values(array_filter($findings, fn ($f) => $f['severity'] === 'critical'));
        $warnings = array_values(array_filter($findings, fn ($f) => $f['severity'] !== 'critical'));
        return array_merge($critical, array_slice($warnings, 0, 50));
    }

    /** Scan a non-PHP text file (js/html/svg/xml) for script injection. */
    public static function scanText(string $content, string $relativePath): array
    {
        $findings = [];
        if (preg_match_all('/<script/i', $content, $matches, PREG_OFFSET_CAPTURE)) {
            foreach (array_slice($matches[0], 0, 5) as [$match, $offset]) {
                $findings[] = ['file' => $relativePath,
                    'line' => substr_count(substr($content, 0, $offset), "\n") + 1,
                    'pattern' => 'تگ script در فایل متنی/SVG', 'severity' => 'warning', 'permission' => null];
            }
        }
        return $findings;
    }

    /**
     * Permissions the admin must approve: manifest-declared (free text or
     * catalogue codes) merged with permissions inferred from findings.
     * @return array<int,array{code:string,label:string,declared:bool,inferred:bool}>
     */
    public static function requestedPermissions(array $manifest, array $findings): array
    {
        $declared = [];
        foreach ((array) ($manifest['permissions'] ?? []) as $permission) {
            if (is_string($permission) && trim($permission) !== '') {
                $declared[trim($permission)] = true;
            }
        }
        $inferred = [];
        foreach ($findings as $finding) {
            if (!empty($finding['permission'])) $inferred[(string) $finding['permission']] = true;
        }
        // Manifest routes/views imply route registration.
        if (!empty($manifest['routes'])) $inferred['admin.routes'] = true;

        $out = [];
        foreach (array_keys($declared + $inferred) as $code) {
            $out[] = [
                'code' => $code,
                'label' => self::PERMISSIONS[$code] ?? $code,
                'declared' => isset($declared[$code]),
                'inferred' => isset($inferred[$code]),
            ];
        }
        return $out;
    }

    /** Line number of a string token (backtick) by counting newlines before it. */
    private static function lineAt(string $code, array $tokens, int $index): int
    {
        $offset = 0;
        for ($i = 0; $i < $index; $i++) {
            $offset += strlen(is_array($tokens[$i]) ? $tokens[$i][1] : $tokens[$i]);
        }
        return substr_count(substr($code, 0, $offset), "\n") + 1;
    }
}
