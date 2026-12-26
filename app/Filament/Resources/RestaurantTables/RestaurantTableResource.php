<?php
namespace App\Filament\Resources\RestaurantTables;
use App\Filament\Resources\RestaurantTables\Pages;
use App\Models\RestaurantTable;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class RestaurantTableResource extends Resource
{
    protected static ?string $model = RestaurantTable::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-qr-code';
    protected static ?string $navigationLabel = 'میزهای رستوران (QR)';
    protected static ?string $modelLabel = 'میز';
    protected static ?string $pluralModelLabel = 'میزها';
    protected static ?string $slug = 'restaurant-tables';
    protected static ?int $navigationSort = 33;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\GrowthModules::enabled('restaurant'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام میز')->required()->maxLength(80),
        Forms\Components\TextInput::make('code')->label('کد میز')->maxLength(32)->nullable()
            ->helperText('خالی بگذارید تا خودکار ساخته شود. QR تصویری میز از دکمه «QR میز» در فهرست ساخته و چاپ می‌شود.'),
        Forms\Components\TextInput::make('seats')->label('تعداد صندلی')->numeric()->integer()->minValue(1)->nullable(),
        Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('میز')->searchable(),
        Tables\Columns\TextColumn::make('code')->label('کد')->copyable(),
        Tables\Columns\TextColumn::make('menu_url')->label('لینک QR میز')->getStateUsing(fn (RestaurantTable $r) => $r->menuUrl())->copyable()->limit(45),
        Tables\Columns\TextColumn::make('seats')->label('صندلی')->placeholder('—'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->defaultSort('id')
        ->actions([
            Actions\Action::make('qr')->label('QR میز')->icon('heroicon-o-qr-code')
                ->modalHeading(fn (RestaurantTable $r) => 'QR منوی '.$r->name)
                ->modalContent(fn (RestaurantTable $r) => new \Illuminate\Support\HtmlString(
                    '<div style="text-align:center">'.$r->qrSvg(300)
                    .'<p dir="ltr">'.$r->menuUrl().'</p>'
                    .'<p><a href="'.url('/restaurant/table/'.$r->code.'/qr.svg').'" target="_blank">دانلود فایل SVG برای چاپ</a></p></div>'))
                ->modalSubmitAction(false),
            Actions\EditAction::make(), Actions\DeleteAction::make(),
        ])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListRestaurantTables::route('/'), 'create' => Pages\CreateRestaurantTable::route('/create'), 'edit' => Pages\EditRestaurantTable::route('/{record}/edit')]; }
}
