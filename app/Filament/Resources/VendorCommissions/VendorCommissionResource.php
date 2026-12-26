<?php
namespace App\Filament\Resources\VendorCommissions;
use App\Filament\Resources\VendorCommissions\Pages;
use App\Models\VendorCommission;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: marketplace). */
class VendorCommissionResource extends Resource
{
    protected static ?string $model = VendorCommission::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel = 'کمیسیون فروشندگان';
    protected static ?string $modelLabel = 'کمیسیون';
    protected static ?string $pluralModelLabel = 'کمیسیون‌ها';
    protected static ?string $slug = 'vendor-commissions';
    protected static ?int $navigationSort = 61;
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('marketplace'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('vendor.name')->label('فروشنده')->disabled(),
        Forms\Components\TextInput::make('order.number')->label('سفارش')->disabled(),
        Forms\Components\TextInput::make('gross_amount')->label('مبلغ ناخالص')->disabled(),
        Forms\Components\TextInput::make('commission_amount')->label('کمیسیون')->disabled(),
        Forms\Components\TextInput::make('vendor_amount')->label('سهم فروشنده')->disabled(),
        Forms\Components\TextInput::make('status')->label('وضعیت')->disabled(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('vendor.name')->label('فروشنده')->placeholder('—'),
        Tables\Columns\TextColumn::make('order.number')->label('سفارش')->placeholder('—'),
        Tables\Columns\TextColumn::make('gross_amount')->label('ناخالص')->numeric(),
        Tables\Columns\TextColumn::make('commission_amount')->label('کمیسیون')->numeric(),
        Tables\Columns\TextColumn::make('vendor_amount')->label('سهم فروشنده')->numeric(),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge(),
        Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListVendorCommissions::route('/'), 'edit' => Pages\EditVendorCommission::route('/{record}/edit')]; }
}
