<?php
namespace App\Services\Experiments;

use App\Models\Experiment;
use App\Models\ExperimentEvent;
use App\Models\User;
use App\Support\CurrentSite;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * A/B experiments (v8) for headlines, buttons and landing pages.
 *
 * Assignment is a stable weighted hash of (experiment key + subject), so
 * a visitor keeps their variant across requests with no cookie/storage.
 * Subjects are user ids when logged in, otherwise a caller-supplied
 * anonymous key (e.g. session id) that is hashed and never stored.
 * Exposure/conversion stats are daily aggregates only — the events table
 * has no user id, IP or identifier column by design.
 */
class ExperimentService
{
    public static function enabled(): bool
    {
        return FeatureFlagService::enabled() && Schema::hasTable('experiments');
    }

    public static function find(string $key, ?int $siteId = null): ?Experiment
    {
        if (!self::enabled()) return null;
        try {
            $siteId ??= CurrentSite::id();
            return Experiment::withoutGlobalScopes()->live()->where('key', $key)
                ->where(fn ($q) => $siteId
                    ? $q->where('site_id', $siteId)->orWhereNull('site_id')
                    : $q->whereNull('site_id'))
                ->orderByRaw('site_id is null')->first();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Variant for a subject: ['key','label','weight','payload'] or null
     * when the experiment is off/unknown. Records an exposure aggregate
     * when $recordExposure is true (call once per page view).
     */
    public static function assign(
        string $key, ?User $user = null, ?string $anonymousKey = null,
        bool $recordExposure = false, ?int $siteId = null,
    ): ?array {
        $experiment = self::find($key, $siteId);
        if (!$experiment) return null;
        $variants = $experiment->variantList();
        if ($variants === []) return null;
        $subject = $user ? 'user:'.$user->id : 'anon:'.($anonymousKey ?: 'guest');
        $totalWeight = array_sum(array_column($variants, 'weight'));
        $bucket = (int) (hexdec(substr(hash('sha256', $key.'|'.$subject), 0, 8)) % max(1, $totalWeight));
        $chosen = $variants[0];
        foreach ($variants as $variant) {
            if ($bucket < $variant['weight']) { $chosen = $variant; break; }
            $bucket -= $variant['weight'];
        }
        if ($recordExposure) self::record($experiment, $chosen['key'], 'exposure');
        return $chosen;
    }

    /** Convenience: payload text (headline/button label) for a subject. */
    public static function variantText(
        string $key, string $fallback, ?User $user = null, ?string $anonymousKey = null,
    ): string
    {
        $variant = self::assign($key, $user, $anonymousKey, recordExposure: true);
        $text = $variant['payload']['text'] ?? $variant['label'] ?? null;
        return is_string($text) && $text !== '' ? $text : $fallback;
    }

    /** Record a conversion for the subject's assigned variant. */
    public static function convert(string $key, ?User $user = null, ?string $anonymousKey = null): bool
    {
        $experiment = self::find($key);
        $variant = self::assign($key, $user, $anonymousKey);
        if (!$experiment || !$variant) return false;
        self::record($experiment, $variant['key'], 'conversion');
        return true;
    }

    /** Increment today's aggregate counter (atomic upsert). */
    public static function record(Experiment $experiment, string $variantKey, string $event): void
    {
        if (!Schema::hasTable('experiment_events')) return;
        if (!in_array($event, ['exposure', 'conversion'], true)) return;
        try {
            DB::transaction(function () use ($experiment, $variantKey, $event): void {
                $row = ExperimentEvent::where('experiment_id', $experiment->id)
                    ->where('variant_key', $variantKey)->where('event', $event)
                    ->whereDate('day', now()->toDateString())
                    ->lockForUpdate()->first();
                if ($row) $row->increment('count');
                else ExperimentEvent::create([
                    'experiment_id' => $experiment->id,
                    'variant_key' => $variantKey, 'event' => $event,
                    'day' => now()->toDateString(), 'count' => 1,
                ]);
            });
        } catch (Throwable) {
            // Stats must never break the page.
        }
    }

    /**
     * Conversion report per variant (aggregates only).
     * @return array<int,array{variant:string,label:string,exposures:int,conversions:int,rate_percent:?float}>
     */
    public static function report(Experiment $experiment): array
    {
        $sums = Schema::hasTable('experiment_events')
            ? ExperimentEvent::where('experiment_id', $experiment->id)
                ->groupBy('variant_key', 'event')
                ->select('variant_key', 'event')
                ->selectRaw('SUM(count) as total')->get()
            : collect();
        $out = [];
        foreach ($experiment->variantList() as $variant) {
            $exposures = (int) ($sums->where('variant_key', $variant['key'])
                ->where('event', 'exposure')->sum('total'));
            $conversions = (int) ($sums->where('variant_key', $variant['key'])
                ->where('event', 'conversion')->sum('total'));
            $out[] = [
                'variant' => $variant['key'], 'label' => $variant['label'],
                'exposures' => $exposures, 'conversions' => $conversions,
                'rate_percent' => $exposures > 0 ? round($conversions / $exposures * 100, 2) : null,
            ];
        }
        return $out;
    }
}
