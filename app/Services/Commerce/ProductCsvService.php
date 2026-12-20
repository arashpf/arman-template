<?php
namespace App\Services\Commerce;
use App\Models\Category;
use App\Models\Product;
use App\Support\CurrentSite;
use App\Support\Slugger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Product / inventory CSV import-export (v5), admin-only at the controller
 * and panel layer. Import validates every row, collects per-row errors and
 * never partially writes a bad row; valid rows are applied in one
 * transaction. Existing products are matched by SKU first, then slug
 * (within the site). Persian digits and thousand separators are accepted
 * in numeric cells; headers may be English or Persian.
 *
 * Product columns: sku,title,slug,price,sale_price,stock,manage_stock,
 *                  is_published,category,excerpt
 * Inventory columns: sku,stock,price,sale_price   (sku required)
 */
class ProductCsvService
{
    public const MAX_ROWS = 5000;

    private const HEADER_ALIASES = [
        'sku' => 'sku', 'کد' => 'sku', 'کد کالا' => 'sku',
        'title' => 'title', 'name' => 'title', 'عنوان' => 'title', 'نام' => 'title', 'نام محصول' => 'title',
        'slug' => 'slug', 'نامک' => 'slug',
        'price' => 'price', 'قیمت' => 'price',
        'sale_price' => 'sale_price', 'قیمت فروش ویژه' => 'sale_price', 'قیمت تخفیف' => 'sale_price',
        'stock' => 'stock', 'موجودی' => 'stock',
        'manage_stock' => 'manage_stock', 'مدیریت موجودی' => 'manage_stock',
        'is_published' => 'is_published', 'published' => 'is_published', 'منتشرشده' => 'is_published', 'انتشار' => 'is_published',
        'category' => 'category', 'category_slug' => 'category', 'دسته' => 'category', 'دسته‌بندی' => 'category',
        'excerpt' => 'excerpt', 'خلاصه' => 'excerpt',
    ];

    public const EXPORT_HEADERS = [
        'sku', 'title', 'slug', 'price', 'sale_price', 'stock',
        'manage_stock', 'is_published', 'category', 'excerpt',
    ];

    /** Stream export rows (chunked) into an open file handle. */
    public static function exportTo($handle, ?int $siteId = null): int
    {
        fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Persian correctly
        fputcsv($handle, self::EXPORT_HEADERS);
        $count = 0;
        Product::query()->with('category')
            ->when($siteId !== null, fn ($q) => $q->where('site_id', $siteId))
            ->orderBy('id')
            ->chunk(500, function ($products) use ($handle, &$count): void {
                foreach ($products as $product) {
                    fputcsv($handle, array_map(self::csvSafe(...), [
                        $product->sku, $product->title, $product->slug,
                        $product->price, $product->sale_price, $product->stock,
                        $product->manage_stock ? 1 : 0, $product->is_published ? 1 : 0,
                        $product->category?->slug, $product->excerpt,
                    ]));
                    $count++;
                }
            });
        return $count;
    }

    /**
     * Import products from an uploaded CSV file path.
     * @return array{created:int,updated:int,skipped:int,errors:array<int,string>}
     */
    public static function importProducts(string $path, ?int $siteId = null, bool $dryRun = false): array
    {
        [$rows, $errors] = self::readRows($path);
        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => $errors];
        $siteId = $siteId ?? CurrentSite::id();
        $valid = [];

        foreach ($rows as $line => $row) {
            $rowErrors = [];
            $title = trim((string) ($row['title'] ?? ''));
            $sku = trim((string) ($row['sku'] ?? '')) ?: null;
            $slug = trim((string) ($row['slug'] ?? '')) ?: null;
            $existing = self::findExisting($sku, $slug, $siteId);
            if (!$existing && $title === '') {
                $rowErrors[] = 'عنوان برای محصول جدید الزامی است.';
            }
            $data = ['sku' => $sku];
            if ($title !== '') $data['title'] = mb_substr($title, 0, 255);
            foreach (['price', 'sale_price', 'stock'] as $field) {
                if (isset($row[$field]) && trim((string) $row[$field]) !== '') {
                    $number = self::parseNonNegativeInt($row[$field]);
                    if ($number === null) {
                        $rowErrors[] = "مقدار «{$field}» باید عدد صحیح نامنفی باشد.";
                    } else {
                        $data[$field] = $number;
                    }
                }
            }
            if (isset($data['price'], $data['sale_price']) && $data['sale_price'] > $data['price']) {
                $rowErrors[] = 'قیمت فروش ویژه نمی‌تواند از قیمت اصلی بیشتر باشد.';
            }
            foreach (['manage_stock', 'is_published'] as $field) {
                if (isset($row[$field]) && trim((string) $row[$field]) !== '') {
                    $bool = self::parseBoolean($row[$field]);
                    if ($bool === null) {
                        $rowErrors[] = "مقدار «{$field}» باید ۰ یا ۱ باشد.";
                    } else {
                        $data[$field] = $bool;
                    }
                }
            }
            if (!empty($row['category'])) {
                $categoryId = self::categoryId(trim((string) $row['category']), $siteId);
                if ($categoryId === null) {
                    $rowErrors[] = 'دسته‌بندی «'.$row['category'].'» پیدا نشد.';
                } else {
                    $data['category_id'] = $categoryId;
                }
            }
            if (isset($row['excerpt'])) $data['excerpt'] = trim((string) $row['excerpt']) ?: null;

            if ($rowErrors !== []) {
                $result['skipped']++;
                foreach ($rowErrors as $error) {
                    $result['errors'][] = "ردیف {$line}: {$error}";
                }
                continue;
            }
            $valid[] = [$existing, $data, $slug, $title];
        }

        if (!$dryRun && $valid !== []) {
            DB::transaction(function () use ($valid, $siteId, &$result): void {
                foreach ($valid as [$existing, $data, $slug, $title]) {
                    if ($existing) {
                        $existing->fill($data)->save();
                        $result['updated']++;
                    } else {
                        $data['slug'] = $slug ?: Slugger::make($title);
                        $data['site_id'] = $siteId;
                        $data['is_published'] = $data['is_published'] ?? false;
                        Product::create($data);
                        $result['created']++;
                    }
                }
            });
        } else {
            foreach ($valid as [$existing]) {
                $existing ? $result['updated']++ : $result['created']++;
            }
        }
        return $result;
    }

    /**
     * Import inventory/price updates keyed by SKU.
     * @return array{created:int,updated:int,skipped:int,errors:array<int,string>}
     */
    public static function importInventory(string $path, ?int $siteId = null, bool $dryRun = false): array
    {
        [$rows, $errors] = self::readRows($path);
        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => $errors];
        $siteId = $siteId ?? CurrentSite::id();
        $valid = [];

        foreach ($rows as $line => $row) {
            $sku = trim((string) ($row['sku'] ?? ''));
            if ($sku === '') {
                $result['skipped']++;
                $result['errors'][] = "ردیف {$line}: کد کالا (sku) الزامی است.";
                continue;
            }
            $product = self::findExisting($sku, null, $siteId);
            if (!$product) {
                $result['skipped']++;
                $result['errors'][] = "ردیف {$line}: محصولی با کد «{$sku}» پیدا نشد.";
                continue;
            }
            $data = [];
            $rowErrors = [];
            foreach (['stock', 'price', 'sale_price'] as $field) {
                if (isset($row[$field]) && trim((string) $row[$field]) !== '') {
                    $number = self::parseNonNegativeInt($row[$field]);
                    if ($number === null) {
                        $rowErrors[] = "مقدار «{$field}» باید عدد صحیح نامنفی باشد.";
                    } else {
                        $data[$field] = $number;
                    }
                }
            }
            if ($data === [] && $rowErrors === []) {
                $rowErrors[] = 'هیچ مقداری برای به‌روزرسانی نیست.';
            }
            if ($rowErrors !== []) {
                $result['skipped']++;
                foreach ($rowErrors as $error) {
                    $result['errors'][] = "ردیف {$line}: {$error}";
                }
                continue;
            }
            if (array_key_exists('stock', $data)) $data['manage_stock'] = true;
            $valid[] = [$product, $data];
        }

        if (!$dryRun && $valid !== []) {
            DB::transaction(function () use ($valid, &$result): void {
                foreach ($valid as [$product, $data]) {
                    $product->fill($data)->save();
                    $result['updated']++;
                }
            });
        } else {
            $result['updated'] = count($valid);
        }
        return $result;
    }

    /**
     * Bulk price/stock edit for selected products (panel bulk action).
     * Options: price_percent (e.g. 10 / -5), price_delta, stock_delta, set_stock.
     * @param array<int,int> $ids
     */
    public static function bulkUpdate(array $ids, array $options): int
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if ($ids === []) return 0;
        $updated = 0;
        DB::transaction(function () use ($ids, $options, &$updated): void {
            Product::query()->whereIn('id', $ids)->chunkById(200, function ($products) use ($options, &$updated): void {
                foreach ($products as $product) {
                    $dirty = false;
                    if (isset($options['price_percent']) && $product->price !== null) {
                        $product->price = max(0, (int) round($product->price * (100 + (float) $options['price_percent']) / 100));
                        $dirty = true;
                    }
                    if (isset($options['price_delta']) && $product->price !== null) {
                        $product->price = max(0, (int) $product->price + (int) $options['price_delta']);
                        $dirty = true;
                    }
                    if (isset($options['set_stock'])) {
                        $product->stock = max(0, (int) $options['set_stock']);
                        $product->manage_stock = true;
                        $dirty = true;
                    } elseif (isset($options['stock_delta'])) {
                        $product->stock = max(0, (int) ($product->stock ?? 0) + (int) $options['stock_delta']);
                        $product->manage_stock = true;
                        $dirty = true;
                    }
                    if ($dirty) {
                        $product->save();
                        $updated++;
                    }
                }
            });
        });
        return $updated;
    }

    /**
     * Read + normalise CSV rows. Returns [lineNumber => row, errors].
     * @return array{0:array<int,array<string,?string>>,1:array<int,string>}
     */
    private static function readRows(string $path): array
    {
        $errors = [];
        $handle = @fopen($path, 'rb');
        if ($handle === false) return [[], ['فایل CSV خوانده نشد.']];
        // Strip a UTF-8 BOM when present.
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") rewind($handle);

        $header = fgetcsv($handle);
        if ($header === false || $header === [null]) {
            fclose($handle);
            return [[], ['فایل CSV خالی است.']];
        }
        $columns = [];
        foreach ($header as $index => $name) {
            $key = self::HEADER_ALIASES[mb_strtolower(trim((string) $name))] ?? null;
            if ($key !== null) $columns[$index] = $key;
        }
        if ($columns === []) {
            fclose($handle);
            return [[], ['سرستون‌های CSV شناخته نشد؛ از قالب خروجی محصول استفاده کنید.']];
        }

        $rows = [];
        $line = 1;
        while (($cells = fgetcsv($handle)) !== false) {
            $line++;
            if ($cells === [null] || implode('', array_map(fn ($c) => trim((string) $c), $cells)) === '') {
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) {
                $errors[] = 'حداکثر '.self::MAX_ROWS.' ردیف در هر ورود پذیرفته می‌شود؛ بقیه نادیده گرفته شد.';
                break;
            }
            $row = [];
            foreach ($columns as $index => $key) {
                $row[$key] = isset($cells[$index]) ? trim((string) $cells[$index]) : null;
            }
            $rows[$line] = $row;
        }
        fclose($handle);
        return [$rows, $errors];
    }

    private static function findExisting(?string $sku, ?string $slug, ?int $siteId): ?Product
    {
        $query = Product::withoutGlobalScopes()
            ->when($siteId !== null, fn ($q) => $q->where(fn ($w) => $w->where('site_id', $siteId)->orWhereNull('site_id')));
        if ($sku) {
            $found = (clone $query)->where('sku', $sku)->first();
            if ($found) return $found;
        }
        if ($slug) {
            return (clone $query)->where('slug', $slug)->first();
        }
        return null;
    }

    private static function categoryId(string $slugOrName, ?int $siteId): ?int
    {
        try {
            if (!Schema::hasTable('categories')) return null;
            $query = Category::withoutGlobalScopes()
                ->when($siteId !== null && Schema::hasColumn('categories', 'site_id'),
                    fn ($q) => $q->where(fn ($w) => $w->where('site_id', $siteId)->orWhereNull('site_id')));
            $category = (clone $query)->where('slug', $slugOrName)->first()
                ?? (clone $query)->where('name', $slugOrName)->first();
            return $category?->id;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Accept Persian/Arabic digits + thousand separators; null when invalid. */
    public static function parseNonNegativeInt(mixed $value): ?int
    {
        $text = strtr(trim((string) $value), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            ',' => '', '٬' => '', ' ' => '',
        ]);
        if ($text === '' || !preg_match('/^\d+$/', $text)) return null;
        return (int) $text;
    }

    private static function parseBoolean(mixed $value): ?bool
    {
        $text = mb_strtolower(trim((string) $value));
        return match ($text) {
            '1', 'true', 'yes', 'بله', 'فعال' => true,
            '0', 'false', 'no', 'خیر', 'غیرفعال' => false,
            default => null,
        };
    }

    /** Neutralise spreadsheet formula injection (=, +, -, @, tab, CR). */
    private static function csvSafe(mixed $value): string
    {
        $value = (string) ($value ?? '');
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
