<?php
namespace App\Filament\Resources\Pages;
use App\Filament\Resources\Pages\Pages;
use App\Models\Media;
use App\Filament\Support\BlockSchemas;
use App\Models\Page;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Components\Section; use Filament\Schemas\Components\Tabs; use Filament\Schemas\Components\Tabs\Tab; use Filament\Schemas\Schema;
use Filament\Tables; use Filament\Tables\Table;
class PageResource extends Resource
{
    use \App\Filament\Concerns\CustomerPanelResource; // v19 PDF menu
    protected static array $customerNav = ['محتوا', 'لیست صفحه‌ها', 1];
    protected static ?string $model = Page::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document';
    protected static ?string $navigationLabel = 'برگه‌ها'; protected static ?string $modelLabel = 'برگه';
    protected static ?string $pluralModelLabel = 'برگه‌ها';
    protected static string|\UnitEnum|null $navigationGroup = 'صفحه‌ها و منوها';
    protected static ?string $slug = 'pages'; protected static ?int $navigationSort = 1;
    public static function form(Schema $schema): Schema { return $schema->components([Section::make()->columnSpanFull()->schema([
        Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(190)->validationAttribute('عنوان'),
        Forms\Components\TextInput::make('slug')->label('نامک (slug)')->nullable()->maxLength(191)->rules(['nullable','regex:/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u'])
            ->helperText('خالی بگذارید تا از عنوان ساخته شود؛ نشانی برگه: /page/نامک')->validationAttribute('نامک'),
        Forms\Components\Select::make('cover_media_id')->label('تصویر کاور')->searchable()->nullable()
            ->options(fn () => Media::where('mime_type','like','image/%')->where('mime_type','!=','image/svg+xml')->pluck('filename','id')),
        Forms\Components\Select::make('template')->label('قالب نمایش')->options(['default'=>'پیش‌فرض','full-width'=>'تمام‌عرض','landing'=>'لندینگ'])->default('default')->required(),
        Forms\Components\Textarea::make('excerpt')->label('خلاصه')->rows(2)->maxLength(500)->columnSpanFull(),
        Forms\Components\RichEditor::make('body')->label('محتوای برگه')->columnSpanFull(),
        Forms\Components\TextInput::make('meta_title')->label('عنوان سئو')->nullable()->maxLength(190),
        Forms\Components\Textarea::make('meta_description')->label('توضیحات متا')->rows(2)->maxLength(320),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),

        Forms\Components\Builder::make('blocks')->label('بلوک‌های صفحه‌ساز')->columnSpanFull()
            ->helperText('بلوک‌ها با کشیدن (drag) مرتب می‌شوند، قابل کپی/حذف‌اند و هر بلوک از تنظیمات انتهای خودش مخفی یا شخصی‌سازی می‌شود.')
            ->reorderable()->cloneable()->collapsible()
            ->blocks(BlockSchemas::blocks()),
        // fix82: all page customization in ONE section with tabs.
        Section::make('شخصی‌سازی صفحه برگه')->columnSpanFull()
            ->description('همه کدهای شخصی‌سازی این صفحه همین یک جاست؛ خالی یعنی پیش‌فرض سایت.')
            ->schema([Tabs::make('شخصی‌سازی صفحه برگه')->columnSpanFull()->tabs([
                Tab::make('کد کل صفحه')->schema([
                    Forms\Components\Select::make('custom_code_mode')->label('حالت کد سفارشی صفحه')->options(['inject'=>'تزریقی (به محتوای صفحه اضافه شود)','replace'=>'جایگزین کامل محتوای صفحه'])->default('inject')->required()->visible(fn () => !(auth()->user()?->isClientOnly() ?? false)),
                    Forms\Components\Textarea::make('custom_code')->label('کد سفارشی این صفحه (HTML/CSS/JS)')->rows(14)->maxLength(100000)->columnSpanFull()->visible(fn () => !(auth()->user()?->isClientOnly() ?? false))
                        ->helperText('تزریقی: به انتهای صفحه اضافه می‌شود. جایگزین: کل محتوای صفحه همین کد می‌شود (هدر/فوتر می‌مانند). خالی یعنی پیش‌فرض. لینک عکس را از «رسانه» کپی کنید. PHP اجرا نمی‌شود.'),
                ]),
                Tab::make('مسیر صفحه')->schema(\App\Filament\Support\BreadcrumbFields::make('برگه'))->columns(3),
                Tab::make('بخش عنوان')->schema(\App\Filament\Support\TitleSectionFields::make('برگه')),
                Tab::make('بخش توضیحات')->schema(\App\Filament\Support\DescriptionSectionFields::make('برگه')),
            ])]),
        Forms\Components\Toggle::make('is_home')->label('این برگه صفحه اصلی باشد')
            ->helperText('اگر فعال شود، بلوک‌های این برگه در صفحه اصلی سایت نمایش داده می‌شوند.'),
        Forms\Components\Toggle::make('is_published')->label('منتشر شده')->default(false),
    ])->columns(2)]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable(),
        Tables\Columns\TextColumn::make('slug')->label('نامک'),
        Tables\Columns\IconColumn::make('is_published')->boolean()->label('منتشر شده'),
        Tables\Columns\TextColumn::make('sort_order')->label('ترتیب'),
    ])->defaultSort('sort_order')
        ->headerActions([
            Actions\Action::make('fromTemplate')->label('برگه از قالب آماده')->icon('heroicon-o-document-duplicate')
                ->form([Forms\Components\Select::make('template_key')->label('قالب برگه')->required()
                    ->options(fn () => collect(config('page_templates', []))->map(fn ($t) => $t['name'])->all())])
                ->action(function (array $data) {
                    $template = config('page_templates.'.$data['template_key']);
                    abort_unless($template, 404);
                    $page = Page::create([
                        'title'=>$template['name'],'template'=>$template['template'] ?? 'default',
                        'blocks'=>$template['blocks'] ?? [],'is_home'=>(bool) ($template['is_home'] ?? false),
                        'is_published'=>false,
                    ]);
                    return redirect(PageResource::getUrl('edit', ['record'=>$page]));
                }),
        ])
        ->actions([
            Actions\EditAction::make(),
            Actions\ReplicateAction::make()->label('کپی برگه')
                ->beforeReplicaSaved(function (Page $replica): void {
                    $replica->title .= ' (کپی)';
                    $replica->slug = null;
                    $replica->is_home = false;
                    $replica->is_published = false;
                }),
            Actions\DeleteAction::make(),
        ]); }
    public static function getPages(): array { return ['index'=>Pages\ListPages::route('/'),'create'=>Pages\CreatePage::route('/create'),'edit'=>Pages\EditPage::route('/{record}/edit')]; }
    public static function getGloballySearchableAttributes(): array { return ['title','slug']; }
}
