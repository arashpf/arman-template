<?php
namespace App\Console\Commands;
use App\Services\ProfileApplier;
use Illuminate\Console\Command;
class ProfileCommand extends Command
{
    protected $signature = 'arman:profile {profile? : industrial|corporate|shop|catalog|medical|restaurant|education|blog|landing}
        {--no-demo : فقط تنظیمات و ماژول‌ها، بدون محتوای نمونه}
        {--force : بازنویسی محتوای نمونه هم‌نام موجود}';
    protected $description = 'اعمال پروفایل نوع سایت/صنعت (ماژول، قالب، حالت فروش، منو و برگه‌ها)';
    public function handle(): int
    {
        $profile = $this->argument('profile');
        if (!$profile) {
            foreach (ProfileApplier::profiles() as $key => $meta) {
                $this->line("{$key} — {$meta['name']}: {$meta['description']}");
            }
            return self::SUCCESS;
        }
        if (!isset(ProfileApplier::profiles()[$profile])) {
            $this->error('پروفایل نامعتبر است. بدون آرگومان اجرا کنید تا فهرست را ببینید.');
            return self::FAILURE;
        }
        if ($this->option('force') && !$this->confirm('محتوای نمونه هم‌نام موجود بازنویسی شود؟ داده‌های دیگر حذف نمی‌شوند.', false)) {
            return self::SUCCESS;
        }
        $summary = ProfileApplier::apply($profile, !$this->option('no-demo'), (bool) $this->option('force'));
        $this->info("پروفایل «{$profile}» اعمال شد. برگه جدید: {$summary['pages']}، محصول: {$summary['products']}، محتوا: {$summary['showcase']}");
        return self::SUCCESS;
    }
}
