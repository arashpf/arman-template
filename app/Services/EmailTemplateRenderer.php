<?php
namespace App\Services;
use App\Models\EmailTemplate;
use App\Support\CurrentSite;
use App\Support\I18n;
use Illuminate\Support\Facades\Schema;
use Throwable;
/**
 * Editable email templates with safe {{ variable }} substitution.
 * Lookup order: active DB row for the current site -> DB row with no site
 * -> built-in default below. Variable values are HTML-escaped in the body
 * and CRLF-stripped in the subject (header-injection guard); unknown
 * variables render as empty strings, never as raw placeholders.
 *
 *   ['subject' => ..., 'body' => ...] = EmailTemplateRenderer::render('order_paid', [
 *       'customer_name' => ..., 'order_number' => ..., 'total' => ...,
 *   ]);
 */
class EmailTemplateRenderer
{
    public static function defaults(): array
    {
        return [
            'order_paid' => [
                'subject' => 'سفارش {{ order_number }} پرداخت شد',
                'body' => "سلام {{ customer_name }} عزیز،\nپرداخت سفارش {{ order_number }} به مبلغ {{ total }} با موفقیت ثبت شد.\nوضعیت سفارش از صفحه «سفارش‌های من» قابل پیگیری است.\n{{ site_name }}",
                'variables' => ['customer_name', 'order_number', 'total', 'site_name'],
            ],
            'quote_received' => [
                'subject' => 'استعلام شما برای {{ product_title }} دریافت شد',
                'body' => "سلام {{ customer_name }} عزیز،\nاستعلام قیمت «{{ product_title }}» دریافت شد و کارشناسان فروش به‌زودی با شما تماس می‌گیرند.\n{{ site_name }}",
                'variables' => ['customer_name', 'product_title', 'site_name'],
            ],
            'booking_received' => [
                'subject' => 'درخواست رزرو شما دریافت شد',
                'body' => "سلام {{ customer_name }} عزیز،\nدرخواست رزرو {{ service }} برای {{ preferred_date }} دریافت شد؛ پس از بررسی، نتیجه اعلام می‌شود.\n{{ site_name }}",
                'variables' => ['customer_name', 'service', 'preferred_date', 'site_name'],
            ],
            'lead_created' => [
                'subject' => 'لید جدید: {{ lead_name }} ({{ lead_source }})',
                'body' => "لید جدیدی در سایت ثبت شد.\nنام: {{ lead_name }}\nتلفن: {{ lead_phone }}\nایمیل: {{ lead_email }}\nمنبع: {{ lead_source }}\nپیام: {{ lead_message }}",
                'variables' => ['lead_name', 'lead_phone', 'lead_email', 'lead_source', 'lead_message'],
            ],
        ];
    }

    /** @return array{subject:string,body:string,key:string,locale:string,source:string} */
    public static function render(string $key, array $variables = [], ?string $locale = null, ?int $siteId = null): array
    {
        $locale = I18n::normalize($locale);
        $template = self::lookup($key, $locale, $siteId ?? CurrentSite::id());
        $source = 'database';
        if (!$template) {
            $template = self::defaults()[$key] ?? [
                'subject' => '{{ site_name }}',
                'body' => '{{ message }}',
                'variables' => ['site_name', 'message'],
            ];
            $source = 'default';
        }
        return [
            'subject' => self::substitute((string) $template['subject'], $variables, subject: true),
            'body' => self::substitute((string) $template['body'], $variables),
            'key' => $key, 'locale' => $locale, 'source' => $source,
        ];
    }

    private static function lookup(string $key, string $locale, ?int $siteId): ?array
    {
        try {
            if (!Schema::hasTable('email_templates')) return null;
            $row = EmailTemplate::withoutGlobalScopes()->active()
                ->where('key', $key)->where('locale', $locale)
                ->where(fn ($q) => $siteId
                    ? $q->where('site_id', $siteId)->orWhereNull('site_id')
                    : $q->whereNull('site_id'))
                ->orderByRaw('site_id is null') // site-specific row first
                ->first();
            return $row ? ['subject' => $row->subject, 'body' => $row->body] : null;
        } catch (Throwable) {
            return null;
        }
    }

    public static function substitute(string $text, array $variables, bool $subject = false): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/',
            function (array $m) use ($variables, $subject): string {
                $value = $variables[$m[1]] ?? '';
                $value = is_scalar($value) ? (string) $value : '';
                if ($subject) return trim(str_replace(["\r", "\n"], ' ', strip_tags($value)));
                return e($value);
            },
            $text
        );
    }

    /** Variable names used in a template text, e.g. for the panel helper. */
    public static function extractVariables(string $text): array
    {
        preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', $text, $m);
        return array_values(array_unique($m[1] ?? []));
    }
}
