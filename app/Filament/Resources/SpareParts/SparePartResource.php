<?php
namespace App\Filament\Resources\SpareParts;
use App\Filament\Resources\SpareParts\Pages;
use App\Models\SparePart;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: industrial_ops). */
class SparePartResource extends Resource
{
    protected static ?string $model = SparePart::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationLabel = 'قطعات یدکی';
    protected static ?string $modelLabel = 'قطعه یدکی';
    protected static ?string $pluralModelLabel = 'قطعه‌های یدکی';
    protected static ?string $slug = 'spare-parts';
    protected static ?int $navigationSort = 82;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('industrial_ops'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('warehouse_id')->label('انبار')->relationship('warehouse','name')->searchable()->nullable(),
        Forms\Components\TextInput::make('sku')->label('کد قطعه')->maxLength(190),
        Forms\Components\TextInput::make('name')->label('نام قطعه')->required()->maxLength(190),
        Forms\Components\TextInput::make('unit')->label('واحد')->maxLength(190),
        Forms\Components\TextInput::make('quantity')->label('موجودی')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\TextInput::make('min_quantity')->label('حداقل موجودی')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\TextInput::make('cost_price')->label('قیمت تمام‌شده (تومان)')->numeric()->integer()->minValue(0)->nullable(),
        Forms\Components\TextInput::make('sale_price')->label('قیمت فروش (تومان)')->numeric()->integer()->minValue(0)->nullable(),
        Forms\Components\TextInput::make('location')->label('محل نگهداری')->maxLength(190),
        Forms\Components\Toggle::make('is_active')->label('فعال'),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('قطعه')->searchable(),
        Tables\Columns\TextColumn::make('sku')->label('کد')->placeholder('—'),
        Tables\Columns\TextColumn::make('warehouse.name')->label('انبار')->placeholder('—'),
        Tables\Columns\TextColumn::make('quantity')->label('موجودی')->placeholder('—'),
        Tables\Columns\TextColumn::make('min_quantity')->label('حداقل')->placeholder('—'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListSpareParts::route('/'), 'create' => Pages\CreateSparePart::route('/create'), 'edit' => Pages\EditSparePart::route('/{record}/edit')]; }
}
