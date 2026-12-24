<?php
namespace App\Filament\Customer\Pages;

use App\Models\Site;
use App\Support\CurrentSite;
use Illuminate\Support\Facades\Auth;

/** Shared site resolution for the limited customer panel (v14). */
trait ClientSite
{
    public static function canAccess(): bool
    {
        $user = Auth::guard('customer')->user();
        if (!$user) return false;
        if ($user->isAdmin() || $user->hasRole('admin', 'editor', 'shop_manager', 'author')) return false; // fix30
        try {
            return $user->sites()->wherePivot('role', 'client')->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    /** The customer's own site: session-opened, else first client membership. */
    protected function clientSite(): ?Site
    {
        $user = Auth::guard('customer')->user();
        $openedId = session('arman_current_site_id');
        if ($openedId && ($site = Site::find($openedId))
            && ($user?->canAccessSite($site, 'client'))) {
            CurrentSite::set($site);
            return $site;
        }
        try {
            $site = $user?->sites()->wherePivot('role', 'client')->first();
        } catch (\Throwable) {
            $site = null;
        }
        $site ??= CurrentSite::get() ?? Site::primary();
        if ($site) {
            CurrentSite::set($site);
            session(['arman_current_site_id' => $site->id]);
        }
        return $site;
    }

    protected function sitePrefix(): string
    {
        $site = $this->clientSite();
        return $site && !$site->is_primary ? "site:{$site->id}:" : '';
    }
}
