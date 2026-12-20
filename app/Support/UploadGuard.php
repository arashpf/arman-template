<?php
namespace App\Support;
use Illuminate\Http\UploadedFile;
/**
 * Extra upload scanning on top of Filament's acceptedFileTypes: extension
 * whitelist, double-extension / executable rejection, and real MIME
 * (finfo) must match the extension family. SVG stays rejected (stored XSS),
 * matching MediaResource::ALLOWED_MIME_TYPES.
 *
 * Wire-up (coordinator, MediaResource/CreateMedia is outside this change):
 *   $check = UploadGuard::inspect($file);
 *   if (!$check['ok']) throw ValidationException::withMessages(['path' => $check['errors']]);
 */
class UploadGuard
{
    /** extension => allowed real MIME types */
    public const ALLOWED = [
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'],
        'png' => ['image/png'], 'webp' => ['image/webp'], 'gif' => ['image/gif'],
        'mp4' => ['video/mp4'], 'webm' => ['video/webm'],
        'pdf' => ['application/pdf'],
    ];
    private const BLOCKED = [
        'php', 'phtml', 'phar', 'exe', 'sh', 'bat', 'cmd', 'com', 'js', 'mjs',
        'html', 'htm', 'svg', 'xml', 'htaccess', 'jar', 'py', 'rb', 'pl', 'asp', 'aspx', 'jsp',
    ];

    /** @return array{ok:bool,errors:string[],extension:?string,mime:?string} */
    public static function inspect(UploadedFile|string $file, ?string $originalName = null): array
    {
        $name = $originalName
            ?? ($file instanceof UploadedFile ? $file->getClientOriginalName() : basename($file));
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $errors = [];

        $parts = explode('.', strtolower($name));
        $extension = count($parts) > 1 ? end($parts) : null;
        // file.php.jpg / file.jpg.php style double extensions.
        foreach (array_slice($parts, 1, -1) as $middle) {
            if (in_array($middle, self::BLOCKED, true)) $errors[] = 'نام فایل حاوی پسوند ناامن است.';
        }
        if (!$extension || in_array($extension, self::BLOCKED, true) || !isset(self::ALLOWED[$extension])) {
            $errors[] = 'پسوند فایل مجاز نیست.';
        }

        $mime = null;
        if ($path && is_file($path)) {
            $mime = function_exists('mime_content_type') ? (mime_content_type($path) ?: null) : null;
            if ($mime === null && class_exists(\finfo::class)) {
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: null;
            }
            if ($extension && isset(self::ALLOWED[$extension]) && $mime
                && !in_array($mime, self::ALLOWED[$extension], true)) {
                $errors[] = 'نوع واقعی فایل با پسوند آن هم‌خوانی ندارد.';
            }
            // Polyglot guard: script markers inside an image/PDF/video.
            if ($extension && isset(self::ALLOWED[$extension])) {
                $head = (string) @file_get_contents($path, false, null, 0, 8192);
                if (preg_match('/<\?php|<script|<%|<html/i', $head)) $errors[] = 'محتوای فایل ناامن تشخیص داده شد.';
                // PDF JavaScript / launch actions are never needed here.
                if ($extension === 'pdf' && preg_match('/\/(JavaScript|JS|Launch|EmbeddedFile)\b/', (string) @file_get_contents($path))) {
                    $errors[] = 'PDF حاوی اسکریپت یا فایل جاسازی‌شده مجاز نیست.';
                }
            }
        } elseif ($file instanceof UploadedFile && !$file->isValid()) {
            $errors[] = 'آپلود فایل کامل نشده است.';
        }

        return ['ok' => $errors === [], 'errors' => array_values(array_unique($errors)),
                'extension' => $extension, 'mime' => $mime];
    }

    public static function isAllowed(UploadedFile|string $file, ?string $originalName = null): bool
    {
        return self::inspect($file, $originalName)['ok'];
    }
}
