<?php
namespace App\Support;

use App\Models\Media;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Basic, switchable PWA (v6).
 *
 * Manifest is dynamic from brand settings; the service worker is
 * generated with a content version and caches ONLY public static assets
 * plus the offline page. Admin/account/checkout/cart/invoice/download/
 * API HTML is never cached and non-GET requests are never intercepted,
 * so no sensitive or per-user data can end up in Cache Storage.
 * Disable per site with the pwa_enabled setting (wizard/panel) or
 * globally with ARMAN_PWA_ENABLED=false; when disabled the manifest and
 * service worker routes return 404 and the register script unregisters
 * any previously installed worker.
 */
class Pwa
{
    public static function enabled(): bool
    {
        try {
            if (Schema::hasTable('settings')) {
                $value = Setting::get('pwa_enabled');
                if ($value !== null) return filter_var($value, FILTER_VALIDATE_BOOLEAN);
            }
        } catch (Throwable) {
        }
        return (bool) config('arman.pwa.enabled', true);
    }

    public static function manifest(): array
    {
        $name = (string) (self::setting('site_name') ?: config('arman.pwa.name') ?: config('app.name', 'آرمان'));
        $short = (string) (config('arman.pwa.short_name') ?: mb_substr($name, 0, 24));
        $theme = self::color(self::setting('brand_primary_color'))
            ?: self::color(config('arman.pwa.theme_color')) ?: '#111827';
        $background = self::color(config('arman.pwa.background_color')) ?: '#ffffff';

        $icons = [];
        foreach (['site_logo', 'site_favicon'] as $key) {
            $media = self::media(self::setting($key));
            if ($media) {
                $icons[] = [
                    'src' => $media->url,
                    'sizes' => ($media->width && $media->height)
                        ? $media->width.'x'.$media->height : 'any',
                    'type' => $media->mime_type ?: 'image/png',
                    'purpose' => 'any',
                ];
            }
        }
        if ($icons === []) {
            $icons[] = ['src' => '/favicon.ico', 'sizes' => 'any', 'type' => 'image/x-icon', 'purpose' => 'any'];
        }

        return [
            'name' => $name,
            'short_name' => $short,
            'description' => (string) (self::setting('site_tagline') ?: self::setting('meta_description') ?: ''),
            'lang' => app()->getLocale() === 'en' ? 'en' : 'fa',
            'dir' => app()->getLocale() === 'en' ? 'ltr' : 'rtl',
            'start_url' => (string) config('arman.pwa.start_url', '/'),
            'scope' => (string) config('arman.pwa.scope', '/'),
            'display' => (string) config('arman.pwa.display', 'standalone'),
            'theme_color' => $theme,
            'background_color' => $background,
            'icons' => $icons,
        ];
    }

    /** Cache version: bump automatically when brand/manifest changes. */
    public static function version(): string
    {
        return substr(hash('sha256', json_encode(self::manifest(), JSON_UNESCAPED_UNICODE)
            .config('arman.version')), 0, 12);
    }

    public static function serviceWorker(): string
    {
        $version = self::version();
        return <<<JS
// Arman PWA service worker (v6) — public assets + offline page only.
// Never caches admin/account/checkout/cart/invoice/download/API or any
// non-GET request; HTML navigations are network-first.
const CACHE = 'arman-pwa-{$version}';
const OFFLINE_URL = '/offline';
const PRECACHE = [OFFLINE_URL, '/favicon.ico'];
const NEVER_CACHE = [
  '/admin', '/account', '/checkout', '/cart', '/invoice', '/download',
  '/orders', '/api', '/livewire', '/filament', '/install', '/payment',
  '/two-factor', '/builder', '/learn', '/forms', '/search', '/contact',
  '/booking', '/reserve', '/gift-card', '/campaign', '/newsletter'
];
const ASSET_EXT = /\\.(?:css|js|mjs|woff2?|ttf|otf|png|jpe?g|gif|webp|svg|ico|avif)$/i;

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE)
      .then((cache) => cache.addAll(PRECACHE).catch(() => undefined))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const request = event.request;
  if (request.method !== 'GET') return;
  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;
  if (NEVER_CACHE.some((prefix) => url.pathname === prefix || url.pathname.startsWith(prefix + '/'))) return;
  if (url.search && !ASSET_EXT.test(url.pathname)) return;

  if (request.mode === 'navigate') {
    // Network-first for pages; offline page when the network is gone.
    // Page HTML itself is never stored.
    event.respondWith(
      fetch(request).catch(() => caches.match(OFFLINE_URL))
    );
    return;
  }

  const isAsset = ASSET_EXT.test(url.pathname)
    || url.pathname.startsWith('/build/')
    || url.pathname.startsWith('/storage/');
  if (!isAsset) return;

  event.respondWith(
    caches.match(request).then((cached) => {
      const network = fetch(request).then((response) => {
        if (response && response.status === 200 && response.type === 'basic') {
          const copy = response.clone();
          caches.open(CACHE).then((cache) => cache.put(request, copy));
        }
        return response;
      }).catch(() => cached);
      return cached || network;
    })
  );
});
JS;
    }

    private static function setting(string $key): ?string
    {
        try {
            if (!Schema::hasTable('settings')) return null;
            $value = Setting::get($key);
            return filled($value) ? (string) $value : null;
        } catch (Throwable) {
            return null;
        }
    }

    private static function media(?string $id): ?Media
    {
        if (!$id || !is_numeric($id)) return null;
        try {
            return Schema::hasTable('media') ? Media::find((int) $id) : null;
        } catch (Throwable) {
            return null;
        }
    }

    private static function color(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : null;
    }
}
