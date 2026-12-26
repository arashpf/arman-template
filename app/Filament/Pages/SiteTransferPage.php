<?php
namespace App\Filament\Pages;
use App\Services\SiteTransfer;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;
class SiteTransferPage extends Page implements HasForms
{
    use InteractsWithForms;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-down-tray';
    protected static ?string $navigationLabel = 'خروجی / ورودی سایت';
    protected static ?string $title = 'کلون‌کردن پیکربندی سایت';
    protected static string|\UnitEnum|null $navigationGroup = 'تحویل و انتشار';
    protected static ?int $navigationSort = 3;
    protected string $view = 'filament.pages.site-transfer';
    public ?array $data = [];
    public static function canAccess(): bool { return Auth::user()?->isAdmin() === true; }
    public function mount(): void { abort_unless(static::canAccess(), 403); $this->form->fill(['force'=>false]); }
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('ورودی JSON')->description('خروجی یک سایت وب‌فورج را اینجا بچسبانید. سکرت‌ها و اسکریپت‌ها هرگز وارد نمی‌شوند.')
                ->schema([
                    Forms\Components\Textarea::make('json')->label('JSON خروجی سایت')->rows(12)->required(),
                    Forms\Components\Toggle::make('force')->label('بازنویسی برگه و منوی هم‌نام موجود'),
                ]),
        ])->statePath('data');
    }
    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('دانلود خروجی JSON')->icon('heroicon-o-arrow-down-tray')
                ->action(fn (): StreamedResponse => $this->export()),
            Action::make('import')->label('وارد کردن')->icon('heroicon-o-arrow-up-tray')
                ->requiresConfirmation()->action(fn () => $this->import()),
        ];
    }
    public function export(): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);
        $json = json_encode(SiteTransfer::export(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        return response()->streamDownload(fn () => print($json), 'arman-site-export.json', ['Content-Type'=>'application/json']);
    }
    public function import(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        $decoded = json_decode((string) $data['json'], true);
        if (!is_array($decoded)) {
            Notification::make()->title('JSON معتبر نیست')->danger()->send();
            return;
        }
        try {
            $summary = SiteTransfer::import($decoded, (bool) $data['force']);
            Notification::make()->success()->title('ورودی انجام شد')
                ->body("تنظیمات: {$summary['settings']}، برگه: {$summary['pages']}، منو: {$summary['menus']}")->send();
        } catch (\Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }
}
