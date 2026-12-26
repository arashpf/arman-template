<?php
namespace App\Filament\Resources\RestaurantMenuItems;
use App\Filament\Resources\RestaurantMenuItems\Pages;
use App\Models\RestaurantMenuItem;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class RestaurantMenuItemResource extends Resource
{
    protected static ?string $model = RestaurantMenuItem::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';
    protected static ?string $navigationLabel = 'منوی رستوران';
    protected static ?string $modelLabel = 'قلم منو';
    protected static ?string $pluralModelLabel = 'قلم‌های منو';
    protected static ?string $slug = 'restaurant-menu-items';
    protected static ?int $navigationSort = 32;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\GrowthModules::enabled('restaurant'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('title')->label('نام غذا / نوشیدنی')->required()->maxLength(190),
        Forms\Components\TextInput::make('category')->label('دسته منو')->required()->maxLength(80)->default('اصلی'),
        Forms\Components\TextInput::make('price')->label('قیمت (تومان)')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\Textarea::make('description')->label('توضیحات')->rows(2)->columnSpanFull(),
        Forms\Components\Toggle::make('is_available')->label('موجود')->default(true),
        Forms\Components\Toggle::make('is_featured')->label('پیشنهاد سرآشپز'),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('title')->label('قلم')->searchable(),
        Tables\Columns\TextColumn::make('category')->label('دسته')->badge(),
        Tables\Columns\TextColumn::make('price')->label('قیمت (تومان)')->numeric()->sortable(),
        Tables\Columns\ToggleColumn::make('is_available')->label('موجود'),
        Tables\Columns\TextColumn::make('sort_order')->label('ترتیب'),
    ])->defaultSort('sort_order')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListRestaurantMenuItems::route('/'), 'create' => Pages\CreateRestaurantMenuItem::route('/create'), 'edit' => Pages\EditRestaurantMenuItem::route('/{record}/edit')]; }
}
