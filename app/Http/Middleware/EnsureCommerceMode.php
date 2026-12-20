<?php
namespace App\Http\Middleware;
use App\Support\Commerce;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
/**
 * Route gate for commerce capabilities.
 *
 * Preferred v4 parameters (capabilities, profile-independent):
 *   commerce:cart  commerce:quote  commerce:booking  commerce:show_prices
 *   commerce:mini_cart  commerce:guest_checkout
 * Legacy parameters keep working and now follow the capability, so existing
 * routes (commerce:direct / commerce:quote) automatically respect the new
 * independent switches:
 *   commerce:direct        => cart capability
 *   commerce:catalog       => legacy catalog mode
 *   commerce:showcase_price=> legacy showcase mode
 * Multiple parameters are OR-ed: commerce:cart,quote passes when either
 * capability is on.
 */
class EnsureCommerceMode
{
    public function handle(Request $request, Closure $next, string ...$modes): Response
    {
        foreach ($modes as $mode) {
            if (self::allows($mode)) return $next($request);
        }
        abort(404);
    }

    private static function allows(string $mode): bool
    {
        return match ($mode) {
            'direct', 'cart', 'buy' => Commerce::canBuy(),
            'quote' => Commerce::canQuote(),
            'booking' => Commerce::canBook(),
            'show_prices', 'prices' => Commerce::showsPrice(),
            'mini_cart' => Commerce::miniCartEnabled(),
            'guest_checkout' => Commerce::guestCheckout(),
            'catalog', 'showcase_price' => Commerce::mode() === $mode,
            default => Commerce::capability($mode),
        };
    }
}
