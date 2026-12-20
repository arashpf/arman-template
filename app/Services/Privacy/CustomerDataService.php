<?php
namespace App\Services\Privacy;

use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Models\Order;
use App\Models\PrivacyRequest;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Api\PrivacyExportService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Customer privacy (v8): data export, account deletion/anonymisation and
 * retention cleanup.
 *
 * Deletion policy: personal identifiers are erased and the account is
 * disabled; financial records (orders/payments/ledger) are kept in
 * anonymised form because tax/accounting law requires retaining them —
 * this is stated to the customer, not hidden. Secrets (password hash,
 * tokens, payment tokens) are destroyed, never exported.
 */
class CustomerDataService
{
    public static function enabled(): bool
    {
        return (bool) config('arman.v8.privacy.enabled', true);
    }

    /** Full export: v7 export + v8 areas (shipments, prefs, requests). */
    public static function export(User $user, ?User $actor = null): array
    {
        self::assertOwnership($user, $actor);
        $data = PrivacyExportService::export($user);
        if (Schema::hasTable('shipments')) {
            $orderIds = Order::withoutGlobalScopes()->where('user_id', $user->id)->pluck('id');
            $data['shipments'] = \App\Models\Shipment::withoutGlobalScopes()
                ->whereIn('order_id', $orderIds)->get()
                ->map(fn ($s) => ['order_id' => $s->order_id, 'carrier' => $s->carrier,
                    'tracking_code' => $s->tracking_code, 'status' => $s->status,
                    'created_at' => $s->created_at?->toIso8601String()])->all();
        }
        if (Schema::hasTable('notification_preferences')) {
            $data['notification_preferences'] = NotificationPreference::where('user_id', $user->id)
                ->get(['channel', 'topic', 'enabled'])->toArray();
        }
        if (Schema::hasTable('push_subscriptions')) {
            // Count only: endpoints/keys are credentials, never exported.
            $data['push_subscriptions_count'] = PushSubscription::where('user_id', $user->id)->count();
        }
        if (Schema::hasTable('privacy_requests')) {
            $data['privacy_requests'] = PrivacyRequest::withoutGlobalScopes()
                ->where('user_id', $user->id)->get()
                ->map(fn ($r) => ['type' => $r->type, 'status' => $r->status,
                    'created_at' => $r->created_at?->toIso8601String()])->all();
        }
        $data['retention_policy'] = self::retentionPolicy();
        self::recordRequest($user, 'export', 'done', $actor);
        return $data;
    }

    /**
     * Delete/anonymise a customer account. The actor must be the customer
     * themself or a super admin. Returns a summary of what was erased.
     * @return array<string,int|string>
     */
    public static function deleteAccount(User $user, ?User $actor = null): array
    {
        self::assertOwnership($user, $actor);
        if ($user->isSuperAdmin()) {
            throw new RuntimeException('حساب مدیر ارشد از این مسیر حذف نمی‌شود.');
        }
        $summary = DB::transaction(function () use ($user): array {
            $locked = User::lockForUpdate()->findOrFail($user->id);
            $counts = [];

            // Orders: keep the financial record, erase the person.
            $counts['orders_anonymised'] = Order::withoutGlobalScopes()
                ->where('user_id', $locked->id)->update([
                    'customer_name' => 'مشتری حذف‌شده',
                    'customer_email' => null, 'customer_phone' => null,
                    'company' => null, 'economic_code' => null,
                    'city' => null, 'postal_code' => null, 'address' => null,
                    'note' => null, 'checkout_fields' => null,
                ]);
            if (Schema::hasTable('leads') && $locked->email) {
                $counts['leads_deleted'] = DB::table('leads')->where('email', $locked->email)->delete();
            }
            if (Schema::hasTable('notification_preferences')) {
                $counts['notification_preferences'] = NotificationPreference::where('user_id', $locked->id)->delete();
            }
            if (Schema::hasTable('push_subscriptions')) {
                $counts['push_subscriptions'] = PushSubscription::where('user_id', $locked->id)->delete();
            }
            if (Schema::hasTable('notifications')) {
                $counts['panel_notifications'] = DB::table('notifications')
                    ->where('notifiable_type', User::class)
                    ->where('notifiable_id', $locked->id)->delete();
            }
            if (Schema::hasTable('api_tokens')) {
                $counts['api_tokens'] = DB::table('api_tokens')->where('user_id', $locked->id)->delete();
            }
            if (Schema::hasTable('user_subscriptions')) {
                // Cancel + destroy gateway tokens; period history stays.
                $updates = ['status' => 'cancelled', 'auto_renew' => false,
                    'cancelled_at' => now()];
                if (Schema::hasColumn('user_subscriptions', 'payment_token')) {
                    $updates += ['payment_token' => null, 'payment_gateway' => null,
                        'next_charge_at' => null];
                }
                $counts['subscriptions_cancelled'] = DB::table('user_subscriptions')
                    ->where('user_id', $locked->id)
                    ->whereIn('status', ['trialing', 'active', 'past_due'])
                    ->update($updates);
            }
            if (Schema::hasTable('abandoned_carts')) {
                $query = DB::table('abandoned_carts');
                if (Schema::hasColumn('abandoned_carts', 'email') && $locked->email) {
                    $counts['abandoned_carts'] = $query->where('email', $locked->email)->delete();
                }
            }
            // The account row itself: anonymised + credentials destroyed so
            // foreign references (orders, wallet ledger) stay consistent.
            $locked->forceFill([
                'name' => 'کاربر حذف‌شده '.$locked->id,
                'email' => 'deleted-'.$locked->id.'@invalid.local',
                'phone' => null,
                'password' => Hash::make(Str::random(64)),
                'remember_token' => null,
                'role' => 'customer',
                'is_admin' => false,
                'is_b2b' => false,
            ])->save();
            return $counts;
        });
        self::recordRequest($user, 'delete', 'done', $actor);
        return $summary + ['note' => 'سوابق مالی به‌صورت ناشناس برای الزامات حسابداری نگهداری شد.'];
    }

    /** Retention policy from config (days per category, 0 = forever). */
    public static function retentionPolicy(): array
    {
        return (array) config('arman.v8.privacy.retention_days', []);
    }

    /**
     * Automatic retention cleanup. Only operational/personal logs are
     * pruned — orders, payments and accounting entries are never touched.
     * @return array<string,int> table => rows deleted (or counted on dry-run)
     */
    public static function runRetention(bool $dryRun = false): array
    {
        $policy = self::retentionPolicy();
        $report = [];
        $prune = function (string $key, string $table, callable $query) use ($policy, $dryRun, &$report): void {
            $days = (int) ($policy[$key] ?? 0);
            if ($days <= 0 || !Schema::hasTable($table)) return;
            $q = $query(DB::table($table), now()->subDays($days));
            $report[$table] = $dryRun ? (int) $q->count() : (int) $q->delete();
        };
        $prune('notification_logs', 'notification_logs',
            fn ($q, $cutoff) => $q->where('created_at', '<', $cutoff));
        $prune('page_views', 'page_views',
            fn ($q, $cutoff) => $q->where('created_at', '<', $cutoff));
        $prune('login_attempts', 'login_attempts',
            fn ($q, $cutoff) => $q->where('created_at', '<', $cutoff));
        $prune('abandoned_carts', 'abandoned_carts', function ($q, $cutoff) {
            if (Schema::hasColumn('abandoned_carts', 'last_activity_at')) {
                return $q->where('last_activity_at', '<', $cutoff);
            }
            return $q->where('updated_at', '<', $cutoff);
        });
        $prune('read_notifications', 'notifications',
            fn ($q, $cutoff) => $q->whereNotNull('read_at')->where('read_at', '<', $cutoff));
        $prune('experiment_events', 'experiment_events',
            fn ($q, $cutoff) => $q->where('day', '<', $cutoff->toDateString()));
        $prune('security_events', 'security_events',
            fn ($q, $cutoff) => $q->where('created_at', '<', $cutoff)
                ->whereNotNull('acknowledged_at'));
        return $report;
    }

    public static function recordRequest(User $user, string $type, string $status, ?User $actor = null): ?PrivacyRequest
    {
        if (!Schema::hasTable('privacy_requests')) return null;
        return PrivacyRequest::create([
            'site_id' => $user->site_id,
            'user_id' => $user->id,
            'type' => $type, 'status' => $status,
            'processed_at' => $status === 'done' ? now() : null,
            'processed_by' => $actor?->id,
        ]);
    }

    /**
     * Negative-authorisation guard: only the customer themself or a super
     * admin may export/delete. Site staff roles are NOT enough for another
     * person's data.
     */
    private static function assertOwnership(User $user, ?User $actor): void
    {
        if ($actor !== null && $actor->id !== $user->id && !$actor->isSuperAdmin()) {
            throw new RuntimeException('دسترسی به داده مشتری دیگر مجاز نیست.');
        }
    }
}
