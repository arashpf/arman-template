<?php
namespace App\Filament\Resources\ArticleResource;
use App\Filament\Resources\ArticleResource\Pages;
use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
class ArticleResource extends Resource
{
    use \App\Filament\Concerns\CustomerPanelResource; // v19 PDF menu
    protected static array $customerNav = ['محتوا', 'وبلاگ', 3];
    protected static ?string $model = Article::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'مقالات';
    protected static string|\UnitEnum|null $navigationGroup = 'محتوا و سئو';
    protected static ?string $modelLabel = 'مقاله';
    protected static ?string $pluralModelLabel = 'مقاله‌ها';
    protected static ?string $slug = 'articles';
    protected static ?int $navigationSort = 2;
    public static function canAccess(): bool { return static::inCustomerPanel() ? \App\Support\ClientPermissions::currentClientCan('articles', 'view') : \App\Support\Modules::enabled('blog'); } // v19
    public static function form(Schema $schema): Schema
    {
        return $schema->components([Section::make()->columnSpanFull()->schema([
            Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(190)->validationAttribute('عنوان'),
            Forms\Components\TextInput::make('slug')->label('نامک (slug)')->nullable()->maxLength(191)
                ->rules(['nullable','regex:/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u'])
                ->helperText('خالی بگذارید تا از عنوان ساخته شود. بعد از انتشار تغییرش ندهید تا لینک‌ها نشکنند.')
                ->validationAttribute('نامک'),
            Forms\Components\Select::make('category_id')->label('دسته‌بندی')->searchable()->nullable()
                ->options(fn () => Category::activeFor('article')->pluck('name','id')),
            Forms\Components\Select::make('cover_media_id')->label('تصویر کاور')->searchable()->nullable()
                ->options(fn () => Media::where('mime_type','like','image/%')->where('mime_type','!=','image/svg+xml')->pluck('filename','id')),
            Forms\Components\Textarea::make('excerpt')->label('خلاصه')->rows(2)->maxLength(500)->columnSpanFull(),
            Forms\Components\RichEditor::make('body')->label('متن مقاله')->required()->columnSpanFull(),
            Forms\Components\TextInput::make('meta_title')->label('عنوان سئو')->nullable()->maxLength(190),
            Forms\Components\Textarea::make('meta_description')->label('توضیحات متا')->rows(2)->maxLength(320),
            // fix82: all page customization in ONE section with tabs.
            Section::make('شخصی‌سازی صفحه مقاله')->columnSpanFull()
                ->description('همه کدهای شخصی‌سازی این صفحه همین یک جاست؛ خالی یعنی پیش‌فرض سایت.')
                ->schema([Tabs::make('شخصی‌سازی صفحه مقاله')->columnSpanFull()->tabs([
                    Tab::make('کد کل صفحه')->schema([
                        Forms\Components\Select::make('custom_code_mode')->label('حالت کد سفارشی مقاله')
                            ->options(['inject'=>'تزریقی','replace'=>'جایگزین کامل صفحه مقاله'])->default('inject')->required()->visible(fn () => !(auth()->user()?->isClientOnly() ?? false)),
                        Forms\Components\Textarea::make('custom_code')->label('کد سفارشی این مقاله (HTML/CSS/JS)')->rows(14)->maxLength(100000)->columnSpanFull()->visible(fn () => !(auth()->user()?->isClientOnly() ?? false))
                            ->helperText('تزریقی: به انتهای صفحه اضافه می‌شود. جایگزین: کل صفحه مقاله همین کد می‌شود. خالی یعنی پیش‌فرض. PHP اجرا نمی‌شود.'),
                    ]),
                    Tab::make('مسیر صفحه')->schema(\App\Filament\Support\BreadcrumbFields::make('مقاله'))->columns(3),
                    Tab::make('بخش عنوان')->schema(\App\Filament\Support\TitleSectionFields::make('مقاله')),
                    Tab::make('بخش توضیحات')->schema(\App\Filament\Support\DescriptionSectionFields::make('مقاله')),
                    Tab::make('بخش نظرات')->schema(\App\Filament\Support\CommentsSectionFields::make('مقاله')),
                ])]),
            Forms\Components\Toggle::make('is_published')->label('منتشر شده')->default(false),
            Forms\Components\DateTimePicker::make('published_at')->label('تاریخ انتشار')->seconds(false)->nullable(),
        ])->columns(2)]);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\ImageColumn::make('cover.path')->label('کاور')->disk('public')->height(50)->getStateUsing(fn (Article $r) => $r->cover?->url),
            Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable(),
            Tables\Columns\TextColumn::make('category.name')->label('دسته‌بندی')->placeholder('—'),
            Tables\Columns\IconColumn::make('is_published')->boolean()->label('منتشر شده'),
            Tables\Columns\TextColumn::make('published_at')->dateTime('Y-m-d H:i')->label('تاریخ انتشار')->placeholder('—'),
        ])->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]);
    }
    public static function getPages(): array { return ['index'=>Pages\ListArticles::route('/'),'create'=>Pages\CreateArticle::route('/create'),'edit'=>Pages\EditArticle::route('/{record}/edit')]; }
    public static function getGloballySearchableAttributes(): array { return ['title','slug']; }
}
