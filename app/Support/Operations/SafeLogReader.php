<?php
namespace App\Support\Operations;

/**
 * Safe recent-error reader for the super-admin panel (v6).
 *
 * Reads only the tail of storage/logs/laravel*.log, keeps ERROR/CRITICAL
 * lines, and redacts secrets (passwords, tokens, API keys, Authorization
 * headers, APP_KEY-shaped values), absolute paths and email addresses
 * before anything reaches the browser. The raw log file is never
 * downloadable from the panel.
 */
class SafeLogReader
{
    /** @return array<int,array{time:?string,level:string,message:string}> newest last */
    public static function recentErrors(int $lines = 20): array
    {
        $files = glob(storage_path('logs/laravel*.log')) ?: [];
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
        $out = [];
        foreach (array_slice($files, 0, 3) as $file) {
            if (!is_readable($file)) continue;
            $size = filesize($file) ?: 0;
            $content = (string) @file_get_contents($file, false, null, max(0, $size - 262144));
            foreach (preg_split('/\R/', $content) ?: [] as $line) {
                if (!preg_match('/^\[([^\]]+)\]\s+\S+\.(ERROR|CRITICAL|ALERT|EMERGENCY):\s*(.*)$/', $line, $m)) {
                    continue;
                }
                $out[] = [
                    'time' => $m[1],
                    'level' => $m[2],
                    'message' => mb_substr(self::redact($m[3]), 0, 400),
                ];
            }
        }
        return array_slice($out, -$lines);
    }

    /** Redact secrets/paths/PII from one log or exception message. */
    public static function redact(string $text): string
    {
        $patterns = [
            // key=value / "key": "value" secret pairs
            '/((?:password|passwd|pwd|secret|token|api[_-]?key|merchant|authorization|cookie|session|private[_-]?key|app[_-]?key)\s*["\']?\s*[:=]\s*["\']?)[^\s"\',}\]]+/i' => '$1••••',
            '/\bBearer\s+[A-Za-z0-9._\-]+/i' => 'Bearer ••••',
            '/\bwhsec_[A-Za-z0-9]+/' => 'whsec_••••',
            '/\bsk-[A-Za-z0-9\-_]{8,}/' => 'sk-••••',
            '/\bbase64:[A-Za-z0-9+\/=]{16,}/' => 'base64:••••',
            // absolute unix/windows paths
            '#(?:/[A-Za-z0-9._\-]+){2,}#' => '…',
            '/[A-Za-z]:\\\\(?:[^\s\\\\]+\\\\)+[^\s]*/' => '…',
            // emails and Iranian mobile numbers (PII in exception context)
            '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/' => '•••@•••',
            '/\b09\d{9}\b/' => '09•••••••',
            // SQL bindings dumps
            '/\(SQL:.*$/s' => '(SQL: …)',
        ];
        foreach ($patterns as $pattern => $replacement) {
            // @: a broken pattern must never 500 the panel (fix-7).
            $text = @preg_replace($pattern, $replacement, $text) ?? $text;
        }
        return trim($text);
    }
}
