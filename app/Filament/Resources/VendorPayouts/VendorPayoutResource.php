<?php
namespace App\Filament\Resources\VendorPayouts;
use App\Filament\Resources\VendorPayouts\Pages;
use App\Models\VendorPayout;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: marketplace). */
class VendorPayoutResource extends Resource
{
    protected static ?string $model = VendorPayout::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-down-tray';
    protected static ?string $navigationLabel = 'تسویه فروشندگان';
    protected static ?string $modelLabel = 'تسویه';
    protected static ?string $pluralModelLabel = 'تسویه‌ها';
    protected static ?string $slug = 'vendor-payouts';
    protected static ?int $navigationSort = 62;
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('marketplace'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('vendor_id')->label('فروشنده')->relationship('vendor','name')->searchable()->required(),
        Forms\Components\TextInput::make('amount')->label('مبلغ (تومان)')->numeric()->integer()->minValue(0)->nullable(),
        Forms\Components\Select::make('status')->label('وضعیت')->options(VendorPayout::STATUSES)->required(),
        Forms\Components\TextInput::make('reference')->label('مرجع پرداخت')->maxLength(190),
        Forms\Components\TextInput::make('note')->label('یادداشت')->maxLength(190),
        Forms\Components\DateTimePicker::make('paid_at')->label('زمان پرداخت')->nullable(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('vendor.name')->label('فروشنده')->placeholder('—'),
        Tables\Columns\TextColumn::make('amount')->label('مبلغ')->numeric(),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge(),
        Tables\Columns\TextColumn::make('paid_at')->label('پرداخت')->dateTime('Y-m-d H:i')->placeholder('—'),
        Tables\Columns\TextColumn::make('created_at')->label('درخواست')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListVendorPayouts::route('/'), 'create' => Pages\CreateVendorPayout::route('/create'), 'edit' => Pages\EditVendorPayout::route('/{record}/edit')]; }
}
