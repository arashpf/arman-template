<?php
namespace App\Services;
use App\Models\Article;
use App\Models\ContentEntry;
use App\Models\Page;
use App\Models\Product;
use App\Support\I18n;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
/**
 * Lightweight on-page SEO / accessibility analyzer for article, product,
 * page and content-entry records. Score 0-100 from weighted checks:
 * title, meta description, slug, cover image, image alt, internal links,
 * content length and sub-headings. Pure reads — never mutates content.
 */
class SeoAnalyzer
{
    /**
     * @return array{score:int,grade:string,type:string,title:string,slug:?string,
     *               checks:array<int,array{key:string,label:string,status:string,message:string,points:int,max:int}>}
     */
    public static function analyze(Model $model): array
    {
        $title = trim((string) ($model->meta_title ?: $model->title ?? ''));
        $description = trim((string) ($model->meta_description ?: $model->excerpt ?? ''));
        $slug = (string) ($model->slug ?? '');
        $body = (string) ($model->body ?? $model->description ?? '');
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($body)));
        $words = $plain === '' ? 0 : count(preg_split('/\s+/u', $plain));
        $cover = null;
        try { $cover = $model->cover; } catch (\Throwable) {}
        $alt = trim((string) ($cover?->alt ?? ''));
        $internalLinks = self::countInternalLinks($body);
        $headings = preg_match_all('/<h[23][\s>]/i', $body);

        $checks = [];
        $checks[] = self::lengthCheck('title', 'عنوان سئو', mb_strlen($title), 30, 60, 20,
            'عنوان بین ۳۰ تا ۶۰ نویسه بهترین نمایش را در نتایج جستجو دارد.');
        $checks[] = self::lengthCheck('meta_description', 'توضیحات متا', mb_strlen($description), 120, 160, 20,
            'توضیحات متا بین ۱۲۰ تا ۱۶۰ نویسه بنویسید.');
        $checks[] = self::check('slug', 'نامک (slug)',
            $slug !== '' && mb_strlen($slug) <= 75 && preg_match('/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u', $slug) ? 'pass'
                : ($slug !== '' ? 'warn' : 'fail'), 10,
            $slug === '' ? 'نامک خالی است.' : 'نامک کوتاه و خوانا با خط تیره بین واژه‌ها باشد.');
        $checks[] = self::check('cover', 'تصویر کاور', $cover ? 'pass' : 'fail', 15,
            $cover ? 'تصویر کاور دارد.' : 'برای اشتراک‌گذاری و نتایج جستجو تصویر کاور بگذارید.');
        $checks[] = self::check('alt', 'متن جایگزین تصویر (alt)',
            !$cover ? 'fail' : ($alt !== '' ? 'pass' : 'warn'), 10,
            $alt !== '' ? 'متن جایگزین دارد.' : 'برای دسترس‌پذیری و سئوی تصویر، alt توصیفی بنویسید.');
        $checks[] = self::check('internal_links', 'لینک داخلی',
            $internalLinks >= 2 ? 'pass' : ($internalLinks === 1 ? 'warn' : 'fail'), 10,
            $internalLinks > 0 ? "{$internalLinks} لینک داخلی دارد." : 'به برگه/مقاله/محصول مرتبط لینک داخلی بدهید.');
        $checks[] = self::check('content_length', 'طول محتوا',
            $words >= 300 ? 'pass' : ($words >= 100 ? 'warn' : 'fail'), 10,
            "{$words} واژه؛ محتوای کامل‌تر (۳۰۰+ واژه) شانس رتبه بهتری دارد.");
        $checks[] = self::check('headings', 'زیرعنوان‌ها (H2/H3)',
            $headings >= 1 ? 'pass' : ($words >= 300 ? 'warn' : 'pass'), 5,
            $headings >= 1 ? "{$headings} زیرعنوان دارد." : 'متن بلند را با زیرعنوان بخش‌بندی کنید.');

        $score = array_sum(array_column($checks, 'points'));
        return [
            'score' => $score,
            'grade' => $score >= 80 ? 'خوب' : ($score >= 55 ? 'متوسط' : 'نیازمند بهبود'),
            'type' => self::typeOf($model),
            'title' => (string) ($model->title ?? ''),
            'slug' => $slug ?: null,
            'checks' => $checks,
        ];
    }

    /** Analyze published records of one type (or all), worst first. */
    public static function analyzeMany(string $type = 'all', int $limit = 50, string $search = ''): array
    {
        $map = [
            'article' => Article::class, 'product' => Product::class,
            'page' => Page::class, 'content' => ContentEntry::class,
        ];
        $types = $type === 'all' ? array_keys($map) : array_intersect([$type], array_keys($map));
        $rows = [];
        foreach ($types as $key) {
            $class = $map[$key];
            $query = $class::query()->with('cover');
            if (method_exists($class, 'scopePublished')) $query->published();
            if ($search !== '') $query->where('title', 'like', '%'.$search.'%');
            foreach ($query->limit($limit)->get() as $model) {
                $rows[] = self::analyze($model) + ['id' => $model->id];
            }
        }
        usort($rows, fn ($a, $b) => $a['score'] <=> $b['score']);
        return $rows;
    }

    public static function summary(array $rows): array
    {
        $count = count($rows);
        return [
            'count' => $count,
            'average' => $count ? (int) round(array_sum(array_column($rows, 'score')) / $count) : 0,
            'good' => count(array_filter($rows, fn ($r) => $r['score'] >= 80)),
            'weak' => count(array_filter($rows, fn ($r) => $r['score'] < 55)),
        ];
    }

    /** hreflang alternates for a record URL (delegates to I18n). */
    public static function hreflang(Model $model, string $url): array
    {
        $locales = method_exists($model, 'availableLocales') ? $model->availableLocales() : I18n::LOCALES;
        return I18n::hreflangUrls($url, $locales);
    }

    private static function typeOf(Model $model): string
    {
        return match (true) {
            $model instanceof Article => 'article',
            $model instanceof Product => 'product',
            $model instanceof Page => 'page',
            $model instanceof ContentEntry => 'content',
            default => Str::snake(class_basename($model)),
        };
    }

    private static function countInternalLinks(string $html): int
    {
        if (!preg_match_all('/href\s*=\s*["\']([^"\']+)["\']/i', $html, $m)) return 0;
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        $count = 0;
        foreach ($m[1] as $href) {
            if (str_starts_with($href, '/') && !str_starts_with($href, '//')) $count++;
            elseif ($host && parse_url($href, PHP_URL_HOST) === $host) $count++;
        }
        return $count;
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
