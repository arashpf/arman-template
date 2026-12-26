<?php
namespace App\Filament\Resources\Installments;
use App\Filament\Resources\Installments\Pages;
use App\Models\Installment;
use App\Models\Order;
use App\Support\Persian;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema as DbSchema;
use Throwable;

/** All installments across orders: due dates, partial payments, overdue. */
class InstallmentResource extends Resource
{
    protected static ?string $model = Installment::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationLabel = 'اقساط';
    protected static ?string $modelLabel = 'قسط';
    protected static ?string $pluralModelLabel = 'قسط‌ها';
    protected static ?string $slug = 'installments';
    protected static ?int $navigationSort = 23;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (!$user || !class_exists(Installment::class)) return false;
        try {
            if (!DbSchema::hasTable('installments')) return false;
        } catch (Throwable) {
            return false;
        }
        return method_exists($user, 'hasRole')
            ? $user->hasRole('admin', 'shop_manager')
            : $user->isAdmin() === true;
    }

    public static function form(Schema $schema): Schema
    {
        $money = fn (string $name, string $label) => Forms\Components\TextInput::make($name)
            ->label($label)->numeric()->integer()->minValue(0)->nullable();
        return $schema->components([
            Forms\Components\Select::make('order_id')->label('سفارش')->required()->searchable()
                ->options(fn () => Order::query()->latest('id')->limit(200)->pluck('number', 'id')),
            Forms\Components\TextInput::make('sequence')->label('شماره قسط')
                ->numeric()->integer()->minValue(1)->nullable(),
            $money('amount', 'مبلغ قسط (تومان)')->required(),
            $money('paid_amount', 'مبلغ پرداخت‌شده (تومان)'),
            Forms\Components\DatePicker::make('due_date')->label('سررسید')->nullable(),
            Forms\Components\DateTimePicker::make('paid_at')->label('زمان پرداخت')->nullable(),
            Forms\Components\Select::make('status')->label('وضعیت')
                ->options(Installment::STATUSES)->default('pending')->required(),
            Forms\Components\Textarea::make('note')->label('یادداشت')->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('order.number')->label('سفارش')->searchable(),
            Tables\Columns\TextColumn::make('order.customer_name')->label('مشتری')->searchable()->toggleable(),
            Tables\Columns\TextColumn::make('sequence')->label('قسط')
                ->formatStateUsing(fn ($s) => $s ? Persian::digits($s) : '—'),
            Tables\Columns\TextColumn::make('amount')->label('مبلغ')
                ->formatStateUsing(fn ($s) => Persian::price($s)),
            Tables\Columns\TextColumn::make('paid_amount')->label('پرداخت‌شده')
                ->formatStateUsing(fn ($s) => Persian::price($s ?? 0))->toggleable(),
            Tables\Columns\TextColumn::make('balance')->label('مانده')
                ->getStateUsing(fn (Installment $r) => method_exists($r, 'balanceDue')
                    ? $r->balanceDue() : max(0, (int) $r->amount - (int) $r->paid_amount))
                ->formatStateUsing(fn ($s) => Persian::price($s)),
            Tables\Columns\TextColumn::make('due_date')->label('سررسید')->date('Y-m-d')->sortable(),
            Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
                ->getStateUsing(fn (Installment $r) => method_exists($r, 'statusLabel')
                    ? $r->statusLabel() : (Installment::STATUSES[$r->status] ?? $r->status)),
        ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('وضعیت')->options(Installment::STATUSES),
                Tables\Filters\Filter::make('overdue')->label('سررسید گذشته و پرداخت‌نشده')
                    ->query(fn (Builder $q) => $q->whereIn('status', ['pending', 'partial', 'overdue'])
                        ->whereDate('due_date', '<', now()->toDateString())),
                Tables\Filters\Filter::make('due_soon')->label('سررسید تا ۷ روز آینده')
                    ->query(fn (Builder $q) => $q->whereIn('status', ['pending', 'partial'])
                        ->whereBetween('due_date', [now()->toDateString(), now()->addDays(7)->toDateString()])),
            ])
            ->defaultSort('due_date')
            ->actions([
                Actions\Action::make('markPaid')->label('ثبت پرداخت کامل')->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->visible(fn (Installment $r) => !method_exists($r, 'isPaid') || !$r->isPaid())
                    ->action(function (Installment $record): void {
                        $record->update([
                            'paid_amount' => $record->amount,
                            'status' => 'paid',
                            'paid_at' => now(),
                        ]);
                        Notification::make()->title('قسط پرداخت‌شده ثبت شد')->success()->send();
                    }),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListInstallments::route('/'), 'create' => Pages\CreateInstallment::route('/create'), 'edit' => Pages\EditInstallment::route('/{record}/edit')];
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            if (!DbSchema::hasTable('installments')) return null;
            $n = Installment::query()->whereIn('status', ['pending', 'partial', 'overdue'])
                ->whereDate('due_date', '<', now()->toDateString())->count();
            return $n ? (string) $n : null;
        } catch (Throwable) {
            return null;
        }
    }
}
