<?php
namespace App\Services;

use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\WordPressImportRecord;
use App\Support\HtmlSanitizer;
use App\Support\Slugger;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use SimpleXMLElement;

/**
 * WordPress WXR (export XML) importer — admin only at the controller.
 *
 * Safety: external entities are rejected (DOCTYPE/ENTITY) and libxml
 * network access is disabled (LIBXML_NONET); imported HTML is sanitized
 * and shortcodes stripped, nothing is executed. Media files are NOT
 * downloaded by default; with download_media enabled only allowlisted
 * hosts (default: the export's own site host) are fetched, with size and
 * mime caps and private/reserved IP rejection (SSRF guard).
 *
 * Dedupe: wordpress_import_records keyed by (site, type, wp:post_id), so
 * re-importing the same export updates instead of duplicating.
 */
class WordPressImporter
{
    private const MAX_XML_BYTES = 20 * 1024 * 1024;
    private const MAX_MEDIA_BYTES = 5 * 1024 * 1024;
    private const MEDIA_MIMES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif',
        'image/webp' => 'webp', 'application/pdf' => 'pdf',
    ];

    /**
     * @param array{site_id?:?int,download_media?:bool,media_hosts?:array<int,string>,publish?:?bool} $options
     * @return array{imported:int,updated:int,skipped:int,failed:int,details:array<int,string>}
     */
    public static function import(string $xml, array $options = []): array
    {
        if (strlen($xml) > self::MAX_XML_BYTES) {
            throw new RuntimeException('فایل صادرات وردپرس بیش از حد بزرگ است (حداکثر ۲۰ مگابایت).');
        }
        if (preg_match('/<!DOCTYPE[^>]*(\[|ENTITY)/i', $xml) || stripos($xml, '<!ENTITY') !== false) {
            throw new RuntimeException('فایل XML شامل تعریف entity است و برای امنیت رد شد.');
        }
        $previous = libxml_use_internal_errors(true);
        $root = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($root === false || !isset($root->channel)) {
            throw new RuntimeException('ساختار فایل صادرات وردپرس (WXR) معتبر نیست.');
        }

        $siteId = $options['site_id'] ?? null;
        $siteKey = $siteId ? 'site-'.$siteId : 'main';
        $report = ['imported' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0, 'details' => []];
        $channel = $root->channel;
        $wp = $channel->children('wp', true);
        $siteHost = parse_url((string) ($wp->base_site_url ?? $channel->link ?? ''), PHP_URL_HOST);
        $mediaHosts = array_values(array_filter(array_map(
            fn ($h) => strtolower(trim((string) $h)),
            $options['media_hosts'] ?? ($siteHost ? [$siteHost] : [])
        )));

        // Categories first so posts can reference them.
        $categoryMap = []; // wp slug => Category
        foreach ($wp->category ?? [] as $term) {
            try {
                $slug = trim((string) $term->category_nicename);
                $name = trim((string) $term->cat_name);
                if ($slug === '' || $name === '') { $report['skipped']++; continue; }
                $record = self::record($siteKey, 'category', $slug);
                $category = $record?->local_id ? Category::withoutGlobalScopes()->find($record->local_id) : null;
                $isNew = !$category;
                $category ??= Category::withoutGlobalScopes()
                    ->where('slug', $slug)->when($siteId, fn ($q) => $q->where('site_id', $siteId))->first()
                    ?? new Category();
                $category->fill([
                    'name' => $name, 'slug' => $slug, 'type' => 'article',
                    'description' => trim((string) $term->category_description) ?: null,
                    'is_active' => true, 'site_id' => $siteId,
                ])->save();
                $categoryMap[$slug] = $category;
                self::saveRecord($siteKey, $siteId, 'category', $slug, null, 'category', $category->id, $name);
                $report[$isNew ? 'imported' : 'updated']++;
            } catch (\Throwable $e) {
                $report['failed']++;
                $report['details'][] = 'دسته‌بندی: '.$e->getMessage();
            }
        }

        // Attachments (media) — registered, downloaded only when allowed.
        $mediaMap = []; // wp post_id => Media
        $urlMap = [];   // old url => new url
        // Not iterator_to_array(): SimpleXML keys every child "item",
        // so it would keep only the last one and drop all posts/pages.
        $items = [];
        foreach ($channel->item ?? [] as $item) $items[] = $item;
        foreach ($items as $item) {
            $itemWp = $item->children('wp', true);
            if ((string) $itemWp->post_type !== 'attachment') continue;
            try {
                $wpId = trim((string) $itemWp->post_id);
                $url = trim((string) $itemWp->attachment_url);
                if ($wpId === '' || $url === '') { $report['skipped']++; continue; }
                $record = self::record($siteKey, 'attachment', $wpId);
                if ($record?->local_id && ($media = Media::withoutGlobalScopes()->find($record->local_id))) {
                    $mediaMap[$wpId] = $media;
                    $urlMap[$url] = $media->url;
                    $report['updated']++;
                    continue;
                }
                if (empty($options['download_media'])) {
                    self::saveRecord($siteKey, $siteId, 'attachment', $wpId, (string) $item->guid,
                        null, null, (string) $item->title, 'skipped', ['url' => $url, 'reason' => 'دانلود رسانه غیرفعال است']);
                    $report['skipped']++;
                    $report['details'][] = 'رسانه دانلود نشد (غیرفعال): '.$url;
                    continue;
                }
                $media = self::downloadMedia($url, (string) $item->title, $mediaHosts, $siteId);
                if (!$media) {
                    $report['skipped']++;
                    $report['details'][] = 'رسانه رد شد (میزبان/حجم/نوع مجاز نیست): '.$url;
                    continue;
                }
                $mediaMap[$wpId] = $media;
                $urlMap[$url] = $media->url;
                self::saveRecord($siteKey, $siteId, 'attachment', $wpId, (string) $item->guid,
                    'media', $media->id, (string) $item->title);
                $report['imported']++;
            } catch (\Throwable $e) {
                $report['failed']++;
                $report['details'][] = 'رسانه: '.$e->getMessage();
            }
        }

        // Posts and pages.
        foreach ($items as $item) {
            $itemWp = $item->children('wp', true);
            $type = (string) $itemWp->post_type;
            if (!in_array($type, ['post', 'page'], true)) {
                if ($type !== 'attachment') $report['skipped']++;
                continue;
            }
            try {
                $wpId = trim((string) $itemWp->post_id);
                $status = (string) $itemWp->status;
                if ($wpId === '' || in_array($status, ['trash', 'auto-draft', 'inherit'], true)) {
                    $report['skipped']++;
                    continue;
                }
                $title = trim((string) $item->title) ?: 'بدون عنوان';
                $slug = trim((string) $itemWp->post_name) ?: Slugger::make($title, $type);
                $content = (string) $item->children('content', true)->encoded;
                $excerpt = trim(strip_tags((string) $item->children('excerpt', true)->encoded));
                $body = HtmlSanitizer::clean(self::stripShortcodes(strtr($content, $urlMap)));
                $published = ($options['publish'] ?? null) !== null
                    ? (bool) $options['publish']
                    : $status === 'publish';
                $publishedAt = null;
                $date = trim((string) $itemWp->post_date_gmt) ?: trim((string) $itemWp->post_date);
                if ($date && !str_starts_with($date, '0000')) {
                    try { $publishedAt = \Illuminate\Support\Carbon::parse($date); } catch (\Throwable) {}
                }

                $categoryId = null;
                $coverId = null;
                foreach ($item->category ?? [] as $cat) {
                    if ((string) $cat['domain'] === 'category' && isset($categoryMap[(string) $cat['nicename']])) {
                        $categoryId = $categoryMap[(string) $cat['nicename']]->id;
                        break;
                    }
                }
                foreach ($itemWp->postmeta ?? [] as $meta) {
                    if ((string) $meta->meta_key === '_thumbnail_id'
                        && isset($mediaMap[trim((string) $meta->meta_value)])) {
                        $coverId = $mediaMap[trim((string) $meta->meta_value)]->id;
                    }
                }

                $record = self::record($siteKey, $type, $wpId);
                $model = null;
                if ($record?->local_id) {
                    $model = $type === 'post'
                        ? Article::withoutGlobalScopes()->find($record->local_id)
                        : Page::withoutGlobalScopes()->find($record->local_id);
                }
                $isNew = !$model;
                $model ??= $type === 'post' ? new Article() : new Page();
                $values = [
                    'title' => $title, 'slug' => $slug,
                    'excerpt' => $excerpt !== '' ? mb_substr($excerpt, 0, 500) : null,
                    'body' => $body, 'cover_media_id' => $coverId,
                    'is_published' => $published, 'site_id' => $siteId,
                ];
                if ($type === 'post') {
                    $values['category_id'] = $categoryId;
                    $values['published_at'] = $published ? ($publishedAt ?? now()) : null;
                }
                $model->fill($values)->save();
                self::saveRecord($siteKey, $siteId, $type, $wpId, (string) $item->guid,
                    $type === 'post' ? 'article' : 'page', $model->id, $title);
                $report[$isNew ? 'imported' : 'updated']++;
            } catch (\Throwable $e) {
                $report['failed']++;
                $report['details'][] = ($type === 'post' ? 'مقاله' : 'برگه').': '.$e->getMessage();
            }
        }

        $report['details'] = array_slice($report['details'], 0, 100);
        return $report;
    }

    private static function stripShortcodes(string $html): string
    {
        // Drop [shortcode ...] / [/shortcode] tags, keep inner content.
        return (string) preg_replace('/\[\/?[a-zA-Z0-9_-]+(?:\s[^\]]*)?\]/', '', $html);
    }

    private static function record(string $siteKey, string $type, string $wpId): ?WordPressImportRecord
    {
        if (!Schema::hasTable('wordpress_import_records')) return null;
        return WordPressImportRecord::where('site_key', $siteKey)
            ->where('source_type', $type)->where('source_wp_id', $wpId)->first();
    }

    private static function saveRecord(
        string $siteKey, ?int $siteId, string $type, string $wpId, ?string $guid,
        ?string $localType, ?int $localId, ?string $title,
        string $status = 'imported', ?array $report = null,
    ): void {
        if (!Schema::hasTable('wordpress_import_records')) return;
        WordPressImportRecord::updateOrCreate(
            ['site_key' => $siteKey, 'source_type' => $type, 'source_wp_id' => $wpId],
            [
                'site_id' => $siteId, 'source_guid' => $guid ?: null,
                'local_type' => $localType, 'local_id' => $localId,
                'title' => $title ? mb_substr($title, 0, 250) : null,
                'status' => $status, 'report' => $report,
            ]
        );
    }

    /** SSRF-guarded media download: allowlisted host, public IP, caps. */
    private static function downloadMedia(string $url, string $title, array $allowHosts, ?int $siteId): ?Media
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (!in_array($scheme, ['http', 'https'], true) || $host === ''
            || !in_array($host, $allowHosts, true)) {
            return null;
        }
        $ips = gethostbynamel($host) ?: [];
        if ($ips === []) return null;
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return null; // resolves to a private/reserved address
            }
        }
        $response = Http::timeout(20)->withOptions(['allow_redirects' => false])->get($url);
        if (!$response->successful()) return null;
        $body = $response->body();
        if (strlen($body) > self::MAX_MEDIA_BYTES) return null;
        $mime = strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0]));
        $extension = self::MEDIA_MIMES[$mime] ?? null;
        if (!$extension) return null;
        $filename = Slugger::make(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_FILENAME) ?: $title, 'media')
            .'-'.substr(hash('sha256', $url), 0, 8).'.'.$extension;
        $path = 'wordpress-import/'.$filename;
        Storage::disk('public')->put($path, $body);
        return Media::create([
            'disk' => 'public', 'path' => $path, 'filename' => $filename,
            'mime_type' => $mime, 'size' => strlen($body),
            'title' => $title ?: $filename, 'alt' => $title ?: null, 'site_id' => $siteId,
        ]);
    }
}
