<?php
namespace App\Filament\Resources\TableOrders;
use App\Filament\Resources\TableOrders\Pages;
use App\Models\TableOrder;
use App\Services\TableOrderService;
use Filament\Notifications\Notification;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class TableOrderResource extends Resource
{
    protected static ?string $model = TableOrder::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-fire';
    protected static ?string $navigationLabel = 'سفارش‌های سر میز (آشپزخانه)';
    protected static ?string $modelLabel = 'سفارش میز';
    protected static ?string $pluralModelLabel = 'سفارش‌های میز';
    protected static ?string $slug = 'table-orders';
    protected static ?int $navigationSort = 34;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\GrowthModules::enabled('restaurant'); }
    public static function getNavigationBadge(): ?string
    {
        try { $n = TableOrder::where('status','new')->count(); } catch (\Throwable) { return null; }
        return $n ? (string) $n : null;
    }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('number')->label('شماره سفارش')->disabled()->dehydrated(false),
        Forms\Components\Select::make('status')->label('وضعیت آشپزخانه')->options(TableOrder::STATUSES)->required(),
        Forms\Components\TextInput::make('customer_name')->label('نام مشتری')->maxLength(120)->nullable(),
        Forms\Components\TextInput::make('phone')->label('تلفن')->maxLength(40)->nullable(),
        Forms\Components\Textarea::make('note')->label('توضیح سفارش')->rows(2)->columnSpanFull(),
        Forms\Components\Repeater::make('items')->label('اقلام')->relationship('items')->columnSpanFull()->disabled()
            ->schema([
                Forms\Components\TextInput::make('title')->label('قلم'),
                Forms\Components\TextInput::make('quantity')->label('تعداد')->numeric(),
                Forms\Components\TextInput::make('price')->label('قیمت واحد (تومان)')->numeric(),
            ])->columns(3)->addable(false)->deletable(false),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('number')->label('شماره')->searchable(),
        Tables\Columns\TextColumn::make('table.name')->label('میز')->placeholder('بدون میز'),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
            ->formatStateUsing(fn ($s) => TableOrder::STATUSES[$s] ?? $s)
            ->color(fn ($s) => match ($s) { 'new' => 'warning', 'preparing' => 'info', 'ready' => 'success', 'cancelled' => 'danger', default => 'gray' }),
        Tables\Columns\TextColumn::make('payment_status')->label('پرداخت')->badge()
            ->formatStateUsing(fn ($s, TableOrder $r) => $r->paymentStatusLabel())
            ->color(fn ($s) => match ($s) { 'paid','cash' => 'success', 'pending_review' => 'warning', 'refunded' => 'danger', default => 'gray' }),
        Tables\Columns\TextColumn::make('total')->label('جمع (تومان)')->numeric(),
        Tables\Columns\TextColumn::make('created_at')->label('زمان')->dateTime('H:i Y-m-d')->sortable(),
    ])->defaultSort('created_at','desc')
        ->filters([
            Tables\Filters\SelectFilter::make('status')->label('وضعیت آشپزخانه')->options(TableOrder::STATUSES),
            Tables\Filters\SelectFilter::make('payment_status')->label('وضعیت پرداخت')->options(TableOrder::PAYMENT_STATUSES),
        ])
        ->actions([
            Actions\Action::make('advance')->label('مرحله بعد')->icon('heroicon-o-arrow-left')
                ->visible(fn (TableOrder $r) => in_array($r->status, ['new','preparing','ready'], true))
                ->action(function (TableOrder $r): void {
                    $next = ['new'=>'preparing','preparing'=>'ready','ready'=>'served'][$r->status];
                    try { TableOrderService::transition($r, $next); }
                    catch (\Throwable $e) { Notification::make()->title($e->getMessage())->danger()->send(); }
                }),
            Actions\Action::make('cancel')->label('لغو سفارش')->icon('heroicon-o-x-circle')->color('danger')
                ->visible(fn (TableOrder $r) => in_array($r->status, ['new','preparing'], true))
                ->requiresConfirmation()
                ->modalDescription('اگر آنلاین پرداخت شده باشد، بازپرداخت سفارش مرتبط هم ثبت می‌شود.')
                ->action(function (TableOrder $r): void {
                    try { TableOrderService::transition($r, 'cancelled'); }
                    catch (\Throwable $e) { Notification::make()->title($e->getMessage())->danger()->send(); }
                }),
            Actions\EditAction::make(), Actions\DeleteAction::make(),
        ])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListTableOrders::route('/'), 'create' => Pages\CreateTableOrder::route('/create'), 'edit' => Pages\EditTableOrder::route('/{record}/edit')]; }
}
