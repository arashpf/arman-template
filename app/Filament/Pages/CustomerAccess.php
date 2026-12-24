<?php
namespace App\Filament\Pages;

use App\Models\Site;
use App\Support\ClientPermissions;
use App\Support\CurrentSite;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * v18 builder page: per-site customer-panel permission matrix.
 * The builder picks a preset («فقط محتوا» / «مدیریت فروشگاه» /
 * «مدیر سایت») or sets each module's level by hand. Enforcement is
 * server-side (policies + page canAccess), and the matrix travels
 * inside the customer zip. Builder-only: this page lives in
 * app/Filament/Pages, which the customer package never contains.
 */
class CustomerAccess extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-lock-closed';
    protected static ?string $navigationLabel = 'دسترسی‌های پنل مشتری';
    protected static ?string $title = 'دسترسی‌های پنل مشتری';
    protected static string|\UnitEnum|null $navigationGroup = 'تحویل و انتشار';
    protected static ?int $navigationSort = 5;
    protected string $view = 'filament.pages.customer-access';
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdmin() === true;
    }

    public function currentSite(): ?Site
    {
        $id = session('arman_current_site_id');
        $site = ($id ? Site::find($id) : null) ?? CurrentSite::get() ?? Site::primary();
        if ($site) CurrentSite::set($site);
        return $site;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->form->fill(ClientPermissions::forSite($this->currentSite()));
    }

    public function form(Schema $schema): Schema
    {
        $options = [];
        foreach (ClientPermissions::LEVELS as $level => [, $label]) {
            $options[$level] = $label;
        }
        $fields = [];
        foreach (ClientPermissions::MODULES as $module => $label) {
            $fields[] = Forms\Components\Select::make($module)
                ->label($label)->options($options)->native(false)->required();
        }
        $siteName = $this->currentSite()?->name ?? 'سایت فعلی';
        return $schema->components([
            Section::make('دسترسی مشتری سایت «'.$siteName.'»')
                ->description('برای هر بخش مشخص کنید مشتری در پنل خودش چه کاری می‌تواند بکند. '
                    .'بخش «بدون دسترسی» هم از منوی مشتری حذف می‌شود و هم لینک مستقیمش بسته است. '
                    .'این دسترسی‌ها داخل زیپ تحویل مشتری هم می‌روند.')
                ->schema($fields)->columns(2),
        ])->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        $actions = [];
        foreach (ClientPermissions::presets() as $key => [$label]) {
            $actions[] = Action::make('preset_'.$key)->label('قالب آماده: '.$label)
                ->color('gray')->action(fn () => $this->applyPreset($key));
        }
        $actions[] = Action::make('save')->label('ذخیره دسترسی‌ها')
            ->icon('heroicon-o-check')->action(fn () => $this->save());
        return $actions;
    }

    public function applyPreset(string $preset): void
    {
        abort_unless(static::canAccess(), 403);
        $presets = ClientPermissions::presets();
        if (!isset($presets[$preset])) return;
        $this->form->fill($presets[$preset][1]);
        Notification::make()->title('قالب «'.$presets[$preset][0].'» انتخاب شد')
            ->body('برای اعمال نهایی، «ذخیره دسترسی‌ها» را بزنید.')->success()->send();
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $site = $this->currentSite();
        abort_unless($site, 404);
        ClientPermissions::setForSite($site,
            array_merge($this->data ?? [], $this->form->getState()));
        \App\Support\ActivityLogger::log('client.permissions_saved', null,
            'دسترسی‌های پنل مشتری سایت «'.$site->name.'» ذخیره شد');
        Notification::make()->title('دسترسی‌های پنل مشتری ذخیره شد')
            ->body('از این به بعد مشتری همین سایت فقط به بخش‌های مجاز دسترسی دارد.')
            ->success()->send();
    }
}
