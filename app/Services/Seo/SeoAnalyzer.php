<?php
namespace App\Services\Seo;
use App\Services\SeoAnalyzer as BaseAnalyzer;
use Illuminate\Database\Eloquent\Model;

/**
 * Fuller on-page SEO / accessibility analyzer (v5).
 *
 * Extends the v4 checks (App\Services\SeoAnalyzer) with: in-body image alt
 * coverage, external links, heading structure (single H1, no skipped
 * levels), a simple Persian readability estimate (average sentence length,
 * share of very long sentences, average word length) and an optional focus
 * keyword check. Returns the same shape as the base analyzer plus
 * `suggestions` (actionable Persian hints for every non-passing check) and
 * `metrics`, so existing panel views keep working if pointed here.
 *
 *   $result = \App\Services\Seo\SeoAnalyzer::analyze($product, 'پمپ صنعتی');
 *   // ['score'=>0..100,'grade'=>...,'checks'=>[...],'suggestions'=>[...]]
 */
class SeoAnalyzer
{
    /**
     * @return array{score:int,grade:string,type:string,title:string,slug:?string,
     *               checks:array<int,array{key:string,label:string,status:string,message:string,points:int,max:int}>,
     *               suggestions:array<int,string>,metrics:array<string,int|float>}
     */
    public static function analyze(Model $model, ?string $focusKeyword = null): array
    {
        $title = trim((string) ($model->meta_title ?: $model->title ?? ''));
        $description = trim((string) ($model->meta_description ?: $model->excerpt ?? ''));
        $slug = (string) ($model->slug ?? '');
        $body = (string) ($model->body ?? $model->description ?? '');
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($body)) ?? '');
        $words = $plain === '' ? [] : (preg_split('/\s+/u', $plain) ?: []);
        $wordCount = count($words);
        $cover = null;
        try {
            $cover = $model->cover;
        } catch (\Throwable) {
        }
        $coverAlt = trim((string) ($cover?->alt ?? ''));
        [$images, $imagesWithAlt] = self::imageAltStats($body);
        [$internalLinks, $externalLinks] = self::linkStats($body);
        $headings = self::headingStats($body);
        $readability = self::readability($plain, $words);

        $checks = [];
        $checks[] = self::lengthCheck('title', 'عنوان سئو', mb_strlen($title), 30, 60, 15,
            'عنوان بین ۳۰ تا ۶۰ نویسه بهترین نمایش را در نتایج جستجو دارد.');
        $checks[] = self::lengthCheck('meta_description', 'توضیحات متا', mb_strlen($description), 120, 160, 15,
            'توضیحات متا بین ۱۲۰ تا ۱۶۰ نویسه و شامل دعوت به اقدام باشد.');
        $checks[] = self::check('slug', 'نامک (slug)',
            $slug !== '' && mb_strlen($slug) <= 75 && preg_match('/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u', $slug) ? 'pass'
                : ($slug !== '' ? 'warn' : 'fail'), 10,
            $slug === '' ? 'نامک خالی است.' : 'نامک کوتاه، خوانا و با خط تیره بین واژه‌ها باشد؛ از اعداد و نشانه‌های اضافی پرهیز کنید.');
        $checks[] = self::check('cover', 'تصویر کاور', $cover ? 'pass' : 'fail', 10,
            $cover ? 'تصویر کاور دارد.' : 'برای اشتراک‌گذاری و نتایج جستجو تصویر کاور بگذارید.');
        $checks[] = self::check('cover_alt', 'متن جایگزین تصویر کاور (alt)',
            !$cover ? 'fail' : ($coverAlt !== '' ? 'pass' : 'warn'), 10,
            $coverAlt !== '' ? 'متن جایگزین دارد.' : 'برای دسترس‌پذیری و سئوی تصویر، alt توصیفی (نه نام فایل) بنویسید.');
        $checks[] = self::check('image_alt', 'متن جایگزین تصاویر متن',
            $images === 0 ? 'pass' : ($imagesWithAlt === $images ? 'pass' : ($imagesWithAlt > 0 ? 'warn' : 'fail')), 10,
            $images === 0 ? 'تصویری در متن نیست.' : "{$imagesWithAlt} از {$images} تصویر متن alt دارند؛ برای همه تصاویر معنادار alt بنویسید (تصویر تزئینی alt خالی).");
        $checks[] = self::check('internal_links', 'لینک داخلی',
            $internalLinks >= 2 ? 'pass' : ($internalLinks === 1 ? 'warn' : 'fail'), 10,
            $internalLinks > 0 ? "{$internalLinks} لینک داخلی دارد." : 'به برگه/مقاله/محصول مرتبط با متن لنگر توصیفی لینک داخلی بدهید.');
        $checks[] = self::check('external_links', 'لینک خارجی معتبر',
            $externalLinks >= 1 ? 'pass' : 'warn', 5,
            $externalLinks > 0 ? "{$externalLinks} لینک خارجی دارد." : 'در صورت نیاز به منبع معتبر خارجی لینک بدهید (rel="noopener" برای تب جدید).');
        $checks[] = self::check('headings', 'ساختار هدینگ‌ها',
            $headings['status'], 5, $headings['message']);
        $checks[] = self::check('content_length', 'طول محتوا',
            $wordCount >= 300 ? 'pass' : ($wordCount >= 100 ? 'warn' : 'fail'), 5,
            "{$wordCount} واژه؛ محتوای کامل‌تر (۳۰۰+ واژه) شانس رتبه بهتری دارد.");
        $checks[] = self::check('readability', 'خوانایی متن فارسی',
            $readability['status'], 5, $readability['message']);

        $keyword = trim((string) $focusKeyword);
        if ($keyword !== '') {
            $inTitle = mb_stripos($title, $keyword) !== false;
            $inSlug = mb_stripos(str_replace('-', ' ', $slug), $keyword) !== false;
            $inBody = mb_stripos($plain, $keyword) !== false;
            $hits = (int) $inTitle + (int) $inSlug + (int) $inBody;
            $checks[] = self::check('focus_keyword', 'کلیدواژه کانونی',
                $hits >= 2 ? 'pass' : ($hits === 1 ? 'warn' : 'fail'), 0,
                "«{$keyword}» در ".($hits ? 'برخی بخش‌ها' : 'هیچ بخشی').' آمده است؛ در عنوان و ابتدای متن به‌صورت طبیعی بیاید، بدون تکرار افراطی.');
        }

        $max = array_sum(array_column($checks, 'max'));
        $points = array_sum(array_column($checks, 'points'));
        $score = $max > 0 ? (int) round($points / $max * 100) : 0;

        return [
            'score' => $score,
            'grade' => $score >= 80 ? 'خوب' : ($score >= 55 ? 'متوسط' : 'نیازمند بهبود'),
            'type' => self::typeOf($model),
            'title' => (string) ($model->title ?? ''),
            'slug' => $slug ?: null,
            'checks' => $checks,
            'suggestions' => array_values(array_map(
                fn (array $c) => $c['label'].': '.$c['message'],
                array_filter($checks, fn (array $c) => $c['status'] !== 'pass'),
            )),
            'metrics' => [
                'words' => $wordCount,
                'images' => $images,
                'images_with_alt' => $imagesWithAlt,
                'internal_links' => $internalLinks,
                'external_links' => $externalLinks,
                'headings' => $headings['total'],
                'avg_sentence_words' => $readability['avg_sentence_words'],
                'long_sentence_percent' => $readability['long_sentence_percent'],
            ],
        ];
    }

    /** Analyze many published records (delegates listing to the base analyzer). */
    public static function analyzeMany(string $type = 'all', int $limit = 50, string $search = ''): array
    {
        return BaseAnalyzer::analyzeMany($type, $limit, $search);
    }

    public static function summary(array $rows): array
    {
        return BaseAnalyzer::summary($rows);
    }

    /** @return array{0:int,1:int} [images, images with non-empty alt] */
    private static function imageAltStats(string $html): array
    {
        if (!preg_match_all('/<img\b[^>]*>/i', $html, $tags)) return [0, 0];
        $withAlt = 0;
        foreach ($tags[0] as $tag) {
            if (preg_match('/\balt\s*=\s*["\']([^"\']+)["\']/i', $tag, $m) && trim($m[1]) !== '') {
                $withAlt++;
            }
        }
        return [count($tags[0]), $withAlt];
    }

    /** @return array{0:int,1:int} [internal, external] */
    private static function linkStats(string $html): array
    {
        if (!preg_match_all('/href\s*=\s*["\']([^"\']+)["\']/i', $html, $m)) return [0, 0];
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        $internal = 0;
        $external = 0;
        foreach ($m[1] as $href) {
            $href = trim($href);
            if ($href === '' || str_starts_with($href, '#')
                || preg_match('/^(mailto:|tel:|javascript:)/i', $href)) {
                continue;
            }
            if (str_starts_with($href, '/') && !str_starts_with($href, '//')) {
                $internal++;
            } elseif ($host && parse_url($href, PHP_URL_HOST) === $host) {
                $internal++;
            } elseif (preg_match('#^https?://#i', $href) || str_starts_with($href, '//')) {
                $external++;
            }
        }
        return [$internal, $external];
    }

    /** @return array{total:int,status:string,message:string} */
    private static function headingStats(string $html): array
    {
        preg_match_all('/<h([1-6])[\s>]/i', $html, $m);
        $levels = array_map('intval', $m[1] ?? []);
        $total = count($levels);
        $h1 = count(array_filter($levels, fn (int $l) => $l === 1));
        $skipped = false;
        $previous = 1; // Page title is the H1; body should start at H2.
        foreach ($levels as $level) {
            if ($level > $previous + 1) $skipped = true;
            $previous = $level;
        }
        if ($h1 > 1) {
            return ['total' => $total, 'status' => 'warn',
                'message' => "{$h1} هدینگ H1 در متن هست؛ عنوان برگه خودش H1 است، در متن از H2 شروع کنید."];
        }
        if ($skipped) {
            return ['total' => $total, 'status' => 'warn',
                'message' => 'ترتیب هدینگ‌ها پرش دارد (مثلاً H2 به H4)؛ سطح‌ها را پشت‌سرهم به کار ببرید تا ناوبری صفحه‌خوان درست باشد.'];
        }
        if ($total === 0) {
            return ['total' => 0, 'status' => 'warn',
                'message' => 'زیرعنوانی (H2/H3) نیست؛ متن را با زیرعنوان بخش‌بندی کنید.'];
        }
        return ['total' => $total, 'status' => 'pass',
            'message' => "{$total} هدینگ با ترتیب درست دارد."];
    }

    /**
     * Simple Persian readability: short sentences read easier.
     * Pass: average <= 20 words/sentence and < 25% very long (>30 words).
     *
     * @param array<int,string> $words
     * @return array{status:string,message:string,avg_sentence_words:float,long_sentence_percent:int}
     */
    private static function readability(string $plain, array $words): array
    {
        if ($plain === '' || count($words) < 30) {
            return ['status' => 'warn', 'avg_sentence_words' => 0.0, 'long_sentence_percent' => 0,
                'message' => 'متن برای سنجش خوانایی کوتاه است؛ جمله‌های کوتاه و پاراگراف‌های جدا بنویسید.'];
        }
        $sentences = array_values(array_filter(
            array_map('trim', preg_split('/[.!؟?؛\n]+/u', $plain) ?: []),
            fn (string $s) => $s !== '',
        ));
        $sentenceCount = max(1, count($sentences));
        $avg = count($words) / $sentenceCount;
        $long = 0;
        foreach ($sentences as $sentence) {
            if (count(preg_split('/\s+/u', $sentence) ?: []) > 30) $long++;
        }
        $longPercent = (int) round($long / $sentenceCount * 100);
        $status = ($avg <= 20 && $longPercent < 25) ? 'pass' : (($avg <= 28 && $longPercent < 50) ? 'warn' : 'fail');
        return [
            'status' => $status,
            'avg_sentence_words' => round($avg, 1),
            'long_sentence_percent' => $longPercent,
            'message' => 'میانگین '.number_format($avg, 1).' واژه در هر جمله و '.$longPercent.'٪ جمله‌های خیلی بلند؛ '
                .($status === 'pass' ? 'خوانایی مناسب است.' : 'جمله‌های بلند را بشکنید و از واژه‌های ساده‌تر استفاده کنید.'),
        ];
    }

    private static function typeOf(Model $model): string
    {
        return match (class_basename($model)) {
            'Article' => 'article', 'Product' => 'product',
            'Page' => 'page', 'ContentEntry' => 'content',
            default => \Illuminate\Support\Str::snake(class_basename($model)),
        };
    }

    private static function lengthCheck(string $key, string $label, int $length, int $min, int $max, int $points, string $hint): array
    {
        $status = ($length >= $min && $length <= $max) ? 'pass' : ($length > 0 ? 'warn' : 'fail');
        return self::check($key, $label, $status, $points,
            $length === 0 ? $label.' خالی است. '.$hint : "{$length} نویسه. ".($status === 'pass' ? 'در بازه مناسب است.' : $hint));
    }

    private static function check(string $key, string $label, string $status, int $max, string $message): array
    {
        return [
            'key' => $key, 'label' => $label, 'status' => $status, 'message' => $message,
            'points' => $status === 'pass' ? $max : ($status === 'warn' ? intdiv($max, 2) : 0),
            'max' => $max,
        ];
    }
}
