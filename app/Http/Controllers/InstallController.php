<?php
namespace App\Http\Controllers;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\CmsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Throwable;
/**
 * Web installer. Safety rules:
 * - Locked forever once storage/app/installed.lock exists.
 * - Also locked when an admin already exists (prevents takeover).
 * - Never overwrites an existing .env; only creates one from the example
 *   when missing, and never echoes secrets back.
 */
class InstallController extends Controller
{
    public static function lockPath(): string { return storage_path('app/installed.lock'); }
    public static function isInstalled(): bool
    {
        if (file_exists(self::lockPath())) return true;
        try {
            return Schema::hasTable('users') && User::where('is_admin', true)->exists();
        } catch (Throwable) { return false; }
    }
    public function show()
    {
        abort_if(self::isInstalled(), 403, 'آرمان قبلاً نصب شده است.');
        $checks = [
            'PHP >= 8.2' => version_compare(PHP_VERSION, '8.2.0', '>='),
            'افزونه pdo' => extension_loaded('pdo'),
            'افزونه mbstring' => extension_loaded('mbstring'),
            'افزونه openssl' => extension_loaded('openssl'),
            'افزونه zip (برای بکاپ)' => extension_loaded('zip'),
            'پوشه storage قابل نوشتن' => is_writable(storage_path()),
            'پوشه bootstrap/cache قابل نوشتن' => is_writable(base_path('bootstrap/cache')),
            'فایل .env موجود است' => file_exists(base_path('.env')),
        ];
        return view('install.index', ['checks' => $checks]);
    }
    public function store(Request $request)
    {
        abort_if(self::isInstalled(), 403, 'آرمان قبلاً نصب شده است.');
        $data = $request->validate([
            'site_name' => ['required','string','max:120'],
            'admin_name' => ['required','string','max:120'],
            'admin_email' => ['required','email','max:190'],
            'admin_password' => ['required','confirmed', Password::min(10)],
            'demo_kit' => ['nullable','in:none,corporate,shop'],
        ], [], [
            'site_name'=>'نام سایت','admin_name'=>'نام مدیر',
            'admin_email'=>'ایمیل مدیر','admin_password'=>'رمز مدیر',
        ]);
        $this->ensureEnvFile($request);
        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('db:seed', ['--class' => SettingsSeeder::class, '--force' => true]);
        Artisan::call('db:seed', ['--class' => CmsSeeder::class, '--force' => true]);
        Setting::set('site_name', $data['site_name']);
        $admin = User::firstOrNew(['email' => $data['admin_email']]);
        $admin->fill([
            'name' => $data['admin_name'], 'is_admin' => true, 'role' => 'admin',
            'password' => Hash::make($data['admin_password']),
        ])->save();
        if (!empty($data['demo_kit']) && $data['demo_kit'] !== 'none') {
            Artisan::call('arman:demo', ['kit' => $data['demo_kit']]);
        }
        try { Artisan::call('storage:link'); } catch (Throwable) {}
        file_put_contents(self::lockPath(), now()->toIso8601String());
        return redirect('/admin')->with('success', 'نصب کامل شد. با حساب مدیر وارد شوید.');
    }
    private function ensureEnvFile(Request $request): void
    {
        $env = base_path('.env');
        if (file_exists($env)) return; // never overwrite existing secrets
        $example = base_path('.env.example');
        if (!file_exists($example)) return;
        $contents = file_get_contents($example);
        $contents = preg_replace('/^APP_URL=.*$/m', 'APP_URL='.$request->getSchemeAndHttpHost(), $contents);
        file_put_contents($env, $contents);
        try { Artisan::call('key:generate', ['--force' => true]); } catch (Throwable) {}
    }
}
