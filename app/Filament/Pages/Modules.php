<?php
namespace App\Filament\Pages;
use App\Support\Modules as ModuleRegistry;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
class Modules extends Page implements HasForms
{
    use InteractsWithForms;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-puzzle-piece';
    protected static ?string $navigationLabel = 'ماژول‌ها';
    protected static ?string $title = 'ماژول‌ها و افزونه‌ها';
    protected static string|\UnitEnum|null $navigationGroup = 'تنظیمات';
    protected static ?int $navigationSort = 50;
    protected string $view = 'filament.pages.modules';
    public ?array $data = [];
    public static function canAccess(): bool { return Auth::user()?->isAdmin() === true; }
    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $values = [];
        foreach (array_keys(ModuleRegistry::all()) as $key) {
            $values[$key] = ModuleRegistry::enabled($key);
        }
        $this->form->fill($values);
    }
    public function form(Schema $schema): Schema
    {
        $components = [];
        foreach (ModuleRegistry::all() as $key => $meta) {
            $components[] = Forms\Components\Toggle::make($key)
                ->label($meta['name'].' (نسخه '.$meta['version'].')')
                ->helperText($meta['description']);
        }
        return $schema->components([
            Section::make('ماژول‌های فعال')->schema($components)->columns(2)
                ->description('خاموش‌کردن ماژول، روت‌ها و منوی پنل آن را می‌بندد؛ داده‌ها حذف نمی‌شوند.'),
        ])->statePath('data');
    }
    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        foreach ($this->form->getState() as $key => $enabled) {
            ModuleRegistry::setEnabled($key, (bool) $enabled);
        }
        \App\Support\ActivityLogger::log('modules.updated', null, 'وضعیت ماژول‌ها تغییر کرد');
        Notification::make()->title('وضعیت ماژول‌ها ذخیره شد')->success()->send();
    }
}
