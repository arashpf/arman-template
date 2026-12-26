<?php
namespace App\Filament\Resources\PortfolioItems;
use App\Filament\Resources\PortfolioItems\Pages;
use App\Models\Media;
use App\Models\ShowcaseItem;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class PortfolioItemResource extends Resource
{
    protected static ?string $model = ShowcaseItem::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';
    protected static ?string $navigationLabel = 'نمونه‌کارها';
    protected static ?string $modelLabel = 'نمونه‌کار';
    protected static ?string $pluralModelLabel = 'نمونه‌کارها';
    protected static ?string $slug = 'portfolioitems';
    protected static ?int $navigationSort = 20;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function canAccess(): bool { return \App\Support\Modules::enabled('portfolio'); }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->where('type', 'portfolio'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Hidden::make('type')->default('portfolio'),
        Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(190),
        Forms\Components\TextInput::make('slug')->label('نامک')->nullable()->maxLength(191)
            ->rules(['nullable','regex:/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u']),
        Forms\Components\Select::make('cover_media_id')->label('تصویر')->searchable()->nullable()
            ->options(fn () => Media::where('mime_type','like','image/%')->where('mime_type','!=','image/svg+xml')->pluck('filename','id')),
        Forms\Components\Textarea::make('excerpt')->label('خلاصه / سمت / پاسخ کوتاه')->rows(2)->maxLength(500)->columnSpanFull(),
        Forms\Components\RichEditor::make('body')->label('توضیحات کامل')->columnSpanFull(),
        Forms\Components\KeyValue::make('meta')->label('مشخصات تکمیلی')->keyLabel('عنوان')->valueLabel('مقدار')->columnSpanFull(),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\Toggle::make('is_published')->label('منتشر شده')->default(true),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable(),
        Tables\Columns\IconColumn::make('is_published')->boolean()->label('منتشر شده'),
        Tables\Columns\TextColumn::make('sort_order')->label('ترتیب'),
    ])->defaultSort('sort_order')->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListPortfolioItems::route('/'),'create'=>Pages\CreatePortfolioItem::route('/create'),'edit'=>Pages\EditPortfolioItem::route('/{record}/edit')]; }
}
