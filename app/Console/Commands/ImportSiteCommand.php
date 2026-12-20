<?php
namespace App\Console\Commands;
use App\Services\SiteTransfer;
use Illuminate\Console\Command;
class ImportSiteCommand extends Command
{
    protected $signature = 'arman:import {path : مسیر فایل JSON خروجی آرمان} {--force : بازنویسی برگه و منوی هم‌نام}';
    protected $description = 'ورودی پیکربندی سایت از خروجی JSON آرمان';
    public function handle(): int
    {
        $path = $this->argument('path');
        if (!is_file($path)) { $this->error('فایل پیدا نشد.'); return self::FAILURE; }
        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data)) { $this->error('JSON معتبر نیست.'); return self::FAILURE; }
        if ($this->option('force') && !$this->confirm('برگه و منوی هم‌نام موجود بازنویسی شود؟', false)) return self::SUCCESS;
        try {
            $summary = SiteTransfer::import($data, (bool) $this->option('force'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        $this->info("ورودی انجام شد. تنظیمات: {$summary['settings']}، برگه: {$summary['pages']}، منو: {$summary['menus']}");
        return self::SUCCESS;
    }
}
