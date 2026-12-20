<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Services\InvoiceService;
use App\Support\Theme;
use Illuminate\Http\Request;
/**
 * Printable invoice. Access: order owner, the checkout session, or the
 * guest invoice token (?token=... / /invoice/{number}/{token}).
 * View: shop.invoice with InvoiceService::data() keys.
 */
class InvoiceController extends Controller
{
    public function show(Request $request, string $number, ?string $token = null)
    {
        if ($token !== null && !$request->query('token')) {
            $request->merge(['token' => $token]);
        }
        $order = CheckoutController::authorizeOrder($request, $number);
        return view(Theme::view('shop.invoice'), array_merge(
            InvoiceService::data($order),
            ['print' => $request->boolean('print')]
        ));
    }
}
