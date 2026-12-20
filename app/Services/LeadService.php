<?php
namespace App\Services;
use App\Models\Lead;
use App\Support\CurrentSite;
use Illuminate\Support\Facades\Schema;
use Throwable;
/**
 * Single entry point for capturing a CRM lead from any source
 * (contact / quote / booking / newsletter / order / form / manual).
 *
 *   LeadService::capture([
 *       'source' => 'contact', 'type' => 'contact',
 *       'name' => ..., 'email' => ..., 'phone' => ..., 'message' => ...,
 *       'source_type' => 'contact_messages', 'source_id' => $message->id,
 *       'payload' => [...extra...], 'tags' => [...],
 *   ]);
 *
 * With source_type+source_id the capture is idempotent (safe to retry /
 * backfill). New leads fire the `lead.created` webhook; webhook failures
 * never break the capture itself. Pass 'dispatch_webhook' => false during
 * backfills.
 */
class LeadService
{
    public static function capture(array $data): ?Lead
    {
        if (!Schema::hasTable('leads')) return null;
        $dispatch = $data['dispatch_webhook'] ?? true;
        $dispatchAutomation = $data['dispatch_automation'] ?? true;
        unset($data['dispatch_webhook'], $data['dispatch_automation']);

        $attributes = [
            'site_id' => $data['site_id'] ?? CurrentSite::id(),
            'source' => self::oneOf($data['source'] ?? 'manual', Lead::SOURCES, 'manual'),
            'type' => self::oneOf($data['type'] ?? 'contact', Lead::TYPES, 'other'),
            'status' => self::oneOf($data['status'] ?? 'new', Lead::STATUSES, 'new'),
            // v5 pipeline: explicit stage, else the site's default stage.
            'stage_id' => $data['stage_id'] ?? (Schema::hasColumn('leads', 'stage_id')
                ? \App\Models\LeadStage::defaultStage($data['site_id'] ?? CurrentSite::id())?->id
                : null),
            'name' => self::clean($data['name'] ?? null, 190),
            'email' => self::clean(isset($data['email']) ? strtolower(trim((string) $data['email'])) : null, 190),
            'phone' => self::clean($data['phone'] ?? null, 40),
            'company' => self::clean($data['company'] ?? null, 190),
            'subject' => self::clean($data['subject'] ?? null, 255),
            'message' => isset($data['message']) ? mb_substr((string) $data['message'], 0, 5000) : null,
            'tags' => self::tags($data['tags'] ?? null),
            'assigned_to' => $data['assigned_to'] ?? null,
            'notes' => $data['notes'] ?? null,
            'payload' => is_array($data['payload'] ?? null) ? $data['payload'] : null,
            'source_type' => $data['source_type'] ?? null,
            'source_id' => $data['source_id'] ?? null,
            'ip_address' => $data['ip_address'] ?? null,
        ];

        if ($attributes['source_type'] && $attributes['source_id']) {
            $lead = Lead::withoutGlobalScopes()
                ->where('source_type', $attributes['source_type'])
                ->where('source_id', $attributes['source_id'])
                ->first();
            if ($lead) return $lead; // idempotent: already captured
        }

        if (!Schema::hasColumn('leads', 'stage_id')) unset($attributes['stage_id']);
        $lead = Lead::create($attributes);

        if ($dispatch) {
            try {
                WebhookDispatcher::dispatch('lead.created', self::payload($lead), $lead->site_id);
            } catch (Throwable) {
                // A broken webhook endpoint must not lose the lead.
            }
        }
        if ($dispatchAutomation) {
            try {
                AutomationRunner::dispatch('lead.created', $lead, $lead->site_id);
            } catch (Throwable) {
                // A broken automation rule must not lose the lead.
            }
        }
        return $lead;
    }

    /** Public payload sent to webhooks / shown in exports (no notes). */
    public static function payload(Lead $lead): array
    {
        return [
            'id' => $lead->id, 'source' => $lead->source, 'type' => $lead->type,
            'status' => $lead->status, 'name' => $lead->name, 'email' => $lead->email,
            'phone' => $lead->phone, 'company' => $lead->company,
            'subject' => $lead->subject, 'message' => $lead->message,
            'tags' => $lead->tags ?? [], 'site_id' => $lead->site_id,
            'source_type' => $lead->source_type, 'source_id' => $lead->source_id,
            'created_at' => optional($lead->created_at)->toIso8601String(),
        ];
    }

    private static function oneOf(mixed $value, array $allowed, string $fallback): string
    {
        return is_string($value) && array_key_exists($value, $allowed) ? $value : $fallback;
    }

    private static function clean(mixed $value, int $max): ?string
    {
        $value = trim((string) ($value ?? ''));
        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    private static function tags(mixed $tags): ?array
    {
        if (is_string($tags)) $tags = explode(',', $tags);
        if (!is_array($tags)) return null;
        $tags = array_values(array_unique(array_filter(array_map(
            fn ($t) => mb_substr(trim((string) $t), 0, 60), $tags
        ))));
        return $tags ?: null;
    }
}
