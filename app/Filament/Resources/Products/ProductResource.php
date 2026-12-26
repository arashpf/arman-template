<?php
namespace App\Filament\Resources\Products;
use App\Filament\Resources\Products\Pages;
use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use App\Support\Persian;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema as DbSchema;
use Throwable;

class ProductResource extends Resource
{
    use \App\Filament\Concerns\CustomerPanelResource; // v19 PDF menu
    protected static array $customerNav = ['محصولات', 'لیست محصولات', 1];
    protected static ?string $model = Product::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationLabel = 'محصولات';
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';
    protected static ?string $modelLabel = 'محصول';
    protected static ?string $pluralModelLabel = 'محصولات';
    protected static ?string $slug = 'products';
    protected static ?int $navigationSort = 3;

    /** Prefer the model's own enums so panel and backend never drift apart. */
    public static function types(): array
    {
        return defined(Product::class.'::TYPES') ? Product::TYPES : [
            'physical' => 'فیزیکی', 'digital' => 'دیجیتال / دانلودی', 'service' => 'خدمت',
            'course' => 'دوره آموزشی', 'subscription' => 'اشتراک',
            'variable' => 'متغیر (دارای گزینه)', 'quote' => 'استعلامی',
        ];
    }

    /** Per-product purchase behaviour; "inherit" follows the site capabilities. */
    public static function purchaseModes(): array
    {
        return defined(Product::class.'::PURCHASE_MODES') ? Product::PURCHASE_MODES : [
            'inherit' => 'طبق تنظیمات سایت', 'direct' => 'خرید مستقیم',
            'quote' => 'فقط استعلام', 'both' => 'خرید + استعلام',
            'none' => 'بدون خرید و استعلام',
        ];
    }

    /** New v4 fields appear only once their migration has landed. */
    private static function hasColumn(string $column): bool
    {
        static $cache = [];
        if (!array_key_exists($column, $cache)) {
            try { $cache[$column] = DbSchema::hasColumn('products', $column); }
            catch (Throwable) { $cache[$column] = true; }
        }
        return $cache[$column];
    }

    public static function form(Schema $schema): Schema
    {
        $money = fn (string $name, string $label) => Forms\Components\TextInput::make($name)
            ->label($label)->numeric()->integer()->minValue(0)->nullable()->validationAttribute($label);

        $commerce = [];
        if (self::hasColumn('product_type')) {
            $commerce[] = Forms\Components\Select::make('product_type')->label('نوع محصول')
                ->options(self::types())->default('physical')->required();
        }
        if (self::hasColumn('purchase_mode')) {
            $commerce[] = Forms\Components\Select::make('purchase_mode')->label('حالت خرید این محصول')
                ->options(self::purchaseModes())->default('inherit')->required()
                ->helperText('می‌تواند با تنظیم سایت فرق داشته باشد؛ مثلاً روی سایت استعلامی، این محصول مستقیم فروخته شود.');
        }
        $commerce[] = $money('price', 'قیمت (تومان)');
        $commerce[] = $money('sale_price', 'قیمت فروش ویژه (تومان)');
        if (self::hasColumn('sale_starts_at')) {
            $commerce[] = Forms\Components\DateTimePicker::make('sale_starts_at')->label('شروع حراج')->nullable();
            $commerce[] = Forms\Components\DateTimePicker::make('sale_ends_at')->label('پایان حراج')->nullable()->after('sale_starts_at');
        }
        if (self::hasColumn('b2b_price')) {
            $commerce[] = $money('b2b_price', 'قیمت سازمانی / B2B (تومان)')
                ->helperText('برای مشتریان سازمانی؛ خالی یعنی همان قیمت عادی.');
        }
        $commerce[] = Forms\Components\TextInput::make('price_label')->label('برچسب قیمت جایگزین')
            ->maxLength(80)->nullable()->helperText('مثال: تماس بگیرید؛ وقتی قیمت عددی نمایش داده نمی‌شود.');
        $commerce[] = Forms\Components\TextInput::make('sku')->label('کد کالا (SKU)')->maxLength(60)->nullable();
        if (self::hasColumn('weight')) {
            $commerce[] = Forms\Components\TextInput::make('weight')->label('وزن (کیلوگرم)')
                ->numeric()->minValue(0)->step(0.001)->nullable()
                ->helperText('برای محاسبه هزینه ارسال بر اساس وزن.');
        }
        $commerce[] = Forms\Components\Toggle::make('manage_stock')->label('مدیریت موجودی انبار');
        $commerce[] = Forms\Components\TextInput::make('stock')->label('موجودی')->numeric()->integer()->minValue(0)->nullable();
        $commerce[] = Forms\Components\Toggle::make('quote_enabled')->label('استعلام این محصول فعال است')->default(true);
        if (self::hasColumn('tier_prices')) {
            $commerce[] = Forms\Components\Repeater::make('tier_prices')->label('قیمت پلکانی (بر اساس تعداد)')
                ->schema([
                    Forms\Components\TextInput::make('min_quantity')->label('از تعداد')->numeric()->integer()->minValue(1)->required(),
                    $money('price', 'قیمت واحد (تومان)')->required(),
                ])
                ->columns(2)->defaultItems(0)->columnSpanFull()
                ->helperText('مثلاً از ۱۰ عدد، قیمت واحد کمتر می‌شود؛ در صفحه محصول به مشتری نشان داده می‌شود.')
                ->addActionLabel('افزودن پله قیمتی');
        }

        $sections = [
            Section::make('مشخصات اصلی')->columnSpanFull()->schema([
                Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(190)->validationAttribute('عنوان'),
                Forms\Components\TextInput::make('slug')->label('نامک (slug)')->nullable()->maxLength(191)
                    ->rules(['nullable', 'regex:/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u'])
                    ->helperText('خالی بگذارید تا از عنوان ساخته شود. بعد از انتشار تغییرش ندهید.')->validationAttribute('نامک'),
                Forms\Components\Select::make('category_id')->label('دسته‌بندی')->searchable()->nullable()
                    ->options(fn () => Category::activeFor('product')->pluck('name', 'id')),
                // fix49: direct cover upload (becomes a Media record on
                // save via ProductCoverUpload); existing-media Select kept.
                Forms\Components\FileUpload::make('cover_upload')->label('تصویر کاور (آپلود مستقیم)')
                    ->disk('public')->directory('media/'.date('Y/m'))
                    ->acceptedFileTypes(\App\Support\ProductCoverUpload::IMAGE_MIME_TYPES)
                    ->maxSize(5120)->image()->imagePreviewHeight('160')
                    ->helperText('عکس محصول را همین‌جا آپلود کنید؛ خودکار وارد «رسانه‌ها» می‌شود و کاور همین محصول می‌شود. حداکثر ۵ مگابایت.'),
                Forms\Components\Placeholder::make('current_cover')->label('کاور فعلی')
                    ->content(fn ($record) => $record?->cover
                        ? new \Illuminate\Support\HtmlString('<img src="'.e($record->cover->url).'" alt="" style="height:120px;border-radius:12px;object-fit:cover">')
                        : '—')
                    ->visible(fn ($record) => $record?->cover_media_id !== null && $record?->cover !== null),
                Forms\Components\Select::make('cover_media_id')->label('یا انتخاب از رسانه‌های قبلی')->searchable()->nullable()
                    ->options(fn () => Media::where('mime_type', 'like', 'image/%')->where('mime_type', '!=', 'image/svg+xml')->pluck('filename', 'id'))
                    ->helperText('اگر عکس قبلاً در رسانه‌ها هست از اینجا انتخاب کنید. خالی یعنی بدون کاور. آپلود مستقیم بالا بر این انتخاب مقدم است.')
                    // fix49: a customer without media access cannot browse
                    // the library, but may still upload a cover directly.
                    ->visible(function () {
                        $user = auth()->user();
                        if (!($user?->isClientOnly() ?? false)) return true;
                        $site = \App\Support\CurrentSite::get()
                            ?? \App\Support\ClientPermissions::clientSiteOf($user);
                        return \App\Support\ClientPermissions::levelFor($site, 'media') !== 'none';
                    }),
                // fix53: per-product image size/fit; empty = site default
                // from Customizer. Same form in customer panel.
                // fix54: percent of the image column (30-100); empty = site default.
                // fix56: slider + number synced; percent of PAGE width.
                Forms\Components\ViewField::make('image_size_percent')
                    ->label('اندازه عکس این محصول (درصد از عرض صفحه)')
                    ->view('filament.forms.product-image-percent')
                    ->rules(['nullable', 'integer', 'min:10', 'max:100'])
                    ->helperText('۱۰۰٪ یعنی عکس به اندازه کل عرض صفحه، ۵۰٪ یعنی نصف عرض صفحه. خالی یعنی پیش‌فرض سایت.'),
                Forms\Components\Select::make('image_fit')->label('نمایش عکس این محصول')
                    ->options(Product::IMAGE_FITS)->nullable()
                    ->placeholder('پیش‌فرض سایت')
                    ->helperText('نمایش کامل یعنی کل عکس دیده شود؛ پوشش کامل یعنی قاب پر شود و ممکن است لبه‌های عکس بریده شود.'),
                // fix55: per-product image placement (RTL); empty = right.
                // fix57: no placeholder duplicating the first option;
                // explicit default so the chosen place always saves.
                Forms\Components\Select::make('image_position')->label('جای عکس این محصول')
                    ->options(Product::IMAGE_POSITIONS)
                    ->default('top-right')->required()->live()
                    ->helperText('عکس را هر جای صفحه همین محصول بگذار: «آزاد (کشیدن و رهاکردن)» یعنی خودت با موس/انگشت هر جای صفحه بگذاریش؛ بقیه حالت‌ها گوشه‌ها، بالا/وسط/پایین و تمام‌عرض‌اند. در موبایل زیر هم چیده می‌شود.'),
                // fix62: free-placement coordinates; the visual editor below
                // writes these via direct wire:model inputs + $wire.set on
                // drag end (fix57 lesson: no entangle).
                Forms\Components\Hidden::make('image_x_percent')
                    ->rules(['nullable', 'integer', 'min:0', 'max:100']),
                Forms\Components\Hidden::make('image_y_percent')
                    ->rules(['nullable', 'integer', 'min:0', 'max:100']),
                Forms\Components\ViewField::make('image_free_editor')
                    ->label('جای آزاد عکس — بکش و رها کن')
                    ->view('filament.forms.product-image-free-editor')
                    ->dehydrated(false)
                    ->columnSpanFull()
                    ->visible(fn (Get $get): bool => $get('image_position') === 'free'),
                Forms\Components\Textarea::make('excerpt')->label('خلاصه')->rows(2)->maxLength(500)->columnSpanFull(),
                Forms\Components\RichEditor::make('description')->label('توضیحات')->columnSpanFull(),
                Forms\Components\TextInput::make('sort_order')->label('ترتیب نمایش')->numeric()->integer()->minValue(0)->default(0)->required()->validationAttribute('ترتیب نمایش'),
                Forms\Components\Toggle::make('is_published')->label('منتشر شده')->default(false),
            ])->columns(2),
            Section::make('فروش و قیمت‌گذاری')->columnSpanFull()
                ->description('نوع محصول و حالت خرید این محصول می‌تواند با پیش‌فرض سایت فرق داشته باشد.')
                ->schema($commerce)->columns(2),
        ];

        if (method_exists(Product::class, 'variants')) {
            $sections[] = Section::make('گونه‌ها (واریانت‌ها)')->columnSpanFull()
                ->description('مثل رنگ و سایز؛ هر گونه قیمت و موجودی خودش را دارد و مشتری در صفحه محصول انتخابش می‌کند. قیمت خالی یعنی قیمت اصلی محصول.')
                ->schema([
                    Forms\Components\Repeater::make('variants')->label('گونه‌ها')->relationship('variants')
                        ->schema([
                            Forms\Components\TextInput::make('name')->label('عنوان گونه')->required()->maxLength(160)
                                ->placeholder('مثلاً: قرمز — سایز بزرگ'),
                            Forms\Components\TextInput::make('sku')->label('کد گونه (SKU)')->maxLength(60)->nullable(),
                            $money('price', 'قیمت گونه (تومان)'),
                            $money('sale_price', 'قیمت ویژه گونه (تومان)'),
                            Forms\Components\Toggle::make('manage_stock')->label('مدیریت موجودی گونه'),
                            Forms\Components\TextInput::make('stock')->label('موجودی گونه')->numeric()->integer()->minValue(0)->nullable(),
                            Forms\Components\KeyValue::make('attributes')->label('ویژگی‌ها')
                                ->keyLabel('ویژگی')->valueLabel('مقدار')
                                ->helperText('مثلاً رنگ: قرمز، سایز: بزرگ')->columnSpanFull(),
                            Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->default(0),
                            Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
                        ])
                        ->columns(2)->defaultItems(0)->reorderable()->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                        ->addActionLabel('افزودن گونه'),
                ]);
        }

        $digital = [];
        if (self::hasColumn('downloadable_media_id')) {
            $digital[] = Forms\Components\Select::make('downloadable_media_id')->label('فایل دانلودی پس از خرید')
                ->searchable()->nullable()->options(fn () => Media::pluck('filename', 'id'))
                ->helperText('فقط برای محصول دانلودی؛ لینک دانلود پس از پرداخت در حساب مشتری و صفحه سفارش داده می‌شود.');
        }
        if (self::hasColumn('downloadable_file_path')) {
            $digital[] = Forms\Components\TextInput::make('downloadable_file_path')
                ->label('مسیر فایل دانلودی در فضای خصوصی سرور')->maxLength(255)->nullable()
                ->helperText('مسیر نسبی داخل storage/app/private؛ به‌جای انتخاب از رسانه. فایل عمومی و لینک مستقیم نسازید.');
        }
        if (self::hasColumn('duration_days')) {
            $digital[] = Forms\Components\TextInput::make('duration_days')->label('مدت دوره / اشتراک (روز)')
                ->numeric()->integer()->minValue(1)->nullable()
                ->helperText('برای دوره آموزشی و اشتراک؛ مثلاً ۹۰ یعنی سه ماه دسترسی.');
        }
        if ($digital) {
            $sections[] = Section::make('محصول دیجیتال، دوره و اشتراک')->columnSpanFull()->schema($digital)->columns(2);
        }

        $extra = [
            Forms\Components\Repeater::make('specs')->label('مشخصات فنی')->columnSpanFull()->schema([
                Forms\Components\TextInput::make('label')->label('مشخصه')->required()->maxLength(120),
                Forms\Components\TextInput::make('value')->label('مقدار')->required()->maxLength(255),
            ])->columns(2)->defaultItems(0),
            Forms\Components\Select::make('catalog_media_id')->label('فایل کاتالوگ')->searchable()->nullable()
                ->options(fn () => Media::pluck('filename', 'id')),
        ];
        if (self::hasColumn('related_product_ids')) {
            $extra[] = Forms\Components\Select::make('related_product_ids')->label('محصولات مرتبط / مکمل')
                ->multiple()->searchable()
                ->options(fn () => Product::query()->orderBy('title')->pluck('title', 'id'))
                ->helperText('در انتهای صفحه محصول نمایش داده می‌شوند؛ خالی یعنی پیشنهاد خودکار از همان دسته‌بندی.')
                ->columnSpanFull();
        }
        $extra[] = Forms\Components\TextInput::make('meta_title')->label('عنوان سئو')->nullable()->maxLength(190);
        $extra[] = Forms\Components\Textarea::make('meta_description')->label('توضیحات متا')->rows(2)->maxLength(320);
        // fix82: ALL page-customization code slots consolidated into ONE
        // section with clear tabs — no scattered sections. Same fields
        // and storage as fix68/75/76/77/79/80, UI only.
        $sections[] = Section::make('مشخصات، مرتبط‌ها و سئو')->columnSpanFull()->schema($extra)->columns(2);
        $sections[] = Section::make('شخصی‌سازی صفحه محصول')->columnSpanFull()
            ->description('همه کدهای شخصی‌سازی این صفحه همین یک جاست: کد کل صفحه، مسیر صفحه، عنوان، توضیحات، بخش‌های پیش‌فرض و نظرات. خالی یعنی پیش‌فرض سایت.')
            ->schema([
                Tabs::make('شخصی‌سازی صفحه محصول')->columnSpanFull()->tabs([
                    Tab::make('کد کل صفحه')->schema([
                        Forms\Components\Select::make('custom_code_mode')->label('حالت کد کل صفحه محصول')
                            ->options(['inject'=>'تزریقی (به انتهای صفحه پیش‌فرض اضافه شود)','keep_top'=>'حفظ بالای صفحه و کد بقیه صفحه','replace'=>'جایگزین کل صفحه محصول (طراحی کامل با یک کد)'])
                            ->default('inject')->required(),
                        Forms\Components\Textarea::make('custom_code')->label('کد کل صفحه این محصول (HTML/CSS)')->rows(18)->maxLength(100000)->columnSpanFull()
                            ->placeholder('<section>{{breadcrumb}}{{image}}<h1>{{title}}</h1><p>{{excerpt}}</p>{{cta}}{{description}}{{specs}}{{rfq_form}}{{related}}{{comments}}</section>')
                            ->helperText('در حالت «حفظ بالای صفحه و کد بقیه صفحه» مسیر صفحه، عکس و بخش عنوان دقیقاً همان‌طور که در بخش‌های خودشان تنظیم و کد زده‌ای می‌مانند و اصلاً داخل این کد نیاورشان؛ این کد فقط بقیه صفحه زیر آن‌ها را می‌سازد (توضیحات، محصولات مشابه، نظرات و...). در حالت «جایگزین کل صفحه» همین کد کل بدنه صفحه می‌شود؛ هدر و فوتر می‌مانند. جایگزین‌ها: {{breadcrumb}} مسیر صفحه، {{image}} عکس محصول، {{title}} عنوان، {{category}} دسته‌بندی، {{sku}} کد کالا، {{excerpt}} خلاصه، {{description}} توضیحات، {{specs}} جدول مشخصات فنی، {{cta}} دکمه استعلام/خرید، {{price_note}} یادداشت قیمت، {{rfq_form}} فرم استعلام، {{related}} محصولات مرتبط، {{comments}} نظرات و فرم با هم، {{comments_list}} فقط لیست نظرات، {{comment_form}} فقط فرم ثبت نظر، {{title_section}} بخش عنوان دقیقاً مثل صفحه پیش‌فرض (با کد سفارشی عنوان). {{breadcrumb}} و {{image}} هم دقیقاً با همان تنظیمات مسیر/فونت و جای/اندازه عکس صفحه پیش‌فرض رندر می‌شوند و کد کل صفحه آن‌ها را تغییر نمی‌دهد. هر بخشی را نخواهی، جایگزینش را نگذار تا حذف شود. خالی یعنی پیش‌فرض سایت/صفحه پیش‌فرض. PHP و اسکریپت اجرا نمی‌شود.'),
                    ]),
                    Tab::make('مسیر صفحه')->schema(\App\Filament\Support\BreadcrumbFields::make('محصول'))->columns(3),
                    Tab::make('بخش عنوان')->schema(\App\Filament\Support\TitleSectionFields::make('محصول')),
                    Tab::make('بخش توضیحات')->schema(\App\Filament\Support\DescriptionSectionFields::make('محصول')),
                    Tab::make('بخش‌های پیش‌فرض')->schema(\App\Filament\Support\ProductSectionsFields::make())->columns(2),
                    Tab::make('بخش نظرات')->schema(\App\Filament\Support\CommentsSectionFields::make('محصول')),
                ]),
            ]);

        return $schema->components($sections);
    }

    public static function table(Table $table): Table
    {
        $columns = [
            Tables\Columns\ImageColumn::make('cover.path')->label('کاور')->disk('public')->height(50)
                ->getStateUsing(fn (Product $r) => $r->cover?->url),
            Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable(),
            Tables\Columns\TextColumn::make('category.name')->label('دسته‌بندی')->placeholder('—'),
        ];
        if (self::hasColumn('product_type')) {
            $columns[] = Tables\Columns\TextColumn::make('product_type')->label('نوع')->badge()
                ->formatStateUsing(fn ($s) => self::types()[$s] ?? $s ?? 'فیزیکی');
        }
        if (self::hasColumn('purchase_mode')) {
            $columns[] = Tables\Columns\TextColumn::make('purchase_mode')->label('حالت خرید')
                ->formatStateUsing(fn ($s) => self::purchaseModes()[$s] ?? $s ?? 'پیش‌فرض سایت');
        }
        $columns[] = Tables\Columns\TextColumn::make('price')->label('قیمت')->formatStateUsing(fn ($s) => Persian::price($s));
        $columns[] = Tables\Columns\TextColumn::make('stock')->label('موجودی')->placeholder('—');
        $columns[] = Tables\Columns\IconColumn::make('is_published')->boolean()->label('منتشر شده');
        $columns[] = Tables\Columns\TextColumn::make('sort_order')->label('ترتیب');

        $filters = [
            Tables\Filters\SelectFilter::make('category_id')->label('دسته‌بندی')
                ->options(fn () => Category::activeFor('product')->pluck('name', 'id')),
            Tables\Filters\TernaryFilter::make('is_published')->label('منتشر شده'),
        ];
        if (self::hasColumn('product_type')) {
            $filters[] = Tables\Filters\SelectFilter::make('product_type')->label('نوع محصول')->options(self::types());
        }
        if (self::hasColumn('purchase_mode')) {
            $filters[] = Tables\Filters\SelectFilter::make('purchase_mode')->label('حالت خرید')->options(self::purchaseModes());
        }

        return $table->columns($columns)->filters($filters)->defaultSort('sort_order')
            ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
            ->bulkActions([
                Actions\BulkAction::make('publish')->label('انتشار')->icon('heroicon-o-eye')
                    ->action(fn ($records) => $records->each->update(['is_published' => true]))
                    ->deselectRecordsAfterCompletion(),
                Actions\BulkAction::make('unpublish')->label('لغو انتشار')->icon('heroicon-o-eye-slash')
                    ->action(fn ($records) => $records->each->update(['is_published' => false]))
                    ->deselectRecordsAfterCompletion(),
                Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListProducts::route('/'), 'create' => Pages\CreateProduct::route('/create'), 'edit' => Pages\EditProduct::route('/{record}/edit')];
    }
    public static function getGloballySearchableAttributes(): array { return ['title','slug','sku']; }
}
