<?php
namespace App\Filament\Resources\WalletTransactions;
use App\Filament\Resources\WalletTransactions\Pages;
use App\Models\WalletTransaction;
use App\Support\Persian;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Wallet ledger (v5), read-only: rows are immutable audit records written
 * by WalletService. Manual charge/debit is the header action on the list
 * page, which also goes through the service (atomic + balance-checked).
 */
class WalletTransactionResource extends Resource
{
    use \App\Filament\Concerns\CustomerPanelResource; // v19 PDF menu
    protected static array $customerNav = ['مالی', 'کیف پول', 5];
    protected static ?string $model = WalletTransaction::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wallet';
    protected static ?string $navigationLabel = 'کیف پول مشتریان';
    protected static ?string $modelLabel = 'تراکنش کیف پول';
    protected static ?string $pluralModelLabel = 'تراکنش‌های کیف پول';
    protected static ?string $slug = 'wallet-transactions';
    protected static ?int $navigationSort = 25;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return static::inCustomerPanel(); } // v19: PDF menu in /customer only

    public static function canAccess(): bool
    {
        if (static::inCustomerPanel()) return \App\Support\ClientPermissions::currentClientCan('finance', 'view'); // v19
        $user = Auth::user();
        if (!$user) return false;
        return method_exists($user, 'hasRole')
            ? $user->hasRole('admin', 'shop_manager')
            : $user->isAdmin() === true;
    }

    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')->label('مشتری')
                    ->searchable()->placeholder('—'),
                Tables\Columns\TextColumn::make('type')->label('نوع')
                    ->formatStateUsing(fn ($s, WalletTransaction $r) => $r->typeLabel())
                    ->badge()
                    ->color(fn (WalletTransaction $r) => $r->type === 'credit' ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('amount')->label('مبلغ')
                    ->formatStateUsing(fn ($s, WalletTransaction $r) =>
                        ($r->type === 'debit' ? '−' : '+').Persian::price($s)),
                Tables\Columns\TextColumn::make('balance_after')->label('موجودی پس از تراکنش')
                    ->formatStateUsing(fn ($s) => Persian::price($s))->toggleable(),
                Tables\Columns\TextColumn::make('order.number')->label('سفارش')
                    ->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('description')->label('توضیح')
                    ->placeholder('—')->limit(50)->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->label('تاریخ')
                    ->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')->label('نوع')->options(WalletTransaction::TYPES),
            ])
            ->defaultSort('id', 'desc')
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListWalletTransactions::route('/')];
    }
}
