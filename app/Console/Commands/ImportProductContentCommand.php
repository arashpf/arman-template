<?php
namespace App\Console\Commands;

use App\Models\Site;
use App\Support\ProductContentImporter;
use Illuminate\Console\Command;

/**
 * fix50: apply a product-content JSON pack (description/specs/SEO) to the
 * existing products of one site, matched by slug. Dry-run first.
 */
class ImportProductContentCommand extends Command
{
    protected $signature = 'arman:import-product-content
        {file : مسیر فایل JSON محتوای محصولات}
        {--site= : شناسه یا دامنه سایت مقصد، مثل mihansangshekan.com}
        {--dry-run : فقط پیش‌نمایش، بدون ذخیره}';

    protected $description = 'واردکردن توضیحات، مشخصات فنی و سئوی محصولات از فایل JSON برای یک سایت';

    public function handle(): int
    {
        $path = (string) $this->argument('file');
        if (!is_file($path)) {
            $this->error("فایل پیدا نشد: {$path}");
            return self::FAILURE;
        }
        $payload = json_decode((string) file_get_contents($path), true);
        if (!is_array($payload)) {
            $this->error('فایل JSON معتبر نیست.');
            return self::FAILURE;
        }

        $site = ProductContentImporter::resolveSite($this->option('site'));
        if (!$site) {
            $this->error('سایت مقصد مشخص نیست. با --site دامنه یا شناسه سایت را بدهید. سایت‌های موجود:');
            foreach (Site::orderBy('id')->get() as $s) {
                $this->line("  {$s->id} — {$s->name} — ".($s->domain ?: 'بدون دامنه'));
            }
            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');
        $this->info(($dry ? 'پیش‌نمایش' : 'ورود واقعی')." محتوای محصولات برای سایت «{$site->name}»".($site->domain ? " ({$site->domain})" : ''));

        $result = ProductContentImporter::import($payload, $site, $dry);
        foreach ($result['lines'] as $line) $this->line('  '.$line);
        foreach ($result['errors'] as $error) $this->warn('  '.$error);
        $this->info("نتیجه: {$result['updated']} ".($dry ? 'قابل به‌روزرسانی' : 'به‌روز شد')." — {$result['skipped']} ردشده");

        return $result['skipped'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
