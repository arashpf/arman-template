<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
class MakeArmanModuleCommand extends Command
{
    protected $signature = 'make:arman-module {key : کلید انگلیسی ماژول} {--name= : نام فارسی ماژول}';
    protected $description = 'ساخت اسکلت ماژول جدید آرمان';
    public function handle(): int
    {
        $key = Str::snake(strtolower((string) $this->argument('key')));
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $key)) { $this->error('کلید ماژول نامعتبر است.'); return self::FAILURE; }
        $class = Str::studly($key).'Module';
        $path = app_path('Modules/'.$class.'.php');
        if (File::exists($path)) { $this->error('این ماژول از قبل وجود دارد.'); return self::FAILURE; }
        File::ensureDirectoryExists(dirname($path));
        $name = $this->option('name') ?: $key;
        File::put($path, <<<PHP
<?php
namespace App\\Modules;
/**
 * ماژول {$name}
 * ۱) این ماژول را به config/modules.php اضافه کنید.
 * ۲) روت‌ها را با middleware('module:{$key}') گیت کنید.
 * ۳) در ریسورس Filament متد canAccess را با Modules::enabled('{$key}') محدود کنید.
 * ۴) برای رویدادها از Modules::hook('{$key}.something', \$payload) استفاده کنید.
 */
class {$class}
{
    public const KEY = '{$key}';
    public static function enabled(): bool
    {
        return \\App\\Support\\Modules::enabled(self::KEY);
    }
}
PHP);
        $this->info("ماژول {$key} ساخته شد: app/Modules/{$class}.php");
        $this->line("قدم بعدی: افزودن '{$key}' به config/modules.php و گیت‌کردن روت/پنل آن.");
        return self::SUCCESS;
    }
}
