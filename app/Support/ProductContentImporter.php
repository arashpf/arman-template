<?php
namespace App\Support;

use App\Models\Product;
use App\Models\Site;

/**
 * fix50: import rich product content (excerpt, description HTML, specs,
 * SEO meta) from a JSON pack, updating existing products by slug for ONE
 * site only. Never creates products, never touches price/stock/cover.
 *
 * JSON shape:
 * {
 *   "site_domain": "example.com",           // optional guard
 *   "products": [
 *     {"slug": "...", "excerpt": "...", "description": "<p>...</p>",
 *      "specs": [{"label": "...", "value": "..."}],
 *      "meta_title": "...", "meta_description": "..."}
 *   ]
 * }
 * A plain top-level array of product objects is also accepted.
 */
class ProductContentImporter
{
    /** Field limits mirroring ProductResource form validation. */
    private const LIMITS = [
        'excerpt' => 500,
        'meta_title' => 190,
        'meta_description' => 320,
    ];

    /**
     * @return array{updated:int, skipped:int, errors:string[], lines:string[]}
     */
    public static function import(array $payload, Site $site, bool $dryRun = false): array
    {
        $rows = $payload['products'] ?? $payload;
        if (!is_array($rows)) {
            return ['updated' => 0, 'skipped' => 0,
                'errors' => ['ساختار JSON معتبر نیست؛ کلید products باید آرایه باشد.'], 'lines' => []];
        }

        // Optional domain guard: refuse to apply a pack to the wrong site.
        $guard = trim((string) ($payload['site_domain'] ?? ''));
        if ($guard !== '' && $site->domain && strcasecmp($guard, (string) $site->domain) !== 0) {
            return ['updated' => 0, 'skipped' => count($rows),
                'errors' => ["دامنه فایل ({$guard}) با دامنه سایت انتخاب‌شده ({$site->domain}) یکی نیست؛ چیزی اعمال نشد."],
                'lines' => []];
        }

        $updated = 0; $skipped = 0; $errors = []; $lines = [];
        $seen = [];

        foreach ($rows as $i => $row) {
            $n = $i + 1;
            if (!is_array($row) || trim((string) ($row['slug'] ?? '')) === '') {
                $skipped++; $errors[] = "ردیف {$n}: نامک (slug) ندارد."; continue;
            }
            $slug = trim((string) $row['slug']);
            if (isset($seen[$slug])) {
                $skipped++; $errors[] = "ردیف {$n}: نامک «{$slug}» تکراری است."; continue;
            }
            $seen[$slug] = true;

            [$data, $rowErrors] = self::sanitizeRow($row);
            if ($rowErrors !== []) {
                $skipped++;
                foreach ($rowErrors as $e) $errors[] = "ردیف {$n} ({$slug}): {$e}";
                continue;
            }
            if ($data === []) {
                $skipped++; $errors[] = "ردیف {$n} ({$slug}): هیچ فیلد محتوایی ندارد."; continue;
            }

            $product = Product::withoutGlobalScope('site')
                ->where('slug', $slug)
                ->where(function ($q) use ($site) {
                    $q->where('site_id', $site->id);
                    if ($site->is_primary) $q->orWhereNull('site_id');
                })
                ->first();

            if (!$product) {
                $skipped++;
                $errors[] = "ردیف {$n} ({$slug}): محصولی با این نامک در سایت «{$site->name}» پیدا نشد.";
                continue;
            }

            if (!$dryRun) {
                $product->fill($data)->save();
            }
            $updated++;
            $lines[] = ($dryRun ? 'قابل به‌روزرسانی: ' : 'به‌روز شد: ').$product->title." ({$slug})";
        }

        return ['updated' => $updated, 'skipped' => $skipped, 'errors' => $errors, 'lines' => $lines];
    }

    /** Resolve --site value (id or domain) or fall back to the only site. */
    public static function resolveSite(?string $value): ?Site
    {
        $value = trim((string) $value);
        if ($value !== '') {
            return is_numeric($value)
                ? Site::find((int) $value)
                : Site::where('domain', $value)->first();
        }
        if (CurrentSite::get()) return CurrentSite::get();
        return Site::count() === 1 ? Site::first() : null;
    }

    /** @return array{0:array,1:string[]} */
    private static function sanitizeRow(array $row): array
    {
        $data = []; $errors = [];

        foreach (self::LIMITS as $field => $max) {
            if (!array_key_exists($field, $row) || $row[$field] === null) continue;
            $value = trim((string) $row[$field]);
            if (mb_strlen($value) > $max) {
                $errors[] = "فیلد {$field} از {$max} نویسه بلندتر است.";
                continue;
            }
            $data[$field] = $value === '' ? null : $value;
        }

        if (array_key_exists('description', $row) && $row['description'] !== null) {
            $html = HtmlSanitizer::clean((string) $row['description']);
            $data['description'] = trim(strip_tags($html)) === '' ? null : $html;
        }

        if (array_key_exists('specs', $row) && $row['specs'] !== null) {
            if (!is_array($row['specs'])) {
                $errors[] = 'فیلد specs باید آرایه باشد.';
            } else {
                $specs = [];
                foreach ($row['specs'] as $spec) {
                    $label = trim((string) ($spec['label'] ?? ''));
                    $value = trim((string) ($spec['value'] ?? ''));
                    if ($label === '' || $value === '') continue;
                    if (mb_strlen($label) > 120 || mb_strlen($value) > 255) {
                        $errors[] = 'یکی از مشخصات فنی از حد مجاز بلندتر است.';
                        continue;
                    }
                    $specs[] = ['label' => $label, 'value' => $value];
                }
                $data['specs'] = $specs;
            }
        }

        return [$data, $errors];
    }
}
