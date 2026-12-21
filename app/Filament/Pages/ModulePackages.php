<?php
namespace App\Filament\Pages;
use App\Models\InstalledModule;
use App\Services\Modules\ModulePackageInstaller;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

/**
 * ZIP module packages: super-admin upload into quarantine, scan-report
 * review, then explicit trust-confirmed activation. Uploading never
 * executes module code; activation makes the package loadable by
 * ModuleLoader from the next request — see ModulePackageInstaller.
 */
class ModulePackages extends Page
{
    use WithFileUploads;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-archive-box-arrow-down';
    protected static ?string $navigationLabel = 'نصب ماژول (ZIP)';
    protected static ?string $title = 'بسته‌های ماژول';
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    protected static ?int $navigationSort = 51;
    protected string $view = 'filament.pages.module-packages';

    public mixed $package = null;
    /** @var array<int,bool> explicit trust confirmation per module id */
    public array $trust = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->is_admin === true;
    }

    public function mount(): void { abort_unless(static::canAccess(), 403); }

    public function getViewData(): array
    {
        return [
            'modules' => Schema::hasTable('installed_modules')
                ? InstalledModule::with('installer')->latest()->get()
                : collect(),
            'migrated' => Schema::hasTable('installed_modules'),
            'loaderEnabled' => (bool) config('arman.modules.loader_enabled', true),
            'loadedSlugs' => \App\Services\Modules\ModuleLoader::loaded(),
            'loaderErrors' => \App\Services\Modules\ModuleLoader::errors(),
        ];
    }

    public function upload(ModulePackageInstaller $installer): void
    {
        abort_unless(static::canAccess(), 403);
        $this->validate([
            'package' => ['required', 'file', 'mimes:zip', 'max:10240'],
        ]);
        try {
            $module = $installer->installToQuarantine($this->package, Auth::user());
            $report = $module->scan_report ?? [];
            Notification::make()
                ->title("ماژول «{$module->name}» در قرنطینه قرار گرفت")
                ->body("یافته بحرانی: ".($report['critical'] ?? 0)." — هشدار: ".($report['warnings'] ?? 0).'. پیش از فعال‌سازی گزارش اسکن و کد منبع را بررسی کنید.')
                ->warning()->send();
        } catch (Throwable $e) {
            Notification::make()->title('نصب انجام نشد')->body($e->getMessage())->danger()->send();
        }
        $this->package = null;
    }

    public function activate(int $id, ModulePackageInstaller $installer): void
    {
        $trust = !empty($this->trust[$id]);
        // V8: the trust checkbox is the admin's approval of the exact
        // requested-permissions list shown in the scan report.
        $this->run(function (InstalledModule $m) use ($installer, $trust): void {
            $requested = array_column((array) ($m->scan_report['requested_permissions'] ?? []), 'code');
            $installer->activate($m, Auth::user(), $trust, $requested);
        }, $id, 'ماژول فعال شد و از درخواست بعدی بارگذاری می‌شود');
    }

    public function deactivate(int $id, ModulePackageInstaller $installer): void
    {
        $this->run(fn (InstalledModule $m) => $installer->deactivate($m, Auth::user()), $id, 'ماژول غیرفعال شد');
    }

    public function deleteModule(int $id, ModulePackageInstaller $installer): void
    {
        $this->run(function (InstalledModule $m) use ($installer): void {
            $installer->delete($m, Auth::user());
        }, $id, 'ماژول حذف شد');
    }

    private function run(callable $action, int $id, string $success): void
    {
        abort_unless(static::canAccess(), 403);
        try {
            $action(InstalledModule::findOrFail($id));
            Notification::make()->title($success)->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('انجام نشد')->body($e->getMessage())->danger()->send();
        }
    }
}
