<?php
namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Services\CampaignService;
use Illuminate\Http\Request;

/**
 * Privacy-preserving campaign stats: signed anonymous token only.
 * No IP address, user-agent or referrer is read or stored.
 */
class CampaignTrackingController extends Controller
{
    /** 1x1 transparent GIF open pixel. */
    public function open(Request $request, string $token)
    {
        abort_unless($request->hasValidSignature(), 403);
        CampaignService::recordOpen($token);
        $gif = base64_decode('R0lGODlhAQABAJAAAP8AAAAAACH5BAUQAAAALAAAAAABAAEAAAICBAEAOw==');
        return response($gif, 200, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /** Signed click redirect (target is part of the signature). */
    public function click(Request $request, string $token)
    {
        abort_unless($request->hasValidSignature(), 403);
        $url = (string) $request->query('url', '');
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        abort_unless(in_array($scheme, ['http', 'https'], true), 422);
        CampaignService::recordClick($token);
        return redirect()->away($url);
    }
}
