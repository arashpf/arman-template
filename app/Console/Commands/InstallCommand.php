<?php
namespace App\Console\Commands;
use App\Models\User;
use Database\Seeders\CmsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
class InstallCommand extends Command
{
    protected $signature = 'arman:install
        {--admin-name= : نام مدیر سایت}
        {--admin-email= : ایمیل مدیر سایت}
        {--admin-password= : رمز مدیر سایت (ترجیحاً از ADMIN_PASSWORD در .env)}
        {--migrate : اجرای مایگریشن‌ها بدون پرسش}
        {--force : اجرای بدون پرسش تأیید}
        {--profile= : پروفایل نوع سایت (industrial, corporate, shop, catalog, medical, restaurant, education, blog, landing)}';
    protected $description = 'نصب آرمان: مایگریشن، تنظیمات پیش‌فرض، منوها و ساخت اولین مدیر سایت';
    public function handle(): int
    {
        $this->info('نصب آرمان (PHP-Press) شروع شد.');
        if ($this->option('migrate') || $this->option('force') || $this->confirm('مایگریشن‌های دیتابیس اجرا شود؟', true)) {
            $this->call('migrate', ['--force' => true]);
        }
        $this->call('db:seed', ['--class' => SettingsSeeder::class, '--force' => true]);
        $this->call('db:seed', ['--class' => CmsSeeder::class, '--force' => true]);
        if ($profile = $this->option('profile')) {
            if (config('profiles.'.$profile) === null) { $this->error('پروفایل نامعتبر است.'); return self::FAILURE; }
            \App\Services\ProfileApplier::apply($profile, true, false);
            $this->info("پروفایل {$profile} اعمال شد.");
        }
        $name = $this->option('admin-name') ?: env('ADMIN_NAME') ?: $this->ask('نام مدیر سایت', 'مدیر سایت');
        $email = $this->option('admin-email') ?: env('ADMIN_EMAIL') ?: $this->ask('ایمیل مدیر سایت');
        $password = $this->option('admin-password') ?: env('ADMIN_PASSWORD');
        if (!$password && User::where('email', $email)->doesntExist()) $password = $this->secret('رمز مدیر سایت (حداقل ۱۰ نویسه)');
        $validator = Validator::make(
            ['name'=>$name,'email'=>$email,'password'=>$password],
            ['name'=>['required','string','max:120'],'email'=>['required','email','max:190'],'password'=>['nullable','string','min:10']],
            ['email.required'=>'ایمیل مدیر الزامی است.','email.email'=>'ایمیل مدیر معتبر نیست.','password.min'=>'رمز مدیر باید حداقل ۱۰ نویسه باشد.']
        );
        if ($validator->fails()) { foreach ($validator->errors()->all() as $e) $this->error($e); return self::FAILURE; }
        $user = User::firstOrNew(['email'=>$email]);
        $user->name = $name; $user->is_admin = true; $user->role = 'admin';
        if ($password) $user->password = Hash::make($password);
        if (!$user->exists && !$password) { $this->error('برای ساخت مدیر جدید، رمز الزامی است.'); return self::FAILURE; }
        $user->save();
        try { $this->call('storage:link'); } catch (\Throwable) { $this->warn('لینک storage ساخته نشد؛ دستی اجرا کنید: php artisan storage:link'); }
        @file_put_contents(storage_path('app/installed.lock'), now()->toIso8601String());
        $this->info('نصب کامل شد. پنل مدیریت: '.url('/admin'));
        $this->line('برای امنیت، ADMIN_PASSWORD را بعد از نصب از .env حذف کنید.');
        return self::SUCCESS;
    }
}
