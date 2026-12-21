<?php
namespace App\Filament\Pages;
use App\Models\Setting;
use App\Support\Modules;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * «تجارت و سبد خرید» — every commerce capability is an independent switch.
 * A site profile only supplies defaults for these settings; nothing here is
 * locked by the profile, so an industrial/catalog site can enable the cart,
 * online payment or booking later without changing profile or losing data.
 * Values are stored through Setting (same keys as config/site_settings.php);
 * sensitive values (gateway merchant, offline account info) are encrypted at
 * rest via Setting::ENCRYPTED_KEYS and are never rendered back into the form.
 */
class CommerceSettings extends Page implements HasForms
{
    use InteractsWithForms;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';
    protected static ?string $navigationLabel = 'تجارت و سبد خرید';
    protected static ?string $title = 'تجارت و سبد خرید';
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';
    protected static ?int $navigationSort = 19;
    protected string $view = 'filament.pages.commerce-settings';
    public ?array $data = [];

    /** Keys understood by the backend (Commerce::PAYMENT_METHODS). */
    public const PAYMENT_METHODS = [
        'zibal' => 'پرداخت آنلاین (زیبال)',
        'offline' => 'کارت‌به‌کارت / واریز آفلاین با رسید',
        'cod' => 'پرداخت در محل',
        'deposit' => 'پرداخت بیعانه و تسویه مانده',
        'installments' => 'پرداخت اقساطی',
    ];

    /** Only the site admin and the shop manager may change commerce setup. */
    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (!$user) return false;
        return method_exists($user, 'hasRole')
            ? $user->hasRole('admin', 'shop_manager')
            : $user->isAdmin() === true;
    }

    private static function boolSetting(string $key, bool $fallback): bool
    {
        $value = Setting::get($key);
        return $value === null ? $fallback : filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private static function jsonSetting(string $key): array
    {
        $value = Setting::get($key);
        if (is_array($value)) return $value;
        $decoded = is_string($value) ? json_decode($value, true) : null;
        return is_array($decoded) ? $decoded : [];
    }

    /** Default checkout fields, used until the admin saves their own list. */
    public static function defaultCheckoutFields(): array
    {
        return [
            ['key' => 'customer_name', 'label' => 'نام و نام خانوادگی', 'type' => 'text', 'required' => true, 'enabled' => true, 'width' => 'half', 'placeholder' => '', 'help' => '', 'options_text' => ''],
            ['key' => 'customer_phone', 'label' => 'شماره تماس', 'type' => 'tel', 'required' => true, 'enabled' => true, 'width' => 'half', 'placeholder' => '۰۹۱۲…', 'help' => '', 'options_text' => ''],
            ['key' => 'customer_email', 'label' => 'ایمیل', 'type' => 'email', 'required' => false, 'enabled' => true, 'width' => 'half', 'placeholder' => '', 'help' => 'برای ارسال فاکتور و لینک دانلود', 'options_text' => ''],
            ['key' => 'company', 'label' => 'نام شرکت / سازمان', 'type' => 'text', 'required' => false, 'enabled' => true, 'width' => 'half', 'placeholder' => '', 'help' => 'برای فاکتور رسمی', 'options_text' => ''],
            ['key' => 'economic_code', 'label' => 'کد اقتصادی', 'type' => 'text', 'required' => false, 'enabled' => true, 'width' => 'half', 'placeholder' => '', 'help' => '', 'options_text' => ''],
            ['key' => 'city', 'label' => 'شهر', 'type' => 'text', 'required' => true, 'enabled' => true, 'width' => 'half', 'placeholder' => '', 'help' => '', 'options_text' => ''],
            ['key' => 'postal_code', 'label' => 'کد پستی', 'type' => 'text', 'required' => false, 'enabled' => true, 'width' => 'half', 'placeholder' => '', 'help' => '', 'options_text' => ''],
            ['key' => 'address', 'label' => 'نشانی کامل', 'type' => 'textarea', 'required' => true, 'enabled' => true, 'width' => 'full', 'placeholder' => '', 'help' => '', 'options_text' => ''],
            ['key' => 'note', 'label' => 'یادداشت سفارش', 'type' => 'textarea', 'required' => false, 'enabled' => true, 'width' => 'full', 'placeholder' => '', 'help' => '', 'options_text' => ''],
        ];
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        // Legacy installs only had commerce_mode/shop_enabled: derive the
        // capability defaults from it until each switch is saved explicitly.
        $mode = Setting::get('commerce_mode')
            ?: (filter_var(Setting::get('shop_enabled', '1'), FILTER_VALIDATE_BOOLEAN) ? 'direct' : 'catalog');

        $checkoutFields = [];
        foreach (self::jsonSetting('commerce_checkout_fields') as $field) {
            if (!is_array($field) || empty($field['key'])) continue;
            $options = $field['options'] ?? [];
            $optionsText = '';
            if (is_array($options)) {
                $lines = [];
                foreach ($options as $value => $label) {
                    $lines[] = is_array($label)
                        ? (($label['value'] ?? $value).'|'.($label['label'] ?? $label['value'] ?? $value))
                        : (is_int($value) ? (string) $label : $value.'|'.$label);
                }
                $optionsText = implode("\n", $lines);
            } elseif (is_string($options)) {
                $optionsText = $options;
            }
            $checkoutFields[] = [
                'key' => $field['key'],
                'label' => $field['label'] ?? $field['key'],
                'type' => $field['type'] ?? 'text',
                'required' => (bool) ($field['required'] ?? false),
                'enabled' => (bool) ($field['enabled'] ?? true),
                'width' => ($field['width'] ?? 'half') === 'full' ? 'full' : 'half',
                'placeholder' => $field['placeholder'] ?? '',
                'help' => $field['help'] ?? '',
                'options_text' => $optionsText,
            ];
        }

        $statuses = [];
        foreach (self::jsonSetting('commerce_order_statuses') as $key => $label) {
            if (is_array($label)) { // tolerate [{key,label}, …] too
                if (!empty($label['key'])) $statuses[] = ['key' => $label['key'], 'label' => $label['label'] ?? $label['key']];
            } else {
                $statuses[] = ['key' => (string) $key, 'label' => (string) $label];
            }
        }

        $methods = array_values(array_intersect(
            array_map('strval', self::jsonSetting('commerce_payment_methods')),
            array_keys(self::PAYMENT_METHODS)
        ));

        $this->form->fill([
            'commerce_cart_enabled' => self::boolSetting('commerce_cart_enabled', $mode === 'direct'),
            'commerce_quote_enabled' => self::boolSetting('commerce_quote_enabled', $mode === 'quote'),
            'commerce_booking_enabled' => self::boolSetting('commerce_booking_enabled', Modules::enabled('booking')),
            'commerce_show_prices' => self::boolSetting('commerce_show_prices', in_array($mode, ['direct', 'showcase_price'], true)),
            'commerce_online_payment_enabled' => self::boolSetting('commerce_online_payment_enabled', $mode === 'direct'),
            'commerce_guest_checkout' => self::boolSetting('commerce_guest_checkout', true),
            'commerce_min_order_total' => Setting::get('commerce_min_order_total'),
            'commerce_buy_button_text' => Setting::get('commerce_buy_button_text'),
            'commerce_quote_button_text' => Setting::get('commerce_quote_button_text') ?: Setting::get('quote_button_text'),
            'commerce_booking_button_text' => Setting::get('commerce_booking_button_text'),
            'commerce_after_add_to_cart' => Setting::get('commerce_after_add_to_cart', 'cart'),
            'commerce_mini_cart_enabled' => self::boolSetting('commerce_mini_cart_enabled', true),
            'cart_title' => Setting::get('cart_title'),
            'cart_empty_text' => Setting::get('cart_empty_text'),
            'checkout_title' => Setting::get('checkout_title'),
            'commerce_checkout_button_text' => Setting::get('commerce_checkout_button_text'),
            'commerce_cart_accent_color' => Setting::get('commerce_cart_accent_color'),
            'commerce_checkout_fields' => $checkoutFields ?: self::defaultCheckoutFields(),
            'commerce_order_statuses' => $statuses,
            'commerce_payment_methods' => $methods ?: ['zibal'],
            'commerce_default_payment_method' => Setting::get('commerce_default_payment_method') ?: Setting::get('commerce_payment_default', 'zibal'),
            'zibal_merchant' => '',
            'commerce_offline_payment_instructions' => Setting::get('commerce_offline_payment_instructions') ?: Setting::get('commerce_offline_instructions'),
            'commerce_offline_account_info' => '',
            'commerce_cod_instructions' => Setting::get('commerce_cod_instructions'),
            'commerce_deposit_percent' => Setting::get('commerce_deposit_percent'),
            'commerce_installment_count' => Setting::get('commerce_installment_count'),
            'commerce_installment_instructions' => Setting::get('commerce_installment_instructions'),
            'commerce_tax_enabled' => self::boolSetting('commerce_tax_enabled', false),
            'commerce_tax_rate' => Setting::get('commerce_tax_rate'),
            'commerce_tax_included' => self::boolSetting('commerce_tax_included', false),
            'commerce_tax_label' => Setting::get('commerce_tax_label'),
            'commerce_invoice_title' => Setting::get('commerce_invoice_title'),
            'commerce_invoice_seller_name' => Setting::get('commerce_invoice_seller_name'),
            'commerce_invoice_economic_code' => Setting::get('commerce_invoice_economic_code'),
            'commerce_invoice_footer_text' => Setting::get('commerce_invoice_footer_text'),
            'commerce_download_link_expiry_hours' => Setting::get('commerce_download_link_expiry_hours'),
            'commerce_abandoned_cart_enabled' => self::boolSetting('commerce_abandoned_cart_enabled', false),
            'commerce_abandoned_cart_delay_hours' => Setting::get('commerce_abandoned_cart_delay_hours'),
            'order_notification_email' => Setting::get('order_notification_email'),
            'quote_email' => Setting::get('quote_email'),
            'currency_label' => Setting::get('currency_label'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $secret = fn (string $key, string $label, string $help) => Forms\Components\TextInput::make($key)
            ->label($label)->password()
            ->placeholder(Setting::hasEncryptedValue($key) ? '•••••••• (برای تغییر، مقدار جدید را وارد کنید)' : 'مقدار را وارد کنید')
            ->helperText($help.' خالی بگذارید تا مقدار فعلی حفظ شود؛ رمزنگاری‌شده ذخیره می‌شود و دوباره نمایش داده نمی‌شود.')
            ->dehydrated(fn ($state) => filled($state));

        return $schema->components([
            Section::make('قابلیت‌های فروش (مستقل از هم)')
                ->description('هر قابلیت جداگانه روشن/خاموش می‌شود و پروفایل سایت هیچ‌کدام را قفل نمی‌کند؛ مثلاً سایت صنعتی می‌تواند استعلام و سبد خرید را هم‌زمان داشته باشد. روی هر محصول هم «حالت خرید» جداگانه قابل تنظیم است.')
                ->schema([
                    Forms\Components\Toggle::make('commerce_cart_enabled')->label('سبد خرید و خرید آنلاین')
                        ->helperText('دکمه خرید، سبد، تسویه و سفارش.'),
                    Forms\Components\Toggle::make('commerce_quote_enabled')->label('استعلام قیمت / پیش‌فاکتور')
                        ->helperText('دکمه استعلام کنار دکمه خرید هم می‌تواند باشد.'),
                    Forms\Components\Toggle::make('commerce_booking_enabled')->label('رزرو / درخواست نوبت'),
                    Forms\Components\Toggle::make('commerce_show_prices')->label('نمایش قیمت محصولات')
                        ->helperText('خاموش یعنی قیمت عددی نشان داده نمی‌شود (کاتالوگ/استعلام).'),
                    Forms\Components\Toggle::make('commerce_online_payment_enabled')->label('پرداخت آنلاین با درگاه'),
                    Forms\Components\Toggle::make('commerce_guest_checkout')->label('خرید مهمان (بدون ثبت‌نام)'),
                ])->columns(2),

            Section::make('سبد خرید و تسویه')
                ->description('متن‌ها و رفتار سبد؛ خالی گذاشتن هر متن یعنی مقدار پیش‌فرض فارسی.')
                ->schema([
                    Forms\Components\TextInput::make('commerce_buy_button_text')->label('متن دکمه خرید')
                        ->placeholder('افزودن به سبد خرید')->maxLength(60),
                    Forms\Components\TextInput::make('commerce_quote_button_text')->label('متن دکمه استعلام')
                        ->placeholder('درخواست استعلام قیمت')->maxLength(60),
                    Forms\Components\TextInput::make('commerce_booking_button_text')->label('متن دکمه رزرو')
                        ->placeholder('رزرو')->maxLength(60),
                    Forms\Components\Select::make('commerce_after_add_to_cart')->label('بعد از افزودن به سبد')
                        ->options(['stay' => 'ماندن در همان صفحه (با سبد کوچک)', 'cart' => 'رفتن به سبد خرید', 'checkout' => 'رفتن مستقیم به تسویه'])
                        ->required(),
                    Forms\Components\Toggle::make('commerce_mini_cart_enabled')->label('سبد کوچک (مینی‌کارت) در هدر'),
                    Forms\Components\TextInput::make('commerce_min_order_total')->label('حداقل مبلغ سفارش (تومان)')
                        ->numeric()->integer()->minValue(0)->nullable()
                        ->helperText('خالی یا صفر یعنی بدون حداقل.'),
                    Forms\Components\TextInput::make('cart_title')->label('عنوان صفحه سبد')->placeholder('سبد خرید')->maxLength(80),
                    Forms\Components\TextInput::make('checkout_title')->label('عنوان صفحه تسویه')->placeholder('تسویه حساب')->maxLength(80),
                    Forms\Components\Textarea::make('cart_empty_text')->label('متن سبد خالی')->rows(2)->maxLength(500)
                        ->placeholder('سبد خرید شما خالی است.')->columnSpanFull(),
                    Forms\Components\TextInput::make('commerce_checkout_button_text')->label('متن دکمه ثبت سفارش')
                        ->placeholder('ثبت سفارش و پرداخت')->maxLength(60),
                    Forms\Components\ColorPicker::make('commerce_cart_accent_color')->label('رنگ تأکیدی سبد و دکمه خرید')
                        ->hex()->helperText('خالی یعنی رنگ اصلی قالب.'),
                    Forms\Components\TextInput::make('currency_label')->label('واحد پول')->placeholder('تومان')->maxLength(30),
                    Forms\Components\Toggle::make('commerce_abandoned_cart_enabled')->label('پیگیری سبدهای رهاشده'),
                    Forms\Components\TextInput::make('commerce_abandoned_cart_delay_hours')->label('یادآوری سبد رهاشده پس از چند ساعت')
                        ->numeric()->integer()->minValue(1)->maxValue(720)->nullable(),
                ])->columns(2),

            Section::make('فیلدهای تسویه حساب')
                ->description('فیلدها را اضافه، حذف و جابه‌جا کنید. کلیدهای شناخته‌شده (customer_name, customer_phone, customer_email, company, economic_code, city, postal_code, address, note) در ستون‌های سفارش ذخیره می‌شوند؛ هر فیلد دیگری در اطلاعات تکمیلی سفارش (checkout_fields) می‌نشیند. برای فیلد انتخابی، گزینه‌ها را هر خط یکی بنویسید؛ قالب «مقدار|برچسب» هم ممکن است.')
                ->schema([
                    Forms\Components\Repeater::make('commerce_checkout_fields')->label('فیلدها')
                        ->schema([
                            Forms\Components\TextInput::make('key')->label('کلید (انگلیسی)')->required()
                                ->rules(['regex:/^[a-z][a-z0-9_]*$/'])->maxLength(60)
                                ->validationAttribute('کلید فیلد'),
                            Forms\Components\TextInput::make('label')->label('برچسب فارسی')->required()->maxLength(120),
                            Forms\Components\Select::make('type')->label('نوع')->required()->options([
                                'text' => 'متن', 'tel' => 'تلفن', 'email' => 'ایمیل', 'number' => 'عدد',
                                'textarea' => 'متن چندخطی', 'select' => 'انتخابی (کشویی)',
                                'checkbox' => 'تیک‌زدنی', 'date' => 'تاریخ',
                            ]),
                            Forms\Components\Select::make('width')->label('عرض')->required()
                                ->options(['half' => 'نیم‌عرض', 'full' => 'تمام‌عرض']),
                            Forms\Components\Toggle::make('required')->label('اجباری است'),
                            Forms\Components\Toggle::make('enabled')->label('نمایش داده شود')->default(true),
                            Forms\Components\TextInput::make('placeholder')->label('متن راهنمای داخل فیلد')->maxLength(120),
                            Forms\Components\TextInput::make('help')->label('توضیح زیر فیلد')->maxLength(255)->columnSpanFull(),
                            Forms\Components\Textarea::make('options_text')->label('گزینه‌ها (فقط فیلد انتخابی؛ هر خط یک گزینه)')
                                ->rows(3)->columnSpanFull(),
                        ])
                        ->columns(2)->defaultItems(0)->reorderable()->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['label'] ?? $state['key'] ?? null)
                        ->addActionLabel('افزودن فیلد'),
                ]),

            Section::make('روش‌های پرداخت')
                ->description('روش‌هایی که مشتری در تسویه می‌بیند. بیعانه و اقساط هم مثل بقیه روش‌ها انتخاب می‌شوند و مانده/اقساط در سفارش و حساب مشتری پیگیری می‌شود.')
                ->schema([
                    Forms\Components\CheckboxList::make('commerce_payment_methods')->label('روش‌های فعال')
                        ->options(self::PAYMENT_METHODS)->columns(2)->required()
                        ->validationAttribute('روش‌های پرداخت'),
                    Forms\Components\Select::make('commerce_default_payment_method')->label('روش پیش‌فرض')
                        ->options(self::PAYMENT_METHODS)->required(),
                    $secret('zibal_merchant', 'مرچنت کد زیبال (پرداخت آنلاین)', 'از پنل زیبال بگیرید.'),
                    Forms\Components\Textarea::make('commerce_offline_payment_instructions')->label('دستورالعمل پرداخت آفلاین')
                        ->rows(3)->maxLength(2000)->columnSpanFull()
                        ->placeholder('مبلغ را به حساب زیر واریز کنید و رسید را در همین صفحه بارگذاری کنید.'),
                    $secret('commerce_offline_account_info', 'اطلاعات حساب پرداخت آفلاین (شماره کارت/شبا)',
                        'فقط هنگام انتخاب پرداخت آفلاین به مشتری در تسویه و صفحه سفارش خودش نشان داده می‌شود.'),
                    Forms\Components\Textarea::make('commerce_cod_instructions')->label('دستورالعمل پرداخت در محل')
                        ->rows(2)->maxLength(2000)->columnSpanFull(),
                    Forms\Components\TextInput::make('commerce_deposit_percent')->label('درصد بیعانه از مبلغ سفارش')
                        ->numeric()->minValue(1)->maxValue(100)->nullable()->suffix('٪'),
                    Forms\Components\TextInput::make('commerce_installment_count')->label('تعداد اقساط پیش‌فرض')
                        ->numeric()->integer()->minValue(1)->maxValue(36)->nullable(),
                    Forms\Components\Textarea::make('commerce_installment_instructions')->label('توضیح پرداخت اقساطی برای مشتری')
                        ->rows(2)->maxLength(2000)->columnSpanFull(),
                ])->columns(2),

            Section::make('مالیات')
                ->schema([
                    Forms\Components\Toggle::make('commerce_tax_enabled')->label('مالیات محاسبه شود'),
                    Forms\Components\TextInput::make('commerce_tax_rate')->label('نرخ مالیات')
                        ->numeric()->minValue(0)->maxValue(100)->nullable()->suffix('٪'),
                    Forms\Components\Toggle::make('commerce_tax_included')->label('قیمت محصولات شامل مالیات است')
                        ->helperText('روشن: مالیات داخل قیمت‌هاست و جدا اضافه نمی‌شود. خاموش: در سبد و تسویه شفاف به مبلغ اضافه می‌شود.'),
                    Forms\Components\TextInput::make('commerce_tax_label')->label('برچسب مالیات')
                        ->placeholder('مالیات بر ارزش افزوده')->maxLength(60),
                ])->columns(2),

            Section::make('وضعیت‌های سفارش')
                ->description('وضعیت‌های پیش‌فرض (در انتظار پرداخت، پرداخت‌شده، در حال آماده‌سازی، ارسال‌شده، تحویل‌شده، لغوشده، بازپرداخت‌شده) همیشه هستند؛ اینجا وضعیت سفارشی اضافه کنید یا برچسب پیش‌فرض‌ها را با همان کلید بازنویسی کنید.')
                ->schema([
                    Forms\Components\Repeater::make('commerce_order_statuses')->label('وضعیت‌های سفارشی')
                        ->schema([
                            Forms\Components\TextInput::make('key')->label('کلید (انگلیسی)')->required()
                                ->rules(['regex:/^[a-z][a-z0-9_]*$/'])->maxLength(60),
                            Forms\Components\TextInput::make('label')->label('برچسب فارسی')->required()->maxLength(80),
                        ])
                        ->columns(2)->defaultItems(0)->reorderable()
                        ->addActionLabel('افزودن وضعیت'),
                ]),

            Section::make('فاکتور، دانلود و اطلاع‌رسانی')
                ->schema([
                    Forms\Components\TextInput::make('commerce_invoice_title')->label('عنوان فاکتور')
                        ->placeholder('فاکتور فروش')->maxLength(80),
                    Forms\Components\TextInput::make('commerce_invoice_seller_name')->label('نام فروشنده در فاکتور')
                        ->helperText('خالی یعنی نام سایت.')->maxLength(160),
                    Forms\Components\TextInput::make('commerce_invoice_economic_code')->label('کد اقتصادی فروشنده')->maxLength(30),
                    Forms\Components\Textarea::make('commerce_invoice_footer_text')->label('متن پایین فاکتور')
                        ->rows(2)->maxLength(1000)->columnSpanFull(),
                    Forms\Components\TextInput::make('commerce_download_link_expiry_hours')
                        ->label('اعتبار لینک دانلود محصول دیجیتال (ساعت)')
                        ->numeric()->integer()->minValue(1)->maxValue(8760)->nullable()
                        ->helperText('خالی یعنی بدون انقضا.'),
                    Forms\Components\TextInput::make('order_notification_email')->label('ایمیل اطلاع سفارش جدید')
                        ->email()->maxLength(190),
                    Forms\Components\TextInput::make('quote_email')->label('ایمیل دریافت استعلام')
                        ->email()->maxLength(190),
                ])->columns(2),
        ])->statePath('data');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();

        // Normalise checkout fields to the stored JSON shape.
        $fields = [];
        $seenKeys = [];
        foreach ((array) ($data['commerce_checkout_fields'] ?? []) as $field) {
            $key = trim((string) ($field['key'] ?? ''));
            if ($key === '') continue;
            if (isset($seenKeys[$key])) {
                Notification::make()->title('کلید فیلد تسویه تکراری است: '.$key)->danger()->send();
                return;
            }
            $seenKeys[$key] = true;
            $options = [];
            foreach (preg_split('/\r\n|\r|\n/', (string) ($field['options_text'] ?? '')) as $line) {
                $line = trim($line);
                if ($line === '') continue;
                [$value, $label] = array_pad(explode('|', $line, 2), 2, null);
                $options[] = ['value' => trim($value), 'label' => trim($label ?? $value)];
            }
            $fields[] = [
                'key' => $key,
                'label' => trim((string) ($field['label'] ?? $key)),
                'type' => $field['type'] ?? 'text',
                'required' => (bool) ($field['required'] ?? false),
                'enabled' => (bool) ($field['enabled'] ?? true),
                'width' => ($field['width'] ?? 'half') === 'full' ? 'full' : 'half',
                'placeholder' => $field['placeholder'] ?? '',
                'help' => $field['help'] ?? '',
                'options' => $options,
            ];
        }

        $statuses = [];
        foreach ((array) ($data['commerce_order_statuses'] ?? []) as $status) {
            $key = trim((string) ($status['key'] ?? ''));
            if ($key !== '') $statuses[$key] = trim((string) ($status['label'] ?? $key));
        }

        $methods = array_values(array_intersect(
            array_map('strval', (array) ($data['commerce_payment_methods'] ?? [])),
            array_keys(self::PAYMENT_METHODS)
        ));
        if (!$methods) {
            Notification::make()->title('دست‌کم یک روش پرداخت را فعال کنید.')->danger()->send();
            return;
        }
        $default = $data['commerce_default_payment_method'] ?? 'zibal';
        if (!in_array($default, $methods, true)) $default = $methods[0];

        $booleans = [
            'commerce_cart_enabled', 'commerce_quote_enabled', 'commerce_booking_enabled',
            'commerce_show_prices', 'commerce_online_payment_enabled', 'commerce_guest_checkout',
            'commerce_mini_cart_enabled', 'commerce_tax_enabled', 'commerce_tax_included',
            'commerce_abandoned_cart_enabled',
        ];
        $paymentKeys = [
            'commerce_online_payment_enabled', 'commerce_payment_methods', 'commerce_default_payment_method',
            'zibal_merchant', 'commerce_offline_payment_instructions', 'commerce_offline_account_info',
            'commerce_cod_instructions', 'commerce_deposit_percent', 'commerce_installment_count',
            'commerce_installment_instructions', 'commerce_tax_enabled', 'commerce_tax_rate',
            'commerce_tax_included', 'commerce_tax_label',
        ];

        foreach ($data as $key => $value) {
            if (in_array($key, Setting::ENCRYPTED_KEYS, true) && blank($value)) continue;
            $group = in_array($key, $paymentKeys, true) ? 'payment' : 'commerce';
            $value = match ($key) {
                'commerce_checkout_fields' => json_encode($fields, JSON_UNESCAPED_UNICODE),
                'commerce_order_statuses' => json_encode($statuses, JSON_UNESCAPED_UNICODE),
                'commerce_payment_methods' => json_encode($methods, JSON_UNESCAPED_UNICODE),
                'commerce_default_payment_method' => $default,
                default => in_array($key, $booleans, true) ? ($value ? '1' : '0') : $value,
            };
            Setting::set($key, $value, $group);
        }
        // Alias keys some readers still use (v3 quote text, contract names).
        Setting::set('quote_button_text', $data['commerce_quote_button_text'] ?? null, 'commerce');
        Setting::set('commerce_payment_default', $default, 'payment');
        Setting::set('commerce_offline_instructions', $data['commerce_offline_payment_instructions'] ?? null, 'payment');
        // Keep the legacy switches in sync for older code paths.
        Setting::set('shop_enabled', !empty($data['commerce_cart_enabled']) ? '1' : '0', 'commerce');

        if (class_exists(\App\Support\ActivityLogger::class)) {
            \App\Support\ActivityLogger::log('commerce.settings_updated', null, 'تنظیمات تجارت و سبد خرید به‌روزرسانی شد');
        }
        Notification::make()->title('تنظیمات تجارت ذخیره شد')->success()->send();
    }
}
