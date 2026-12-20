<?php
namespace App\Filament\Pages;
use App\Services\ProfileApplier;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
class SiteProfile extends Page implements HasForms
{
    use InteractsWithForms;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationLabel = 'پروفایل سایت';
    protected static ?string $title = 'پروفایل نوع سایت و صنعت';
    protected static string|\UnitEnum|null $navigationGroup = 'راه‌اندازی سایت';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.pages.site-profile';
    public ?array $data = [];
    public static function canAccess(): bool { return Auth::user()?->isAdmin() === true; }
    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->form->fill([
            'profile'=>\App\Models\Setting::get('site_profile', 'corporate'),
            'with_demo'=>true,'force'=>false,
        ]);
    }
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('اعمال پروفایل')->description('ماژول‌ها، قالب، پالت، حالت فروش، منو و برگه‌های لازم بر اساس نوع کسب‌وکار تنظیم می‌شوند. داده موجود پاک نمی‌شود.')
                ->schema([
                    Forms\Components\Select::make('profile')->label('نوع سایت')->required()
                        ->options(collect(ProfileApplier::profiles())->map(fn ($p) => $p['name'])->all())
                        ->helperText(collect(ProfileApplier::profiles())->map(fn ($p) => $p['name'].': '.$p['description'])->implode(' | ')),
                    Forms\Components\Toggle::make('with_demo')->label('ساخت برگه/منو/محتوای نمونه این صنعت')->default(true),
                    Forms\Components\Toggle::make('force')->label('بازنویسی محتوای نمونه هم‌نام موجود')
                        ->helperText('فقط وقتی روشن کنید که می‌خواهید برگه و منوی نمونه جایگزین شود.'),
                ])->columns(1),
        ])->statePath('data');
    }
    protected function getHeaderActions(): array
    {
        return [Action::make('apply')->label('اعمال پروفایل')->icon('heroicon-o-bolt')
            ->requiresConfirmation()->modalHeading('پروفایل سایت اعمال شود؟')
            ->modalDescription('تنظیمات ظاهر، ماژول‌ها و حالت فروش تغییر می‌کند؛ محتوای موجود حذف نمی‌شود.')
            ->action(fn () => $this->apply())];
    }
    public function apply(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        $summary = ProfileApplier::apply($data['profile'], (bool) $data['with_demo'], (bool) $data['force']);
        Notification::make()->success()
            ->title('پروفایل اعمال شد')
            ->body("برگه جدید: {$summary['pages']}، محصول: {$summary['products']}، نمونه‌کار/تیم: {$summary['showcase']}")
            ->send();
    }
    public function getViewData(): array
    {
        return ['profiles'=>ProfileApplier::profiles(),'current'=>\App\Models\Setting::get('site_profile')];
    }
}
