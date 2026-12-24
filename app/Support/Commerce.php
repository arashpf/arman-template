<?php
namespace App\Support;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Throwable;
/**
 * V4 commerce capabilities.
 *
 * Commerce is no longer a single mutually-exclusive "mode" tied to the site
 * profile. Cart, quote, booking and price display are independent switches
 * (commerce_*_enabled settings) so e.g. an industrial site can enable a cart
 * without changing profile, and a shop can show quote + buy side by side.
 *
 * Backward compatibility: when a commerce_* key was never saved, the value is
 * derived from the legacy commerce_mode (+ modules) exactly as v3 behaved:
 *   direct         => cart + prices   (shop module must be on)
 *   quote          => quote           (quotes module must be on)
 *   catalog        => neither, no prices
 *   showcase_price => prices, no cart
 * Once a key is saved explicitly it wins over mode AND module state, which is
 * what makes the cart profile-independent. All reads are fail-safe.
 */
class Commerce
{
    public const MODES = [
        'direct'=>'فروش مستقیم با سبد و پرداخت',
        'catalog'=>'کاتالوگ بدون قیمت و بدون سبد',
        'quote'=>'استعلام قیمت / پیش‌فاکتور',
        'showcase_price'=>'نمایش قیمت بدون خرید آنلاین',
    ];

    /** Payment method keys understood by PaymentMethodService. */
    public const PAYMENT_METHODS = ['zibal','offline','cod','deposit','installments'];

    /** Payment method key => Persian label (shared by panels). */
    public const PAYMENT_METHOD_LABELS = [
        'zibal' => 'پرداخت آنلاین (زیبال)',
        'offline' => 'کارت‌به‌کارت / واریز آفلاین با رسید',
        'cod' => 'پرداخت در محل',
        'deposit' => 'پرداخت بیعانه و تسویه مانده',
        'installments' => 'پرداخت اقساطی',
    ];

    /** Capability name => settings key. Aliases resolve to the same key. */
    private const CAPABILITY_KEYS = [
        'cart' => 'commerce_cart_enabled',
        'buy' => 'commerce_cart_enabled',
        'quote' => 'commerce_quote_enabled',
        'booking' => 'commerce_booking_enabled',
        'show_prices' => 'commerce_show_prices',
        'prices' => 'commerce_show_prices',
        'price' => 'commerce_show_prices',
        'mini_cart' => 'commerce_mini_cart_enabled',
        'tax' => 'commerce_tax_enabled',
        'guest_checkout' => 'commerce_guest_checkout',
        'abandoned_cart' => 'commerce_abandoned_cart_enabled',
        'online_payment' => 'commerce_online_payment_enabled',
    ];

    public const DEFAULT_ORDER_STATUSES = [
        'pending'=>'در انتظار پرداخت',
        'awaiting_review'=>'در انتظار بررسی رسید',
        'partially_paid'=>'پرداخت جزئی / بیعانه',
        'paid'=>'پرداخت‌شده',
        'processing'=>'در حال آماده‌سازی',
        'shipped'=>'ارسال‌شده',
        'delivered'=>'تحویل‌شده',
        'cancelled'=>'لغوشده',
        'refunded'=>'بازپرداخت‌شده',
    ];

    /** Raw setting value, or null when unset / settings unavailable. */
    public static function raw(string $key): mixed
    {
        try {
            if (!Schema::hasTable('settings')) return null;
            return Setting::get($key);
        } catch (Throwable) {
            return null;
        }
    }

    private static function boolValue(mixed $value): ?bool
    {
        if ($value === null || $value === '') return null;
        if (is_bool($value)) return $value;
        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }

    public static function mode(): string
    {
        try {
            $mode = Schema::hasTable('settings') ? Setting::get('commerce_mode') : null;
            if (!$mode && Schema::hasTable('settings')) {
                // Backward compatibility: old installs only had shop_enabled.
                $mode = filter_var(Setting::get('shop_enabled', '1'), FILTER_VALIDATE_BOOLEAN) ? 'direct' : 'catalog';
            }
        } catch (Throwable) { $mode = 'direct'; }
        return array_key_exists($mode, self::MODES) ? $mode : 'direct';
    }

    /** Legacy derivation used only while a capability key was never saved. */
    private static function derivedCapability(string $capability): bool
    {
        return match ($capability) {
            'cart', 'buy' => self::mode() === 'direct' && Modules::enabled('shop'),
            'quote' => self::mode() === 'quote' && Modules::enabled('quotes'),
            'booking' => Modules::enabled('booking'),
            'show_prices', 'prices', 'price' => in_array(self::mode(), ['direct','showcase_price'], true),
            'mini_cart' => self::derivedCapability('cart'),
            'tax' => false,
            'guest_checkout' => true,
            'abandoned_cart' => false,
            'online_payment' => self::mode() === 'direct',
            default => false,
        };
    }

    /**
     * Is a capability on? $name: cart|quote|booking|show_prices|mini_cart|
     * tax|guest_checkout|abandoned_cart|online_payment (aliases buy/prices).
     */
    public static function capability(string $name): bool
    {
        $key = self::CAPABILITY_KEYS[$name] ?? null;
        if ($key === null) return false;
        $explicit = self::boolValue(self::raw($key));
        return $explicit ?? self::derivedCapability($name);
    }

    /** Alias of capability() for readability at call sites. */
    public static function enabled(string $name): bool
    {
        return self::capability($name);
    }

    public static function canBuy(): bool { return self::capability('cart'); }
    public static function canQuote(): bool { return self::capability('quote'); }
    public static function canBook(): bool { return self::capability('booking'); }
    public static function showsPrice(): bool { return self::capability('show_prices'); }
    public static function miniCartEnabled(): bool { return self::capability('mini_cart') && self::canBuy(); }
    public static function guestCheckout(): bool { return self::capability('guest_checkout'); }
    public static function abandonedCartEnabled(): bool { return self::capability('abandoned_cart'); }

    public static function minOrderTotal(): int
    {
        return max(0, (int) (self::raw('commerce_min_order_total') ?? 0));
    }

    public static function buyButtonText(): string
    {
        $text = trim((string) (self::raw('commerce_buy_button_text') ?? ''));
        return $text !== '' ? $text : 'افزودن به سبد خرید';
    }

    public static function quoteButtonText(): string
    {
        // commerce_quote_button_text is the v4 key; quote_button_text is the
        // v3 key already present in site settings / seeded installs.
        foreach (['commerce_quote_button_text', 'quote_button_text'] as $key) {
            $text = trim((string) (self::raw($key) ?? ''));
            if ($text !== '') return $text;
        }
        return 'درخواست استعلام قیمت';
    }

    /** cart|stay|checkout — where the visitor lands after add-to-cart. */
    public static function afterAddToCart(): string
    {
        $value = (string) (self::raw('commerce_after_add_to_cart') ?? 'cart');
        return in_array($value, ['cart','stay','checkout'], true) ? $value : 'cart';
    }

    public static function taxEnabled(): bool { return self::capability('tax'); }

    /** Tax rate in percent, e.g. 10 for 10%. */
    public static function taxRate(): float
    {
        $rate = (float) (self::raw('commerce_tax_rate') ?? 0);
        return max(0.0, min(100.0, $rate));
    }

    /** True when prices already include tax (tax shown, not added). */
    public static function taxIncluded(): bool
    {
        return self::boolValue(self::raw('commerce_tax_included')) ?? false;
    }

    public static function depositPercent(): int
    {
        $value = self::raw('commerce_deposit_percent');
        $percent = $value === null || $value === '' ? 30 : (int) $value;
        return max(1, min(100, $percent));
    }

    public static function installmentCount(): int
    {
        $value = self::raw('commerce_installment_count');
        $count = $value === null || $value === '' ? 4 : (int) $value;
        return max(1, min(36, $count));
    }

    /** Decode a setting that may be JSON, CSV, or already an array. */
    public static function parseList(mixed $value): array
    {
        if (is_array($value)) return array_values($value);
        if (!is_string($value) || trim($value) === '') return [];
        $decoded = json_decode($value, true);
        if (is_array($decoded)) return array_values($decoded);
        return array_values(array_filter(array_map('trim', explode(',', $value)), fn ($v) => $v !== ''));
    }

    /**
     * Enabled payment method keys, in display order. Default (never
     * configured) is ['zibal'] — the v3 behaviour. When online payment was
     * explicitly switched off, zibal is removed even if listed.
     */
    public static function paymentMethods(): array
    {
        $methods = [];
        foreach (self::parseList(self::raw('commerce_payment_methods')) as $method) {
            $method = is_array($method) ? (string) ($method['key'] ?? '') : (string) $method;
            $method = strtolower(trim($method));
            if (in_array($method, self::PAYMENT_METHODS, true) && !in_array($method, $methods, true)) {
                $methods[] = $method;
            }
        }
        if ($methods === []) $methods = ['zibal'];
        if (self::boolValue(self::raw('commerce_online_payment_enabled')) === false) {
            $methods = array_values(array_diff($methods, ['zibal']));
            if ($methods === []) $methods = ['offline'];
        }
        return $methods;
    }

    public static function defaultPaymentMethod(): string
    {
        $methods = self::paymentMethods();
        // commerce_payment_default is the alias written by the settings page.
        $default = strtolower(trim((string) (self::raw('commerce_default_payment_method')
            ?? self::raw('commerce_payment_default') ?? '')));
        return in_array($default, $methods, true) ? $default : $methods[0];
    }

    public static function offlineInstructions(): ?string
    {
        // commerce_offline_instructions is the alias written by the settings page.
        $text = trim((string) (self::raw('commerce_offline_payment_instructions')
            ?? self::raw('commerce_offline_instructions') ?? ''));
        // commerce_offline_account_info (card/account details) is stored
        // encrypted by Setting; append it for the checkout page only.
        $account = trim((string) (self::raw('commerce_offline_account_info') ?? ''));
        $combined = trim($text.($account !== '' ? "\n".$account : ''));
        return $combined !== '' ? $combined : null;
    }

    public static function codInstructions(): ?string
    {
        $text = trim((string) (self::raw('commerce_cod_instructions') ?? ''));
        return $text !== '' ? $text : null;
    }

    /** Default checkout fields (v3 form) used while none are configured. */
    public static function defaultCheckoutFields(): array
    {
        return [
            ['key'=>'customer_name','label'=>'نام و نام خانوادگی','type'=>'text','required'=>true,'enabled'=>true,'options'=>[]],
            ['key'=>'customer_phone','label'=>'شماره تماس','type'=>'tel','required'=>true,'enabled'=>true,'options'=>[]],
            ['key'=>'customer_email','label'=>'ایمیل','type'=>'email','required'=>false,'enabled'=>true,'options'=>[]],
            ['key'=>'company','label'=>'شرکت / سازمان','type'=>'text','required'=>false,'enabled'=>true,'options'=>[]],
            ['key'=>'economic_code','label'=>'کد اقتصادی / شناسه ملی','type'=>'text','required'=>false,'enabled'=>true,'options'=>[]],
            ['key'=>'city','label'=>'شهر','type'=>'text','required'=>false,'enabled'=>true,'options'=>[]],
            ['key'=>'postal_code','label'=>'کد پستی','type'=>'text','required'=>false,'enabled'=>true,'options'=>[]],
            ['key'=>'address','label'=>'نشانی کامل','type'=>'textarea','required'=>true,'enabled'=>true,'options'=>[]],
            ['key'=>'note','label'=>'یادداشت سفارش','type'=>'textarea','required'=>false,'enabled'=>true,'options'=>[]],
        ];
    }

    /**
     * Normalized checkout field definitions from commerce_checkout_fields
     * (JSON array of {key,label,type,required,enabled,options}). Invalid
     * config falls back to the defaults; disabled fields are dropped unless
     * $onlyEnabled is false.
     *
     * @return array<int,array{key:string,label:string,type:string,required:bool,enabled:bool,options:array}>
     */
    public static function checkoutFields(bool $onlyEnabled = true): array
    {
        $raw = self::raw('commerce_checkout_fields');
        $fields = is_array($raw) ? $raw : (is_string($raw) ? json_decode($raw, true) : null);
        if (!is_array($fields) || $fields === []) $fields = self::defaultCheckoutFields();

        $types = ['text','email','tel','number','textarea','select','checkbox','date'];
        $normalized = [];
        $seen = [];
        foreach ($fields as $field) {
            if (!is_array($field)) continue;
            $key = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim((string) ($field['key'] ?? ''))));
            if ($key === '' || isset($seen[$key])) continue;
            $seen[$key] = true;
            $type = strtolower((string) ($field['type'] ?? 'text'));
            $options = [];
            foreach (self::parseList($field['options'] ?? []) as $option) {
                $options[] = is_array($option)
                    ? ['value'=>(string) ($option['value'] ?? $option['label'] ?? ''), 'label'=>(string) ($option['label'] ?? $option['value'] ?? '')]
                    : ['value'=>(string) $option, 'label'=>(string) $option];
            }
            $enabled = self::boolValue($field['enabled'] ?? true) ?? true;
            if ($onlyEnabled && !$enabled) continue;
            $normalized[] = [
                'key' => $key,
                'label' => trim((string) ($field['label'] ?? $key)) ?: $key,
                'type' => in_array($type, $types, true) ? $type : 'text',
                'required' => self::boolValue($field['required'] ?? false) ?? false,
                'enabled' => $enabled,
                'options' => $options,
            ];
        }
        return $normalized !== [] ? $normalized : self::defaultCheckoutFields();
    }

    /**
     * Order statuses: commerce_order_statuses (JSON map, JSON list of
     * {key,label}, or CSV of keys) merged over the built-in defaults so core
     * keys (pending/paid/...) always keep a label.
     *
     * @return array<string,string>
     */
    public static function orderStatuses(): array
    {
        $raw = self::raw('commerce_order_statuses');
        $decoded = is_array($raw) ? $raw : (is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : null);
        $statuses = self::DEFAULT_ORDER_STATUSES;
        if (is_array($decoded)) {
            foreach ($decoded as $key => $value) {
                if (is_array($value)) {
                    $statusKey = (string) ($value['key'] ?? '');
                    $label = (string) ($value['label'] ?? $statusKey);
                } elseif (is_int($key)) {
                    $statusKey = (string) $value;
                    $label = self::DEFAULT_ORDER_STATUSES[$statusKey] ?? $statusKey;
                } else {
                    $statusKey = (string) $key;
                    $label = (string) $value;
                }
                $statusKey = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim($statusKey)));
                if ($statusKey !== '' && $label !== '') $statuses[$statusKey] = $label;
            }
        } elseif (is_string($raw) && trim($raw) !== '') {
            foreach (self::parseList($raw) as $statusKey) {
                $statusKey = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim((string) $statusKey)));
                if ($statusKey !== '') $statuses[$statusKey] = self::DEFAULT_ORDER_STATUSES[$statusKey] ?? $statusKey;
            }
        }
        return $statuses;
    }

    /** All commerce settings in one array, for views / admin summaries. */
    public static function settings(): array
    {
        return [
            'mode' => self::mode(),
            'cart_enabled' => self::canBuy(),
            'quote_enabled' => self::canQuote(),
            'booking_enabled' => self::canBook(),
            'show_prices' => self::showsPrice(),
            'guest_checkout' => self::guestCheckout(),
            'min_order_total' => self::minOrderTotal(),
            'checkout_fields' => self::checkoutFields(),
            'buy_button_text' => self::buyButtonText(),
            'quote_button_text' => self::quoteButtonText(),
            'after_add_to_cart' => self::afterAddToCart(),
            'mini_cart_enabled' => self::miniCartEnabled(),
            'tax_enabled' => self::taxEnabled(),
            'tax_rate' => self::taxRate(),
            'tax_included' => self::taxIncluded(),
            'payment_methods' => self::paymentMethods(),
            'default_payment_method' => self::defaultPaymentMethod(),
            'offline_payment_instructions' => self::offlineInstructions(),
            'cod_instructions' => self::codInstructions(),
            'deposit_percent' => self::depositPercent(),
            'installment_count' => self::installmentCount(),
            'abandoned_cart_enabled' => self::abandonedCartEnabled(),
            'order_statuses' => self::orderStatuses(),
            'tax_label' => trim((string) (self::raw('commerce_tax_label') ?? '')) ?: 'مالیات بر ارزش افزوده',
            'checkout_button_text' => trim((string) (self::raw('commerce_checkout_button_text') ?? '')) ?: 'ثبت سفارش و پرداخت',
            'booking_button_text' => trim((string) (self::raw('commerce_booking_button_text') ?? '')) ?: 'رزرو / درخواست نوبت',
            'installment_instructions' => self::raw('commerce_installment_instructions'),
        ];
    }

    public static function productsLabel(): string
    {
        try { return Setting::get('products_label') ?: 'محصولات'; } catch (Throwable) { return 'محصولات'; }
    }
}
