<?php
namespace App\Services\Security;

use App\Models\SecurityEvent;
use App\Support\CurrentSite;
use App\Support\Modules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Security event log + threshold alert (v7).
 *
 * Recording never breaks the request it observes (fail-open on storage,
 * fail-closed decisions stay with the caller). When the same type+IP hits
 * the threshold inside an hour, the event is escalated to critical,
 * stamped alerted_at, logged, and broadcast on the Modules hook bus as
 * "security.alert" so panel/mail listeners can subscribe.
 */
class SecurityEventService
{
    public const ALERT_THRESHOLD = 5;
    public const ALERT_WINDOW_MINUTES = 60;

    public static function record(
        string $type,
        string $severity = 'warning',
        ?Request $request = null,
        array $context = [],
        ?int $userId = null,
        ?int $siteId = null,
    ): ?SecurityEvent {
        try {
            if (!Schema::hasTable('security_events')) return null;
            $request ??= request();
            $event = SecurityEvent::create([
                'site_id' => $siteId ?? CurrentSite::id(),
                'user_id' => $userId ?? auth()->id(),
                'type' => mb_substr($type, 0, 80),
                'severity' => in_array($severity, ['info', 'warning', 'critical'], true) ? $severity : 'warning',
                'ip_address' => $request?->ip(),
                'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
                'path' => $request ? mb_substr('/'.$request->path(), 0, 500) : null,
                // Context is admin-only (hidden from serialization); callers
                // must never pass secrets/tokens/passwords here.
                'context' => $context ?: null,
            ]);
            self::maybeAlert($event);
            return $event;
        } catch (Throwable) {
            return null;
        }
    }

    private static function maybeAlert(SecurityEvent $event): void
    {
        if (!Modules::enabled('security_center')) return;
        $count = SecurityEvent::withoutGlobalScopes()
            ->where('type', $event->type)
            ->when($event->ip_address, fn ($q) => $q->where('ip_address', $event->ip_address))
            ->where('created_at', '>=', now()->subMinutes(self::ALERT_WINDOW_MINUTES))
            ->count();
        if ($count < self::ALERT_THRESHOLD && $event->severity !== 'critical') return;
        $event->forceFill(['severity' => 'critical', 'alerted_at' => now()])->saveQuietly();
        Log::warning('arman.security.alert', [
            'type' => $event->type, 'ip' => $event->ip_address,
            'count_1h' => $count, 'site_id' => $event->site_id,
        ]);
        Modules::hook('security.alert', $event);
    }

    public static function acknowledge(SecurityEvent $event, ?int $userId = null): SecurityEvent
    {
        $event->forceFill([
            'acknowledged_at' => now(),
            'acknowledged_by' => $userId ?? auth()->id(),
        ])->save();
        return $event->refresh();
    }
}
