<?php
namespace App\Http\Controllers\V7;

use App\Services\Api\PrivacyExportService;
use App\Services\Security\SecurityEventService;
use Illuminate\Http\Request;

/** Logged-in customer downloads their own data as JSON (privacy export). */
class PrivacyExportController extends V7Controller
{
    public function download(Request $request)
    {
        $user = $request->user();
        SecurityEventService::record('privacy.export', 'info', $request, [], $user->id);
        $json = json_encode(PrivacyExportService::export($user),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="my-data-'.$user->id.'.json"',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
