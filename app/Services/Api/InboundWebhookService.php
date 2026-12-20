<?php
namespace App\Services\Api;

use App\Models\InboundWebhookEndpoint;
use App\Models\InboundWebhookEvent;
use App\Services\Security\SecurityEventService;
use App\Support\Modules;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

/**
 * Inbound webhooks (v7), HMAC-signed and replay-safe.
 *
 * Sender contract:
 *   POST /webhooks/inbound/{endpoint-slug}
 *   Headers: X-Arman-Event: <type>            (or payload "type")
 *            X-Arman-Event-Id: <unique id>    (or payload "id")
 *            X-Arman-Timestamp: <unix seconds>
 *            X-Arman-Signature: sha256=<hex hmac of "{timestamp}.{raw body}">
 * The timestamp must be within 300s, the signature is compared with
 * hash_equals, and (endpoint,event_id) is unique in the DB, so a captured
 * request can never be processed twice. Verified events are stored and
 * broadcast as Modules::hook("inbound_webhook.{type}", $event).
 */
class InboundWebhookService
{
    public const TOLERANCE_SECONDS = 300;

    public static function signature(string $secret, int $timestamp, string $rawBody): string
    {
        return 'sha256='.hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public static function receive(InboundWebhookEndpoint $endpoint, Request $request): array
    {
        $raw = $request->getContent();
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            SecurityEventService::record('webhook.inbound_invalid_json', 'warning', $request, ['endpoint' => $endpoint->slug]);
            return ['status' => 400, 'body' => ['error' => 'invalid_json']];
        }
        $eventType = (string) ($request->header('X-Arman-Event') ?? $payload['type'] ?? '');
        $eventId = (string) ($request->header('X-Arman-Event-Id') ?? $payload['id'] ?? '');
        $timestamp = (int) ($request->header('X-Arman-Timestamp') ?? 0);
        $signature = (string) ($request->header('X-Arman-Signature') ?? '');

        if ($eventType === '' || $eventId === '' || mb_strlen($eventId) > 160) {
            return ['status' => 400, 'body' => ['error' => 'missing_event_headers']];
        }
        if (!$endpoint->accepts($eventType)) {
            SecurityEventService::record('webhook.inbound_rejected_event', 'warning', $request,
                ['endpoint' => $endpoint->slug, 'event_type' => $eventType]);
            return ['status' => 403, 'body' => ['error' => 'event_not_accepted']];
        }
        if (abs(now()->timestamp - $timestamp) > self::TOLERANCE_SECONDS) {
            SecurityEventService::record('webhook.inbound_stale_timestamp', 'warning', $request,
                ['endpoint' => $endpoint->slug, 'event_type' => $eventType]);
            return ['status' => 401, 'body' => ['error' => 'stale_timestamp']];
        }
        $expected = self::signature((string) $endpoint->secret, $timestamp, $raw);
        if (!hash_equals($expected, $signature)) {
            SecurityEventService::record('webhook.inbound_bad_signature', 'warning', $request,
                ['endpoint' => $endpoint->slug, 'event_type' => $eventType]);
            return ['status' => 401, 'body' => ['error' => 'invalid_signature']];
        }

        try {
            $event = InboundWebhookEvent::create([
                'site_id' => $endpoint->site_id,
                'endpoint_id' => $endpoint->id,
                'event_id' => $eventId,
                'event_type' => mb_substr($eventType, 0, 120),
                'payload' => $payload,
                'signature_valid' => true,
                'status' => 'received',
                'ip_address' => $request->ip(),
            ]);
        } catch (QueryException) {
            // Unique (endpoint_id,event_id): replay of an already-seen event.
            SecurityEventService::record('webhook.inbound_replay', 'warning', $request,
                ['endpoint' => $endpoint->slug, 'event_type' => $eventType]);
            return ['status' => 200, 'body' => ['ok' => true, 'duplicate' => true]];
        }
        $endpoint->forceFill(['last_received_at' => now()])->saveQuietly();
        Modules::hook('inbound_webhook.'.$eventType, $event);
        $event->update(['status' => 'processed', 'processed_at' => now()]);
        return ['status' => 200, 'body' => ['ok' => true, 'duplicate' => false]];
    }
}
