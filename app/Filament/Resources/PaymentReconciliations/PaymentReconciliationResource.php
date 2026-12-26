<?php
namespace App\Filament\Resources\PaymentReconciliations;

use App\Filament\Resources\PaymentReconciliations\Pages;
use App\Models\PaymentReconciliationIssue;
use App\Services\Commerce\PaymentReconciliationService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/** Payment reconciliation report (v6): scan, review, resolve mismatches. */
class PaymentReconciliationResource extends Resource
{
    protected static ?string $model = PaymentReconciliationIssue::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-scale';
    protected static ?string $navigationLabel = 'مغایرت پرداخت‌ها';
    protected static ?string $modelLabel = 'مغایرت پرداخت';
    protected static ?string $pluralModelLabel = 'مغایرت‌های پرداخت';
    protected static ?string $slug = 'payment-reconciliation';
    protected static ?int $navigationSort = 27;
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        return $user && method_exists($user, 'hasRole') && $user->hasRole('admin', 'shop_manager');
    }
    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }

    public static function getNavigationBadge(): ?string
    {
        try {
            $n = PaymentReconciliationIssue::where('status', 'open')->count();
            return $n ? (string) $n : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('severity')->label('شدت')->badge()
                    ->formatStateUsing(fn ($s) => ['critical' => 'بحرانی', 'warning' => 'هشدار', 'info' => 'اطلاع'][$s] ?? $s)
                    ->color(fn ($s) => match ($s) { 'critical' => 'danger', 'warning' => 'warning', default => 'gray' }),
                Tables\Columns\TextColumn::make('type')->label('نوع')
                    ->formatStateUsing(fn ($s, PaymentReconciliationIssue $r) => $r->typeLabel()),
                Tables\Columns\TextColumn::make('order.number')->label('سفارش')->placeholder('—')->searchable(),
                Tables\Columns\TextColumn::make('message')->label('توضیح')->limit(80)->wrap(),
                Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
                    ->formatStateUsing(fn ($s, PaymentReconciliationIssue $r) => $r->statusLabel())
                    ->color(fn ($s) => match ($s) { 'open' => 'warning', 'resolved' => 'success', default => 'gray' }),
                Tables\Columns\TextColumn::make('created_at')->label('کشف')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('وضعیت')
                    ->options(PaymentReconciliationIssue::STATUSES)->default('open'),
                Tables\Filters\SelectFilter::make('type')->label('نوع')
                    ->options(PaymentReconciliationIssue::TYPES),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                Actions\Action::make('scan')->label('مغایرت‌گیری دوباره')->icon('heroicon-o-arrow-path')
                    ->action(function (): void {
                        $result = PaymentReconciliationService::scan();
                        Notification::make()
                            ->title('مغایرت‌گیری انجام شد')
                            ->body($result['open'].' مورد باز، '.$result['created'].' مورد تازه، '.$result['resolved'].' مورد بسته شد.')
                            ->success()->send();
                    }),
            ])
            ->actions([
                Actions\Action::make('resolve')->label('حل شد')->icon('heroicon-o-check-circle')
                    ->visible(fn (PaymentReconciliationIssue $r) => $r->status === 'open')
                    ->requiresConfirmation()
                    ->modalDescription('اگر بازپرداخت درگاهی است، با این کار انجام دستی آن ثبت می‌شود.')
                    ->action(fn (PaymentReconciliationIssue $r) => PaymentReconciliationService::resolve($r, Auth::id())),
                Actions\Action::make('ignore')->label('نادیده بگیر')->icon('heroicon-o-eye-slash')
                    ->visible(fn (PaymentReconciliationIssue $r) => $r->status === 'open')
                    ->action(fn (PaymentReconciliationIssue $r) => PaymentReconciliationService::resolve($r, Auth::id(), ignore: true)),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPaymentReconciliations::route('/')];
    }
}
