<?php
namespace App\Filament\Pages;
use App\Models\Site;
use App\Support\CurrentSite;
use App\Support\LocalPreviewSite;
use App\Support\ProjectHome as Projects;
use Filament\Pages\Dashboard;
use Illuminate\Support\Facades\Auth;
/**
 * v10 project-first admin home (Photoshop style): site projects as cards
 * plus a big "new site" action. Registered instead of the default Filament
 * dashboard, so /admin opens here; no existing route changes.
 */
class ProjectHome extends Dashboard
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';
    protected static ?string $navigationLabel = 'پروژه‌های سایت';
    protected static ?string $title = 'پروژه‌های سایت من';
    protected static string|\UnitEnum|null $navigationGroup = 'نمای کلی پروژه';
    protected static ?int $navigationSort = -10;
    protected string $view = 'filament.pages.project-home';
    /** v11: home has NO sidebar — simple layout, projects only. */
    protected static string $layout = 'filament-panels::components.layout.simple';

    public static function canAccess(): bool { return Auth::user()?->isAdmin() === true; }
    public function mount(): void { abort_unless(static::canAccess(), 403); }
    /** Busy default widgets are gone; the project cards are the home. */
    public function getWidgets(): array { return []; }
    public function getColumns(): int|array { return 1; }

    public function projects(): array { return Projects::projects(); }
    public function steps(): array { return Projects::STEPS; }
    public function newSiteUrl(): string { return ClientSiteWizard::getUrl(); }

    /** Open a project: remember it as current site, go to its overview. */
    public function openProject(?int $siteId = null): mixed
    {
        abort_unless(static::canAccess(), 403);
        if ($siteId) {
            $site = Site::findOrFail($siteId);
            session(['arman_current_site_id' => $site->id]);
            CurrentSite::set($site);
            // fix39: remember server-side so the phone LAN preview (no
            // admin session) shows this same project.
            LocalPreviewSite::remember($site);
        } else {
            session()->forget('arman_current_site_id');
            LocalPreviewSite::remember(null);
        }
        return redirect(SiteSetup::getUrl());
    }
}
