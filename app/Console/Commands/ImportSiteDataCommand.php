<?php
namespace App\Console\Commands;
use App\Support\SiteExporter;
use Illuminate\Console\Command;
/** v14: import data/site-data.json from a standalone site zip. */
class ImportSiteDataCommand extends Command
{
    protected $signature = 'arman:import-site-data {path=data/site-data.json : مسیر فایل داده سایت}';
    protected $description = 'وارد کردن داده‌های سایت از بسته زیپ تحویل مشتری';
    public function handle(): int
    {
        $path = $this->argument('path');
        if (!is_file($path)) { $this->error('فایل پیدا نشد.'); return self::FAILURE; }
        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data)) { $this->error('JSON معتبر نیست.'); return self::FAILURE; }
        try {
            $summary = SiteExporter::importData($data);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        $this->info("داده سایت وارد شد. تنظیمات: {$summary['settings']}، رکوردها: {$summary['rows']}");
        return self::SUCCESS;
    }
}
