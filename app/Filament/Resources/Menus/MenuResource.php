<?php
namespace App\Filament\Resources\Menus;
use App\Filament\Resources\Menus\Pages;
use App\Models\Menu;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bars-3';
    protected static ?string $navigationLabel = 'منوها'; protected static ?string $modelLabel = 'منو';
    protected static ?string $pluralModelLabel = 'منوها';
    protected static string|\UnitEnum|null $navigationGroup = 'صفحه‌ها و منوها';
    protected static ?string $slug = 'menus'; protected static ?int $navigationSort = 6;
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام منو')->required()->maxLength(120),
        Forms\Components\Select::make('location')->label('جایگاه')->options(['header'=>'هدر','footer'=>'فوتر'])->required()->unique(ignoreRecord:true),
        Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('نام'),
        Tables\Columns\TextColumn::make('location')->label('جایگاه')->formatStateUsing(fn($s)=>$s==='header'?'هدر':'فوتر'),
        Tables\Columns\TextColumn::make('items_count')->label('آیتم')->counts('items'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->actions([Actions\EditAction::make(),Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListMenus::route('/'),'create'=>Pages\CreateMenu::route('/create'),'edit'=>Pages\EditMenu::route('/{record}/edit')]; }
}
