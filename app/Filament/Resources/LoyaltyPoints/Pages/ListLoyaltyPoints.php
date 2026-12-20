<?php
namespace App\Filament\Resources\LoyaltyPoints\Pages;
use App\Filament\Resources\LoyaltyPoints\LoyaltyPointResource;
use App\Models\User;
use App\Services\Commerce\LoyaltyService;
use DomainException;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListLoyaltyPoints extends ListRecords
{
    protected static string $resource = LoyaltyPointResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('expireDue')->label('اجرای انقضای امتیازها')
                ->icon('heroicon-o-clock')->requiresConfirmation()
                ->modalDescription('فقط مانده خرج‌نشده دسته‌های سررسیدشده کم و برای هر کدام ردیف انقضا ثبت می‌شود.')
                ->action(function (): void {
                    $result = LoyaltyService::expireDue();
                    Notification::make()->title('انقضا انجام شد')
                        ->body($result['points'].' امتیاز از '.$result['users'].' کاربر منقضی شد.')
                        ->success()->send();
                }),
            Actions\Action::make('expiryReport')->label('گزارش انقضا')
                ->icon('heroicon-o-chart-bar')
                ->action(function (): void {
                    $soon = LoyaltyService::expiringSoon(30);
                    Notification::make()->title('گزارش انقضای امتیاز')
                        ->body('در آستانه انقضا (۳۰ روز): '.$soon->count().' دسته، '.$soon->sum('remaining_points')
                            .' امتیاز. منقضی‌شده تاکنون: '.LoyaltyService::expiredLots()->count().' ردیف.')
                        ->info()->send();
                }),
            Actions\Action::make('adjustPoints')->label('اصلاح دستی امتیاز')
                ->icon('heroicon-o-plus-circle')
                ->form([
                    Forms\Components\Select::make('user_id')->label('مشتری')->required()->searchable()
                        ->options(fn () => User::query()->orderBy('name')->limit(500)->pluck('name', 'id')),
                    Forms\Components\TextInput::make('points')->label('امتیاز (مثبت یا منفی)')
                        ->numeric()->integer()->required()
                        ->helperText('عدد منفی از مانده مشتری کم می‌کند؛ مانده نمی‌تواند منفی شود.'),
                    Forms\Components\TextInput::make('description')->label('توضیح')->maxLength(255)
                        ->default('اصلاح دستی مدیر'),
                ])
                ->action(function (array $data): void {
                    $user = User::findOrFail($data['user_id']);
                    try {
                        LoyaltyService::adjust($user, (int) $data['points'], $data['description'] ?? null);
                        Notification::make()->title('امتیاز مشتری به‌روز شد.')->success()->send();
                    } catch (DomainException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
