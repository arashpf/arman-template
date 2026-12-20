<?php
namespace App\Filament\Resources\WalletTransactions\Pages;
use App\Filament\Resources\WalletTransactions\WalletTransactionResource;
use App\Models\User;
use App\Services\Commerce\WalletService;
use DomainException;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListWalletTransactions extends ListRecords
{
    protected static string $resource = WalletTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('adjustWallet')->label('شارژ / برداشت دستی')
                ->icon('heroicon-o-plus-circle')
                ->form([
                    Forms\Components\Select::make('user_id')->label('مشتری')->required()->searchable()
                        ->options(fn () => User::query()->orderBy('name')->limit(500)->pluck('name', 'id')),
                    Forms\Components\Select::make('direction')->label('نوع')->required()
                        ->options(['credit' => 'شارژ (افزایش موجودی)', 'debit' => 'برداشت (کاهش موجودی)'])
                        ->default('credit'),
                    Forms\Components\TextInput::make('amount')->label('مبلغ (تومان)')
                        ->numeric()->integer()->minValue(1)->required(),
                    Forms\Components\TextInput::make('description')->label('توضیح')->maxLength(255)
                        ->default('اصلاح دستی مدیر'),
                ])
                ->action(function (array $data): void {
                    $user = User::findOrFail($data['user_id']);
                    try {
                        $signed = $data['direction'] === 'debit' ? -(int) $data['amount'] : (int) $data['amount'];
                        WalletService::adjust($user, $signed, $data['description'] ?? null);
                        Notification::make()->title('کیف پول به‌روز شد.')->success()->send();
                    } catch (DomainException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
