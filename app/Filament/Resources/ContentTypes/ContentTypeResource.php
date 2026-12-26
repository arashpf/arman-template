<?php
namespace App\Filament\Resources\ContentTypes;
use App\Filament\Resources\ContentTypes\Pages;
use App\Models\ContentType;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class ContentTypeResource extends Resource
{
    protected static ?string $model = ContentType::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationLabel = 'انواع محتوای سفارشی';
    protected static ?string $modelLabel = 'نوع محتوا';
    protected static ?string $pluralModelLabel = 'انواع محتوا';
    protected static ?string $slug = 'content-types';
    protected static ?int $navigationSort = 25;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function canAccess(): bool { return \App\Support\Modules::enabled('custom_content'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام نوع محتوا')->required()->maxLength(120)
            ->helperText('مثال: پروژه عمرانی، پزشک، دوره، شعبه'),
        Forms\Components\TextInput::make('slug')->label('نامک')->nullable()->maxLength(191)
            ->rules(['nullable','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'])
            ->helperText('نشانی عمومی: /content/نامک'),
        Forms\Components\Textarea::make('description')->label('توضیح')->rows(2)->maxLength(500)->columnSpanFull(),
        Forms\Components\Repeater::make('fields')->label('فیلدهای سفارشی')->columnSpanFull()->schema([
            Forms\Components\TextInput::make('key')->label('کلید انگلیسی')->required()->maxLength(60)
                ->rules(['required','regex:/^[a-z][a-z0-9_]*$/']),
            Forms\Components\TextInput::make('label')->label('برچسب فارسی')->required()->maxLength(120),
            Forms\Components\Select::make('type')->label('نوع فیلد')->options(ContentType::FIELD_TYPES)->default('text')->required(),
            Forms\Components\TextInput::make('options')->label('گزینه‌ها برای انتخابی (با کاما)')->maxLength(500)
                ->helperText('مثال: تهران، مشهد، اصفهان'),
            Forms\Components\Toggle::make('required')->label('اجباری'),
            Forms\Components\Toggle::make('show_in_list')->label('نمایش در فهرست'),
            Forms\Components\Toggle::make('filterable')->label('قابل فیلتر در سایت'),
            Forms\Components\Toggle::make('searchable')->label('قابل جستجو')->default(true),
        ])->columns(3)->defaultItems(0)->reorderable()->cloneable()->collapsible()
            ->helperText('ترتیب فیلدها با کشیدن عوض می‌شود؛ فیلدهای «انتخابی» خودکار در فهرست عمومی قابل فیلترند.'),
        Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable()->sortable(),
        Tables\Columns\TextColumn::make('slug')->label('نامک'),
        Tables\Columns\TextColumn::make('entries_count')->label('تعداد رکورد')->counts('entries'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListContentTypes::route('/'),'create'=>Pages\CreateContentType::route('/create'),'edit'=>Pages\EditContentType::route('/{record}/edit')]; }
}
