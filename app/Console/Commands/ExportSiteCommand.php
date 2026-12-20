<?php
namespace App\Console\Commands;
use App\Services\SiteTransfer;
use Illuminate\Console\Command;
class ExportSiteCommand extends Command
{
    protected $signature = 'arman:export {path=arman-site-export.json : مسیر فایل خروجی}';
    protected $description = 'خروجی JSON پیکربندی، قالب، منو و برگه‌های سایت (بدون سکرت)';
    public function handle(): int
    {
        $path = $this->argument('path');
        $json = json_encode(SiteTransfer::export(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if (file_put_contents($path, $json) === false) {
            $this->error('نوشتن فایل خروجی ممکن نشد.');
            return self::FAILURE;
        }
        $this->info("خروجی سایت در {$path} ذخیره شد. مرچنت، رمزها و اسکریپت‌ها در آن نیستند.");
        return self::SUCCESS;
    }
}
