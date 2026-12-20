<?php
namespace App\Support\Operations;

use App\Services\BackupService;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

/**
 * Backup integrity layer over the existing BackupService (v6).
 *
 * - create(): BackupService zip + SHA-256 sidecar (<name>.zip.sha256.json)
 * - verify(): sidecar hash, zip readability, safe entry names, manifest
 *   presence, database payload sanity (SQLite header / SQL dump marker)
 * - testRestore(): extracts to a throwaway directory, opens the SQLite
 *   copy read-only and counts tables — proves the backup is restorable
 *   without touching live data. Temp files are always removed.
 * - restore(): verify first, safety-backup current state, then delegate
 *   to BackupService::restore (CLI only; the panel never restores).
 */
class BackupManager
{
    public static function create(): string
    {
        $path = BackupService::create();
        self::writeSidecar($path);
        return $path;
    }

    public static function sidecarPath(string $backupPath): string
    {
        return $backupPath.'.sha256.json';
    }

    public static function writeSidecar(string $path): array
    {
        $meta = [
            'file' => basename($path),
            'sha256' => hash_file('sha256', $path),
            'size' => filesize($path) ?: 0,
            'version' => config('arman.version'),
            'created_at' => now()->toIso8601String(),
        ];
        File::put(self::sidecarPath($path), json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $meta;
    }

    /** BackupService::list() enriched with checksum presence. */
    public static function list(): array
    {
        return array_map(function (array $backup): array {
            $sidecar = self::sidecarPath($backup['path']);
            $backup['checksum'] = is_file($sidecar)
                ? (json_decode((string) @file_get_contents($sidecar), true)['sha256'] ?? null)
                : null;
            return $backup;
        }, BackupService::list());
    }

    /**
     * @return array{ok:bool,problems:string[],entries:int,has_database:bool,has_manifest:bool,checksum_ok:?bool}
     */
    public static function verify(string $nameOrPath): array
    {
        $path = is_file($nameOrPath) ? $nameOrPath : BackupService::pathFor(basename($nameOrPath));
        $result = ['ok' => false, 'problems' => [], 'entries' => 0,
            'has_database' => false, 'has_manifest' => false, 'checksum_ok' => null];
        if ($path === null || !is_file($path)) {
            $result['problems'][] = 'فایل بکاپ یافت نشد.';
            return $result;
        }
        $sidecar = self::sidecarPath($path);
        if (is_file($sidecar)) {
            $meta = json_decode((string) @file_get_contents($sidecar), true);
            $expected = $meta['sha256'] ?? null;
            $actual = hash_file('sha256', $path);
            $result['checksum_ok'] = is_string($expected) && hash_equals($expected, (string) $actual);
            if (!$result['checksum_ok']) $result['problems'][] = 'checksum بکاپ با فایل sidecar هم‌خوان نیست (فایل خراب یا دست‌کاری شده).';
        } else {
            $result['problems'][] = 'فایل checksum (sidecar) وجود ندارد؛ بکاپ‌های قدیمی قابل راستی‌آزمایی نیستند.';
        }
        if (!class_exists(ZipArchive::class)) {
            $result['problems'][] = 'افزونه zip در PHP فعال نیست.';
            return $result;
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            $result['problems'][] = 'فایل ZIP بکاپ باز نمی‌شود.';
            return $result;
        }
        $result['entries'] = $zip->numFiles;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if (str_contains($entry, '..') || str_starts_with($entry, '/')
                || preg_match('#^[a-zA-Z]:/#', $entry)) {
                $result['problems'][] = 'بکاپ حاوی مسیر ناامن است: '.$entry;
            }
            if ($entry === 'manifest.json') $result['has_manifest'] = true;
            if ($entry === 'database.sqlite') {
                $result['has_database'] = true;
                $head = (string) $zip->getFromIndex($i, 16);
                if (!str_starts_with($head, 'SQLite format 3')) {
                    $result['problems'][] = 'فایل دیتابیس داخل بکاپ SQLite معتبر نیست.';
                }
            }
            if ($entry === 'database.sql') {
                $result['has_database'] = true;
                $head = (string) $zip->getFromIndex($i, 4096);
                if (!preg_match('/CREATE TABLE|INSERT INTO|mysqldump/i', $head)) {
                    $result['problems'][] = 'دامپ SQL داخل بکاپ معتبر به نظر نمی‌رسد.';
                }
            }
            if ($entry === 'DATABASE-NOTE.txt') {
                $result['problems'][] = 'بکاپ بدون دامپ دیتابیس است (فقط یادداشت mysqldump).';
            }
        }
        $zip->close();
        if (!$result['has_manifest']) $result['problems'][] = 'manifest.json در بکاپ نیست.';
        if (!$result['has_database']) $result['problems'][] = 'دیتابیس در بکاپ نیست.';
        $result['ok'] = $result['problems'] === []
            || ($result['checksum_ok'] !== false && $result['has_database']
                && count($result['problems']) === 1 && str_contains($result['problems'][0], 'sidecar'));
        return $result;
    }

    /**
     * Extract to a temp dir and prove the database copy opens.
     * @return array{ok:bool,problems:string[],tables:?int,files:int}
     */
    public static function testRestore(string $nameOrPath): array
    {
        $verify = self::verify($nameOrPath);
        $result = ['ok' => false, 'problems' => $verify['problems'], 'tables' => null, 'files' => 0];
        $path = is_file($nameOrPath) ? $nameOrPath : BackupService::pathFor(basename($nameOrPath));
        if ($path === null || !class_exists(ZipArchive::class)) return $result;

        $root = (string) config('arman.backup.test_restore_path', storage_path('app/backup-test'));
        $dir = $root.'/test-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($dir);
        try {
            $zip = new ZipArchive();
            if ($zip->open($path) !== true) {
                $result['problems'][] = 'فایل ZIP بکاپ باز نمی‌شود.';
                return $result;
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if ($entry === '' || str_ends_with($entry, '/')) continue;
                if (str_contains($entry, '..') || str_starts_with($entry, '/')) {
                    $result['problems'][] = 'مسیر ناامن در بکاپ: '.$entry;
                    continue;
                }
                $target = $dir.'/'.$entry;
                File::ensureDirectoryExists(dirname($target));
                $stream = $zip->getStream($entry);
                if ($stream === false) continue;
                $out = fopen($target, 'wb');
                stream_copy_to_stream($stream, $out);
                fclose($out);
                fclose($stream);
                $result['files']++;
            }
            $zip->close();

            $dbFile = $dir.'/database.sqlite';
            if (is_file($dbFile)) {
                try {
                    $pdo = new \PDO('sqlite:'.$dbFile, null, null, [
                        \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    ]);
                    $integrity = $pdo->query('PRAGMA integrity_check')->fetchColumn();
                    $result['tables'] = (int) $pdo->query(
                        "SELECT COUNT(*) FROM sqlite_master WHERE type='table'"
                    )->fetchColumn();
                    if ($integrity !== 'ok') $result['problems'][] = 'بررسی سلامت SQLite ناموفق بود.';
                    if ($result['tables'] === 0) $result['problems'][] = 'دیتابیس بکاپ هیچ جدولی ندارد.';
                    $pdo = null;
                } catch (\Throwable $e) {
                    $result['problems'][] = 'بازکردن دیتابیس بکاپ ناموفق بود: '.SafeLogReader::redact($e->getMessage());
                }
            } elseif (!is_file($dir.'/database.sql')) {
                $result['problems'][] = 'دیتابیسی برای بازگردانی آزمایشی در بکاپ نیست.';
            }
            $result['ok'] = $result['problems'] === []
                || (count($result['problems']) === 1 && str_contains($result['problems'][0], 'sidecar')
                    && ($result['tables'] ?? 0) > 0);
            return $result;
        } finally {
            File::deleteDirectory($dir);
        }
    }

    /** Verified restore with a safety backup first. CLI only. */
    public static function restore(string $nameOrPath): string
    {
        $path = is_file($nameOrPath) ? $nameOrPath : BackupService::pathFor(basename($nameOrPath));
        if ($path === null) throw new RuntimeException('فایل بکاپ پیدا نشد.');
        $verify = self::verify($path);
        if ($verify['checksum_ok'] === false) {
            throw new RuntimeException('checksum بکاپ ناهم‌خوان است؛ بازگردانی انجام نشد.');
        }
        if (!$verify['has_database']) {
            throw new RuntimeException('بکاپ دیتابیس ندارد؛ بازگردانی انجام نشد.');
        }
        $safety = self::create();
        BackupService::restore($path);
        return $safety;
    }

    /** Delete backups (and sidecars) beyond the newest $keep. */
    public static function prune(int $keep): int
    {
        $pruned = 0;
        foreach (array_slice(self::list(), max(1, $keep)) as $old) {
            if (@unlink($old['path'])) $pruned++;
            @unlink(self::sidecarPath($old['path']));
        }
        return $pruned;
    }
}
