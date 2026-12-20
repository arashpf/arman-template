<?php
namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Services\CampaignService;
use Illuminate\Http\Request;

/** Per-recipient campaign unsubscribe (GET link + one-click POST). */
class CampaignUnsubscribeController extends Controller
{
    public function __invoke(Request $request, string $token)
    {
        // V6 links are signed; a tampered/unsigned token is rejected.
        abort_unless($request->hasValidSignature(), 403);
        abort_unless(CampaignService::unsubscribeByToken($token), 404);
        if ($request->isMethod('POST')) {
            return response('unsubscribed', 200);
        }
        return redirect()->route('home')
            ->with('success', 'اشتراک ایمیلی شما لغو شد و دیگر ایمیل تبلیغاتی دریافت نمی‌کنید.');
    }
}
