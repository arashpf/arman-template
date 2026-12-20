<?php
namespace App\Console\Commands;
use App\Models\Media;
use App\Services\ImageVariantService;
use Illuminate\Console\Command;
/** Backfill thumb/medium/large (+WebP) variants for existing images. */
class GenerateImageVariantsCommand extends Command
{
    protected $signature = 'arman:media:variants {--limit=500} {--force : بازسازی حتی اگر واریانت دارد}';
    protected $description = 'تولید اندازه‌های واکنش‌گرای تصاویر رسانه (GD)';

    public function handle(): int
    {
        if (!ImageVariantService::supported()) {
            $this->error('افزونه GD در PHP فعال نیست؛ واریانت‌ها ساخته نشدند (تصویر اصلی همچنان نمایش داده می‌شود).');
            return self::FAILURE;
        }
        $done = 0; $skipped = 0;
        Media::withoutGlobalScopes()->where('mime_type', 'like', 'image/%')
            ->where('mime_type', '!=', 'image/svg+xml')
            ->orderBy('id')->limit(max(1, (int) $this->option('limit')))->get()
            ->each(function (Media $media) use (&$done, &$skipped): void {
                if (!$this->option('force') && !empty($media->variants)) { $skipped++; return; }
                ImageVariantService::generate($media) ? $done++ : $skipped++;
            });
        $this->info("واریانت ساخته شد: {$done} — رد شد: {$skipped}");
        return self::SUCCESS;
    }
}
