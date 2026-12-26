<?php
namespace App\Filament\Resources\Categories;
use App\Filament\Resources\Categories\Pages;
use App\Models\Category;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class CategoryResource extends Resource
{
    use \App\Filament\Concerns\CustomerPanelResource; // v19 PDF menu
    protected static array $customerNav = ['محصولات', 'دسته‌های کالا', 3];
    protected static ?string $model = Category::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationLabel = 'دسته‌بندی‌ها'; protected static ?string $modelLabel = 'دسته‌بندی';
    protected static ?string $pluralModelLabel = 'دسته‌بندی‌ها';
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';
    protected static ?string $slug = 'categories'; protected static ?int $navigationSort = 4;
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام')->required()->maxLength(120)->validationAttribute('نام'),
        Forms\Components\TextInput::make('slug')->label('نامک')->nullable()->maxLength(191)->unique(ignoreRecord:true)
            ->rules(['nullable','regex:/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u'])->validationAttribute('نامک'),
        Forms\Components\Select::make('type')->label('کاربرد')->options(['article'=>'مقالات','product'=>'محصولات','both'=>'هر دو'])->default('both')->required(),
        Forms\Components\Textarea::make('description')->label('توضیحات')->rows(2)->maxLength(500)->columnSpanFull(),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
        Tables\Columns\TextColumn::make('type')->label('کاربرد')->formatStateUsing(fn ($s)=>['article'=>'مقالات','product'=>'محصولات','both'=>'هر دو'][$s]??$s),
        Tables\Columns\TextColumn::make('articles_count')->label('مقاله')->counts('articles'),
        Tables\Columns\TextColumn::make('products_count')->label('محصول')->counts('products'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->actions([Actions\EditAction::make(),Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListCategories::route('/'),'create'=>Pages\CreateCategory::route('/create'),'edit'=>Pages\EditCategory::route('/{record}/edit')]; }
}
