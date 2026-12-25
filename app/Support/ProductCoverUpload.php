<?php

namespace App\Support;

use App\Filament\Resources\MediaResource\Pages\CreateMedia;
use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * fix49: direct product-cover upload.
 *
 * The product form used to offer only a Select of existing Media
 * records, so every cover first had to be uploaded in «رسانه‌ها» and
 * then picked by filename. Now the form has a direct FileUpload
 * (cover_upload); on save this helper turns the stored file into a
 * real Media record — same disk, directory, mime/size rules and
 * variant generation as a media-library upload — and links it as
 * cover_media_id. Media library, relative /storage/... URLs and the
 * customer-zip export therefore keep working unchanged, and picking
 * an existing media item from the Select still works when no new
 * file is uploaded.
 *
 * Permission decision: uploading a cover is part of editing the
 * product, so a customer with products=edit may upload a cover even
 * when media=none (otherwise they could never set a cover). The
 * media-library Select is hidden for them in that case; the uploaded
 * file still lands in the media library of their own site.
 */
class ProductCoverUpload
{
    /** Image types accepted as a product cover (SVG excluded: stored XSS). */
    public const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    /**
     * @param  array<string, mixed>  $data  product form data (may contain cover_upload path)
     * @param  int|null  $siteId  site the product belongs to (current site on create)
     * @return array<string, mixed> form data with cover_media_id resolved, cover_upload removed
     */
    public static function apply(array $data, ?int $siteId = null): array
    {
        $path = $data['cover_upload'] ?? null;
        unset($data['cover_upload']);

        // Normalize the existing-media Select: '' means "no cover".
        if (array_key_exists('cover_media_id', $data) && empty($data['cover_media_id'])) {
            $data['cover_media_id'] = null;
        }

        if (!is_string($path) || $path === '') {
            return $data; // no new upload: keep Select value (or its removal)
        }

        if (!Storage::disk('public')->exists($path)) {
            throw ValidationException::withMessages([
                'cover_upload' => 'فایل تصویر کاور پیدا نشد؛ دوباره آپلود کنید.',
            ]);
        }

        // Same whitelist + size rules as the media library (throws and
        // deletes the file on violation); covers must be images, not video.
        $meta = CreateMedia::metadata($path);
        if (!in_array($meta['mime_type'], self::IMAGE_MIME_TYPES, true)) {
            Storage::disk('public')->delete($path);
            throw ValidationException::withMessages([
                'cover_upload' => 'تصویر کاور باید عکس باشد (JPG، PNG، WebP یا GIF).',
            ]);
        }

        $title = trim((string) ($data['title'] ?? ''));
        $media = Media::create([
            ...$meta,
            'path' => $path,
            'alt' => $title !== '' ? mb_substr($title, 0, 190) : null,
            'title' => $title !== '' ? mb_substr($title, 0, 190) : null,
            'site_id' => $siteId ?: CurrentSite::id(),
        ]);

        \App\Jobs\GenerateImageVariants::dispatch($media->id);
        \App\Http\Middleware\GuestPageCache::invalidate();

        $data['cover_media_id'] = $media->id;
        return $data;
    }
}
