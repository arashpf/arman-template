<?php
namespace App\Filament\Pages;

use App\Support\ClientDelivery;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

/**
 * Delivery checklist (v9): is this client site ready to hand over?
 * Scored from real data; each item links to the page that fixes it.
 * Plus a one-click delivery-package export (no secrets inside).
 */
class DeliveryChecklist extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationLabel = 'چک‌لیست تحویل به مشتری';
    protected static ?string $title = 'چک‌لیست تحویل سایت به مشتری';
    protected static string|\UnitEnum|null $navigationGroup = 'تحویل و انتشار';
    protected static ?int $navigationSort = 4;
    protected string $view = 'filament.pages.delivery-checklist';

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdmin() === true;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function getChecklist(): array
    {
        return ClientDelivery::checklist();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportPackage')->label('خروجی بسته تحویل (JSON)')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn () => $this->exportPackage()),
            Action::make('previewSite')->label('پیش‌نمایش سایت')->icon('heroicon-o-eye')
                ->action(fn () => redirect()->to(\App\Support\ThemeStudio::startPreview(\App\Support\Theme::active()))),
        ];
    }

    public function exportPackage()
    {
        abort_unless(static::canAccess(), 403);
        $package = ClientDelivery::exportPackage();
        \App\Support\ActivityLogger::log('delivery.exported', null, 'بسته تحویل مشتری خروجی گرفته شد');
        return response()->streamDownload(
            fn () => print(json_encode($package, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)),
            'arman-client-delivery.json',
            ['Content-Type' => 'application/json']
        );
    }
}
