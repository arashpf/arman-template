<?php
namespace App\Console\Commands;
use Database\Seeders\DemoKitSeeder;
use Illuminate\Console\Command;
class DemoCommand extends Command
{
    protected $signature = 'arman:demo {kit=corporate : corporate|shop|industrial|catalog|medical|restaurant|education|blog|landing} {--force : بازنویسی محتوای نمونه موجود}';
    protected $description = 'نصب محتوای نمونه (استارترکیت) شرکتی یا فروشگاهی';
    public function handle(): int
    {
        $kit = $this->argument('kit');
        if (config('profiles.'.$kit) === null) {
            $this->error('کیت نامعتبر است؛ یکی از پروفایل‌های config/profiles.php را انتخاب کنید.');
            return self::FAILURE;
        }
        if ($this->option('force') && !$this->confirm('محتوای نمونه موجود بازنویسی شود؟', false)) {
            return self::SUCCESS;
        }
        if (in_array($kit, ['corporate','shop'], true)) {
            $seeder = new DemoKitSeeder();
            $seeder->kit = $kit;
            $seeder->force = (bool) $this->option('force');
            $seeder->run();
        }
        \App\Services\ProfileApplier::apply($kit, true, (bool) $this->option('force'));
        $this->info("محتوای نمونه «{$kit}» نصب شد.");
        return self::SUCCESS;
    }
}
