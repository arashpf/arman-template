<?php
namespace App\Filament\Resources\MenuItems;
use App\Filament\Resources\MenuItems\Pages;
use App\Models\Menu; use App\Models\MenuItem;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class MenuItemResource extends Resource
{
    protected static ?string $model = MenuItem::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';
    protected static ?string $navigationLabel = 'آیتم‌های منو'; protected static ?string $modelLabel = 'آیتم منو';
    protected static ?string $pluralModelLabel = 'آیتم‌های منو';
    protected static string|\UnitEnum|null $navigationGroup = 'صفحه‌ها و منوها';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    protected static ?string $slug = 'menu-items'; protected static ?int $navigationSort = 7;
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('menu_id')->label('منو')->required()->options(fn()=>Menu::pluck('name','id')),
        Forms\Components\Select::make('parent_id')->label('آیتم والد (برای زیرمنو)')->nullable()->searchable()
            ->options(fn ($record) => MenuItem::whereNull('parent_id')->when($record, fn($q)=>$q->whereKeyNot($record->getKey()))->pluck('title','id')),
        Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(120),
        Forms\Components\TextInput::make('url')->label('لینک')->required()->maxLength(500)
            ->rules(['required','regex:~^(https?://|/|#).*$~i'])->helperText('مثال: /articles یا /page/about یا https://example.com')
            ->validationAttribute('لینک'),
        Forms\Components\Select::make('target')->label('باز شدن لینک')->options(['_self'=>'همین صفحه','_blank'=>'صفحه جدید'])->default('_self')->required(),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('menu.name')->label('منو'),
        Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable(),
        Tables\Columns\TextColumn::make('parent.title')->label('والد')->placeholder('—'),
        Tables\Columns\TextColumn::make('url')->label('لینک'),
        Tables\Columns\TextColumn::make('sort_order')->label('ترتیب'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->defaultSort('sort_order')->actions([Actions\EditAction::make(),Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListMenuItems::route('/'),'create'=>Pages\CreateMenuItem::route('/create'),'edit'=>Pages\EditMenuItem::route('/{record}/edit')]; }
}
