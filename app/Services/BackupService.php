<?php
namespace App\Services;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;
class BackupService
{
    public static function directory(): string
    {
        $dir = config('arman.backup_path');
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        return $dir;
    }
    /** Create a zip with the SQLite database (or a MySQL dump note) + uploads. */
    public static function create(): string
    {
        if (!class_exists(ZipArchive::class)) throw new RuntimeException('افزونه zip در PHP فعال نیست.');
        $name = 'arman-backup-'.now()->format('Ymd-His').'.zip';
        $path = self::directory().'/'.$name;
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('ساخت فایل بکاپ ممکن نشد.');
        }
        $driver = config('database.default');
        if ($driver === 'sqlite') {
            $db = config('database.connections.sqlite.database');
            if ($db && file_exists($db)) $zip->addFile($db, 'database.sqlite');
        } else {
            $dump = self::mysqlDump();
            if ($dump !== null) $zip->addFromString('database.sql', $dump);
            else $zip->addFromString('DATABASE-NOTE.txt', 'برای دیتابیس غیر SQLite از mysqldump روی سرور استفاده کنید.');
        }
        $uploads = storage_path('app/public');
        if (is_dir($uploads)) {
            foreach (File::allFiles($uploads) as $file) {
                $zip->addFile($file->getPathname(), 'uploads/'.$file->getRelativePathname());
            }
        }
        $zip->addFromString('manifest.json', json_encode([
            'version' => config('arman.version'), 'created_at' => now()->toIso8601String(),
            'driver' => $driver,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $zip->close();
        return $path;
    }
    /** @return array<int,array{name:string,path:string,size:int,modified:int}> */
    public static function list(): array
    {
        $files = glob(self::directory().'/arman-backup-*.zip') ?: [];
        return collect($files)->map(fn ($p) => [
            'name' => basename($p), 'path' => $p,
            'size' => filesize($p) ?: 0, 'modified' => filemtime($p) ?: 0,
        ])->sortByDesc('modified')->values()->all();
    }
    public static function pathFor(string $name): ?string
    {
        // Only plain backup filenames inside the backup directory.
        if (basename($name) !== $name || !preg_match('/^arman-backup-[0-9-]+\.zip$/', $name)) return null;
        $path = self::directory().'/'.$name;
        return file_exists($path) ? $path : null;
    }
    /** CLI-only restore with zip-slip protection. Caller must confirm. */
    public static function restore(string $path): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new RuntimeException('فایل بکاپ باز نشد.');
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            if (str_contains($entry, '..') || str_starts_with($entry, '/')) {
                $zip->close();
                throw new RuntimeException('فایل بکاپ حاوی مسیر ناامن است.');
            }
        }
        if (config('database.default') === 'sqlite' && $zip->locateName('database.sqlite') !== false) {
            $db = config('database.connections.sqlite.database');
            $contents = $zip->getFromName('database.sqlite');
            if ($db && $contents !== false) file_put_contents($db, $contents);
        }
        $uploads = storage_path('app/public');
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            if (!str_starts_with($entry, 'uploads/') || str_ends_with($entry, '/')) continue;
            $target = $uploads.'/'.substr($entry, strlen('uploads/'));
            if (!is_dir(dirname($target))) mkdir(dirname($target), 0775, true);
            file_put_contents($target, $zip->getFromIndex($i));
        }
        $zip->close();
    }
    private static function mysqlDump(): ?string
    {
        $binary = trim((string) shell_exec('command -v mysqldump 2>/dev/null'));
        if ($binary === '') return null;
        $c = config('database.connections.mysql');
        $cmd = sprintf('%s --host=%s --port=%s --user=%s %s 2>/dev/null',
            escapeshellcmd($binary), escapeshellarg((string) $c['host']),
            escapeshellarg((string) $c['port']), escapeshellarg((string) $c['username']),
            escapeshellarg((string) $c['database']));
        // Password is passed through the environment, never on the command line.
        $output = shell_exec('MYSQL_PWD='.escapeshellarg((string) $c['password']).' '.$cmd);
        return $output ?: null;
    }
}
