<?php
namespace App\Services\Ai;

use App\Models\AiDraft;
use App\Models\Setting;
use App\Support\CurrentSite;
use App\Services\Security\OutboundUrlGuard;
use App\Support\GrowthModules;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Optional AI content assistant — OFF by default.
 *
 * Safety contract:
 * - If the module/setting is off or no API key is stored, generate() throws
 *   before any HTTP request is made. Nothing is sent anywhere.
 * - The API key is stored encrypted (Crypt) in settings under
 *   ai_api_key_encrypted and is never rendered back into a form.
 * - Output is saved ONLY as an ai_drafts row in "pending" state; a human
 *   must approve/apply it in the panel. There is no auto-publish path.
 * - Talks to any OpenAI-compatible /chat/completions endpoint (configurable
 *   base URL + model) through Laravel's Http client.
 */
class ContentAssistant
{
    public const TYPES = AiDraft::TYPES;

    public static function enabled(): bool
    {
        return GrowthModules::enabled('ai_assistant')
            && filter_var(Setting::get('ai_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
    }

    public static function hasApiKey(): bool
    {
        return filled(Setting::get('ai_api_key_encrypted'));
    }

    public static function storeApiKey(?string $plainKey): void
    {
        if (filled($plainKey)) {
            Setting::set('ai_api_key_encrypted', Crypt::encryptString(trim($plainKey)), 'ai');
        }
    }

    private static function apiKey(): ?string
    {
        $stored = Setting::get('ai_api_key_encrypted');
        if (!filled($stored)) return null;
        try {
            return Crypt::decryptString((string) $stored);
        } catch (Throwable) {
            return null; // APP_KEY rotated / corrupt value: behave as "no key"
        }
    }

    public static function endpoint(): string
    {
        $base = rtrim((string) (Setting::get('ai_base_url') ?: 'https://api.openai.com/v1'), '/');
        return $base.'/chat/completions';
    }

    public static function model(): string
    {
        return (string) (Setting::get('ai_model') ?: 'gpt-4o-mini');
    }

    /**
     * Generate a draft and store it as pending human review.
     *
     * @param string $type article|product_description|seo_meta
     * @param string $topic what to write about (title/keywords/product facts)
     * @param array  $context optional extra facts the model must stick to
     */
    public static function generate(string $type, string $topic, array $context = [], ?int $userId = null): AiDraft
    {
        if (!self::enabled()) {
            throw new RuntimeException('دستیار هوش مصنوعی خاموش است؛ هیچ درخواستی ارسال نشد.');
        }
        $key = self::apiKey();
        if (!$key) {
            throw new RuntimeException('کلید API هوش مصنوعی تنظیم نشده است؛ هیچ درخواستی ارسال نشد.');
        }
        if (!array_key_exists($type, self::TYPES)) {
            throw new RuntimeException('نوع پیش‌نویس نامعتبر است.');
        }
        if (!Schema::hasTable('ai_drafts')) {
            throw new RuntimeException('جدول پیش‌نویس‌های هوش مصنوعی هنوز ساخته نشده است (مایگریشن را اجرا کنید).');
        }

        $guard = OutboundUrlGuard::aiEndpoint(self::endpoint());
        if (!($guard['ok'] ?? false)) {
            throw new RuntimeException('نشانی ارائه‌دهنده هوش مصنوعی مجاز نیست: '.($guard['reason'] ?? 'SSRF guard'));
        }
        $prompt = self::buildPrompt($type, $topic, $context);
        $response = Http::withToken($key)
            ->timeout(60)
            ->withoutRedirecting()
            ->withOptions(['curl' => [CURLOPT_RESOLVE => $guard['curl_resolve'] ?? []]])
            ->acceptJson()
            ->post(self::endpoint(), [
                'model' => self::model(),
                'messages' => [
                    ['role' => 'system', 'content' => 'تو یک نویسنده محتوای فارسی حرفه‌ای هستی. فقط بر اساس اطلاعاتی که کاربر داده بنویس و چیزی از خودت نساز. خروجی را دقیقاً در قالب JSON خواسته‌شده بده.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => 0.7,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('پاسخ ارائه‌دهنده هوش مصنوعی ناموفق بود (HTTP '.$response->status().').');
        }
        $content = (string) data_get($response->json(), 'choices.0.message.content', '');
        $parsed = self::parseJson($content);

        return AiDraft::create([
            'site_id' => CurrentSite::id(),
            'type' => $type,
            'title' => $parsed['title'] ?? mb_substr($topic, 0, 190),
            'body' => $parsed['body'] ?? trim($content),
            'meta_title' => $parsed['meta_title'] ?? null,
            'meta_description' => $parsed['meta_description'] ?? null,
            'prompt' => $prompt,
            'model' => self::model(),
            'status' => 'pending', // human approval required, always
            'created_by' => $userId,
        ]);
    }

    private static function buildPrompt(string $type, string $topic, array $context): string
    {
        $facts = '';
        foreach ($context as $k => $v) {
            if (is_scalar($v) && filled($v)) $facts .= "- {$k}: {$v}\n";
        }
        $instruction = match ($type) {
            'article' => 'یک پیش‌نویس مقاله فارسی با تیترهای فرعی (##) بنویس؛ حدود ۶۰۰ تا ۹۰۰ کلمه.',
            'product_description' => 'توضیح محصول فارسی، دقیق و بدون ادعای اثبات‌نشده بنویس؛ ویژگی‌ها را بولت‌وار هم بیاور.',
            'seo_meta' => 'فقط متای سئو بساز: meta_title حداکثر ۶۰ نویسه و meta_description حداکثر ۱۵۵ نویسه.',
            default => '',
        };
        return $instruction."\nموضوع: {$topic}\n"
            .($facts ? "اطلاعات قطعی (فقط از همین‌ها استفاده کن):\n{$facts}" : '')
            ."\nخروجی فقط یک JSON معتبر با کلیدهای title, body, meta_title, meta_description باشد (بدون توضیح اضافه).";
    }

    /** Tolerant JSON extraction (models sometimes wrap output in fences). */
    private static function parseJson(string $content): array
    {
        $content = trim($content);
        if (preg_match('/\{.*\}/s', $content, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded)) {
                return array_filter([
                    'title' => isset($decoded['title']) ? mb_substr((string) $decoded['title'], 0, 250) : null,
                    'body' => isset($decoded['body']) ? (string) $decoded['body'] : null,
                    'meta_title' => isset($decoded['meta_title']) ? mb_substr((string) $decoded['meta_title'], 0, 250) : null,
                    'meta_description' => isset($decoded['meta_description']) ? mb_substr((string) $decoded['meta_description'], 0, 500) : null,
                ], fn ($v) => filled($v));
            }
        }
        return [];
    }
}
