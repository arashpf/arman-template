<?php
namespace App\Providers;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Auth;
use Throwable;
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // V6: load only activated, checksum-verified ZIP modules.
        \App\Services\Modules\ModuleLoader::register($this->app);
    }
    public function boot(): void
    {
        // v15: username-or-email login (customer panel accounts).
        Auth::provider('arman', fn ($app, array $config) => new \App\Auth\UsernameUserProvider($app['hash'], $config['model']));
        Event::listen(Login::class, function (Login $event): void {
            try { \App\Services\Security\LoginLogger::recordLogin($event->user, request()); } catch (Throwable) {}
        });
        View::composer(['front.layouts.app', 'themes.*.layouts.app'], function ($view): void {
            $settings = []; $headerMenu = null; $footerMenu = null; $logo = null; $logoDark = null; $favicon = null; $ogImageMedia = null;
            try {
                if (Schema::hasTable('settings')) {
                    foreach (config('site_settings') as $fields) foreach (array_keys($fields) as $key) {
                        if (!in_array($key, Setting::ENCRYPTED_KEYS, true)) $settings[$key] = Setting::get($key);
                    }
                    // fix-33: one logo upload; favicon, dark logo and share
                    // image are all derived from it automatically.
                    $logo = !empty($settings['site_logo']) ? Media::find($settings['site_logo']) : null;
                    $favicon = $logo ?: (Setting::get('site_favicon') ? Media::find(Setting::get('site_favicon')) : null);
                    $logoDark = $logo;
                    $ogImageMedia = $logo;
                }
                if (Schema::hasTable('menus')) {
                    $headerMenu = Menu::forLocation('header');
                    $footerMenu = Menu::forLocation('footer');
                }
            } catch (Throwable) {
                // Before installation/migration the front page must still render.
            }
            $view->with(compact('settings','headerMenu','footerMenu','logo','logoDark','favicon','ogImageMedia'));
        });
    }
}
