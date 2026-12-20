<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Services\Commerce\GiftCardService;
use App\Support\Persian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Gift-card balance check for checkout (v5). Read-only — spending happens
 * server-side in the order flow via GiftCardService::redeem(). Throttled
 * in routes/v5-commerce.php so codes cannot be brute-forced; the response
 * never reveals whether a code exists beyond valid/invalid + balance.
 */
class GiftCardController extends Controller
{
    public function check(Request $request): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:60']]);
        $result = GiftCardService::check($request->string('code')->toString());
        return response()->json([
            'valid' => $result['valid'],
            'balance' => $result['balance'],
            'balance_label' => Persian::price($result['balance']),
            'message' => $result['message'],
        ], $result['valid'] ? 200 : 422);
    }
}
