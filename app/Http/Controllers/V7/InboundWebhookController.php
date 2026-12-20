<?php
namespace App\Http\Controllers\V7;

use App\Models\InboundWebhookEndpoint;
use App\Services\Api\InboundWebhookService;
use Illuminate\Http\Request;

/** Public receiver; authentication is the HMAC signature (see service). */
class InboundWebhookController extends V7Controller
{
    public function receive(Request $request, string $slug)
    {
        $endpoint = InboundWebhookEndpoint::withoutGlobalScopes()
            ->where('slug', $slug)->where('is_active', true)->firstOrFail();
        $result = InboundWebhookService::receive($endpoint, $request);
        return response()->json($result['body'], $result['status']);
    }
}
