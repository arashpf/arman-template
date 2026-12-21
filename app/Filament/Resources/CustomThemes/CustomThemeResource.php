<?php
namespace App\Filament\Resources\CustomThemes;

use App\Filament\Resources\CustomThemes\Pages;
use App\Models\CustomTheme;
use App\Support\Theme;
use App\Support\ThemeStudio;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Throwable;

/**
 * Theme Studio (v9): build your own client template on top of a ready
 * theme — colours, header/footer/hero, radius/spacing/font, safe CSS —
 * then preview, apply, clone, export/import as JSON. Admin only.
 */
class CustomThemeResource extends Resource
{
    protected static ?string $model = CustomTheme::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-swatch';
    protected static ?string $navigationLabel = 'استودیو قالب (قالب‌های من)';
    protected static ?string $modelLabel = 'قالب سفارشی';
    protected static ?string $pluralModelLabel = 'قالب‌های سفارشی';
    protected static ?string $slug = 'theme-studio';
    protected static ?int $navigationSort = 3;
    protected static string|\UnitEnum|null $navigationGroup = 'قالب و ظاهر';

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdmin() === true;
    }

    public static function form(Schema $schema): Schema
    {
        $readyOptions = collect(Theme::ready())
            ->mapWithKeys(fn ($key) => [$key => config('themes.'.$key.'.name', $key)])->all();
        $color = fn (string $field, string $label) => Forms\Components\ColorPicker::make($field)
            ->label($label)->hex()->rules(['nullable', 'regex:/^#[0-9a-fA-F]{6}$/']);
        $select = fn (string $field, string $label, array $options) => Forms\Components\Select::make($field)
            ->label($label)->options($options)->nullable()
            ->rules(['nullable', 'in:'.implode(',', array_keys($options))]);

        return $schema->components([
            Section::make('مشخصات قالب')->columns(2)->schema([
                Forms\Components\TextInput::make('name')->label('نام قالب من')->required()->maxLength(120)
                    ->placeholder('مثلاً: قالب رستوران مشتری الف'),
                Forms\Components\TextInput::make('slug')->label('نامک (انگلیسی)')->required()->maxLength(60)
                    ->placeholder('restaurant-client-a')
                    ->helperText('فقط حروف کوچک انگلیسی، عدد و خط تیره؛ نباید نام قالب آماده باشد.')
                    ->rules(['required', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'])
                    ->unique(ignoreRecord: true),
                Forms\Components\Select::make('base_theme')->label('قالب پایه (آماده)')->required()
                    ->options($readyOptions)->default('corporate')
                    ->helperText('صفحه اصلی و ساختار از قالب پایه می‌آید؛ رنگ و چیدمان را شما تعیین می‌کنید.'),
                Forms\Components\TextInput::make('industry')->label('صنعت / کاربرد')->maxLength(60)
                    ->placeholder('رستوران، املاک، آموزشگاه…'),
                Forms\Components\Textarea::make('notes')->label('توضیح')->rows(2)->maxLength(500)->columnSpanFull(),
            ]),
            Section::make('رنگ‌ها')->columns(3)->schema([
                $color('primary_color', 'رنگ اصلی'),
                $color('secondary_color', 'رنگ فرعی'),
                $color('accent_color', 'رنگ تأکیدی'),
                $color('surface_color', 'رنگ کارت/سطح'),
                $color('background_color', 'رنگ پس‌زمینه'),
                $color('text_color', 'رنگ متن'),
                $select('color_mode', 'حالت رنگی', ['light' => 'روشن', 'dark' => 'تیره', 'auto' => 'خودکار']),
            ]),
            Section::make('چیدمان')->columns(3)->schema([
                $select('header_layout', 'مدل هدر', ['default' => 'پیش‌فرض', 'centered' => 'وسط‌چین', 'minimal' => 'مینیمال', 'industrial' => 'صنعتی با نوار تماس', 'shop' => 'فروشگاهی', 'transparent' => 'شفاف روی هیرو']),
                $select('footer_layout', 'مدل فوتر', ['columns' => 'چندستونه', 'simple' => 'ساده', 'industrial' => 'صنعتی', 'minimal' => 'مینیمال']),
                $select('hero_layout', 'مدل هیرو', ['centered' => 'وسط‌چین', 'split' => 'دونیمه', 'full' => 'تمام‌عرض', 'minimal' => 'مینیمال']),
                $select('radius_scale', 'گردی گوشه‌ها', ['sharp' => 'تیز', 'normal' => 'معمولی', 'rounded' => 'گرد', 'pill' => 'کپسولی']),
                $select('spacing_scale', 'فاصله‌گذاری', ['compact' => 'فشرده', 'normal' => 'معمولی', 'airy' => 'باز']),
                $select('font_scale', 'اندازه فونت', ['compact' => 'فشرده', 'normal' => 'معمولی', 'large' => 'بزرگ']),
                $select('card_style', 'استایل کارت', ['shadow' => 'سایه‌دار', 'bordered' => 'حاشیه‌دار', 'soft' => 'نرم', 'flat' => 'تخت']),
                $select('button_style', 'استایل دکمه', ['sharp' => 'تیز', 'rounded' => 'گرد', 'pill' => 'کپسولی', 'outline' => 'خطی']),
            ]),
            Section::make('CSS سفارشی (اختیاری)')->schema([
                Forms\Components\Textarea::make('custom_css')->label('CSS')->rows(6)
                    ->maxLength(20000)
                    ->helperText('قبل از نمایش پاک‌سازی می‌شود؛ @import، اسکریپت و لینک خارجی مجاز نیست.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('نام قالب')->searchable()->weight('bold')
                    ->description(fn (CustomTheme $record) => $record->slug),
                Tables\Columns\TextColumn::make('base_theme')->label('قالب پایه')->badge()
                    ->formatStateUsing(fn ($state) => config('themes.'.$state.'.name', $state)),
                Tables\Columns\TextColumn::make('industry')->label('صنعت')->placeholder('—'),
                Tables\Columns\ColorColumn::make('primary_color')->label('رنگ اصلی'),
                Tables\Columns\TextColumn::make('is_active')->label('وضعیت')->badge()
                    ->state(fn (CustomTheme $record) => $record->isActive() ? 'فعال روی سایت' : 'غیرفعال')
                    ->color(fn ($state) => $state === 'فعال روی سایت' ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('updated_at')->label('آخرین ویرایش')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->headerActions([
                Actions\CreateAction::make()->label('ساخت قالب جدید'),
                Actions\Action::make('cloneReady')->label('کپی از قالب آماده')->icon('heroicon-o-document-duplicate')
                    ->schema([
                        Forms\Components\Select::make('ready_theme')->label('قالب آماده')->required()
                            ->options(collect(Theme::ready())->mapWithKeys(
                                fn ($key) => [$key => config('themes.'.$key.'.name', $key)])->all()),
                        Forms\Components\TextInput::make('name')->label('نام قالب من')->maxLength(120),
                    ])
                    ->action(function (array $data): void {
                        try {
                            $theme = ThemeStudio::cloneReady($data['ready_theme'], $data['name'] ?? null);
                            Notification::make()->success()
                                ->title('قالب «'.$theme->name.'» ساخته شد؛ حالا ویرایشش کنید')->send();
                        } catch (Throwable $e) {
                            Notification::make()->danger()->title('ساخته نشد')->body($e->getMessage())->send();
                        }
                    }),
                Actions\Action::make('importJson')->label('ورود قالب از JSON')->icon('heroicon-o-arrow-up-tray')
                    ->schema([
                        Forms\Components\Textarea::make('json')->label('محتوای JSON قالب')->required()
                            ->rows(8)->maxLength(102400),
                    ])
                    ->action(function (array $data): void {
                        try {
                            $theme = ThemeStudio::importJson((string) $data['json']);
                            Notification::make()->success()
                                ->title('قالب «'.$theme->name.'» وارد شد')->send();
                        } catch (Throwable $e) {
                            Notification::make()->danger()->title('وارد نشد')->body($e->getMessage())->send();
                        }
                    }),
            ])
            ->actions([
                // Action (not url) so the preview session is only set on
                // click, not while rendering every table row.
                Actions\Action::make('preview')->label('پیش‌نمایش')->icon('heroicon-o-eye')
                    ->action(fn (CustomTheme $record) => redirect()->to(ThemeStudio::startPreview($record->slug))),
                Actions\Action::make('apply')->label('فعال‌کردن روی سایت')->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('این قالب روی سایت فعال می‌شود و رنگ/چیدمانش در شخصی‌ساز اعمال می‌شود. محتوای سایت دست نمی‌خورد.')
                    ->action(function (CustomTheme $record): void {
                        try {
                            ThemeStudio::apply($record->slug);
                            Notification::make()->success()
                                ->title('قالب «'.$record->name.'» روی سایت فعال شد')->send();
                        } catch (Throwable $e) {
                            Notification::make()->danger()->title('فعال نشد')->body($e->getMessage())->send();
                        }
                    }),
                Actions\Action::make('clone')->label('کپی')->icon('heroicon-o-document-duplicate')
                    ->action(function (CustomTheme $record): void {
                        $copy = ThemeStudio::cloneCustom($record);
                        Notification::make()->success()->title('کپی «'.$copy->name.'» ساخته شد')->send();
                    }),
                Actions\Action::make('export')->label('خروجی JSON')->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (CustomTheme $record) => response()->streamDownload(
                        fn () => print(json_encode(ThemeStudio::exportArray($record), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)),
                        'arman-theme-'.$record->slug.'.json',
                        ['Content-Type' => 'application/json']
                    )),
                Actions\EditAction::make(),
                Actions\DeleteAction::make()
                    ->modalDescription('اگر این قالب روی سایت فعال باشد، سایت به قالب پایه برمی‌گردد.'),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomThemes::route('/'),
            'create' => Pages\CreateCustomTheme::route('/create'),
            'edit' => Pages\EditCustomTheme::route('/{record}/edit'),
        ];
    }

    /** Normalise + validate through ThemeStudio before any save. */
    public static function mutateData(array $data, ?CustomTheme $record = null): array
    {
        try {
            return ThemeStudio::validate($data, $record?->id);
        } catch (InvalidArgumentException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            throw $e;
        }
    }
}
