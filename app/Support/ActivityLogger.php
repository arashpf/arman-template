<?php
namespace App\Support;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;
class ActivityLogger
{
    public static function log(string $action, mixed $subject = null, ?string $description = null): void
    {
        try {
            if (!Schema::hasTable('activity_logs')) return;
            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => $action,
                'subject_type' => is_object($subject) ? $subject::class : null,
                'subject_id' => is_object($subject) && method_exists($subject, 'getKey') ? $subject->getKey() : null,
                'description' => $description,
                'ip_address' => request()?->ip(),
            ]);
        } catch (Throwable) {
            // Activity logging must never break the main action.
        }
    }
}
