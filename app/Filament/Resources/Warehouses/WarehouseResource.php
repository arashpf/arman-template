<?php
namespace App\Filament\Resources\Warehouses;
use App\Filament\Resources\Warehouses\Pages;
use App\Models\Warehouse;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: industrial_ops). */
class WarehouseResource extends Resource
{
    protected static ?string $model = Warehouse::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';
    protected static ?string $navigationLabel = 'انبارها';
    protected static ?string $modelLabel = 'انبار';
    protected static ?string $pluralModelLabel = 'انبارها';
    protected static ?string $slug = 'warehouses';
    protected static ?int $navigationSort = 79;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('industrial_ops'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام انبار')->required()->maxLength(190),
        Forms\Components\TextInput::make('code')->label('کد')->maxLength(190),
        Forms\Components\TextInput::make('city')->label('شهر')->maxLength(190),
        Forms\Components\TextInput::make('address')->label('نشانی')->maxLength(190),
        Forms\Components\Toggle::make('is_active')->label('فعال'),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('انبار')->searchable(),
        Tables\Columns\TextColumn::make('code')->label('کد')->placeholder('—'),
        Tables\Columns\TextColumn::make('city')->label('شهر')->placeholder('—'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListWarehouses::route('/'), 'create' => Pages\CreateWarehouse::route('/create'), 'edit' => Pages\EditWarehouse::route('/{record}/edit')]; }
}
