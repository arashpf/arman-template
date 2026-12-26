<?php
namespace App\Filament\Resources\DynamicPriceRules;
use App\Filament\Resources\DynamicPriceRules\Pages;
use App\Models\DynamicPriceRule;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: dynamic_pricing). */
class DynamicPriceRuleResource extends Resource
{
    protected static ?string $model = DynamicPriceRule::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationLabel = 'قوانین قیمت پویا';
    protected static ?string $modelLabel = 'قانون قیمت';
    protected static ?string $pluralModelLabel = 'قانون‌های قیمت';
    protected static ?string $slug = 'dynamic-price-rules';
    protected static ?int $navigationSort = 66;
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('dynamic_pricing'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام قانون')->required()->maxLength(190),
        Forms\Components\Select::make('product_id')->label('محصول')->relationship('product','title')->searchable()->nullable(),
        Forms\Components\Select::make('category_id')->label('دسته')->relationship('category','name')->searchable()->nullable(),
        Forms\Components\Select::make('audience')->label('مخاطب')->options(DynamicPriceRule::AUDIENCES)->required(),
        Forms\Components\TextInput::make('min_quantity')->label('حداقل تعداد')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\TextInput::make('discount_percent')->label('تخفیف (٪)')->numeric()->minValue(0)->maxValue(100)->default(0)->required(),
        Forms\Components\TextInput::make('fixed_price')->label('قیمت ثابت (تومان)')->numeric()->integer()->minValue(0)->nullable(),
        Forms\Components\TextInput::make('priority')->label('اولویت')->numeric()->integer()->nullable(),
        Forms\Components\DateTimePicker::make('starts_at')->label('شروع')->nullable(),
        Forms\Components\DateTimePicker::make('ends_at')->label('پایان')->nullable(),
        Forms\Components\Toggle::make('is_active')->label('فعال'),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('قانون')->searchable(),
        Tables\Columns\TextColumn::make('audience')->label('مخاطب')->placeholder('—'),
        Tables\Columns\TextColumn::make('discount_percent')->label('تخفیف ٪')->placeholder('—'),
        Tables\Columns\TextColumn::make('priority')->label('اولویت')->placeholder('—'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListDynamicPriceRules::route('/'), 'create' => Pages\CreateDynamicPriceRule::route('/create'), 'edit' => Pages\EditDynamicPriceRule::route('/{record}/edit')]; }
}
