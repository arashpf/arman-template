<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsActivity;
use App\Support\Commerce;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Product extends Model
{
    use HasUniqueSlug, BelongsToSite, LogsActivity;

    public const TYPES = [
        'physical'=>'فیزیکی','digital'=>'دیجیتال / دانلودی','service'=>'خدمت',
        'course'=>'دوره آموزشی','subscription'=>'اشتراک','variable'=>'متغیر (دارای گزینه)',
        'quote'=>'استعلامی',
    ];
    public const PURCHASE_MODES = [
        'inherit'=>'طبق تنظیمات سایت','direct'=>'خرید مستقیم','quote'=>'فقط استعلام',
        'both'=>'خرید + استعلام','none'=>'بدون خرید و استعلام',
    ];
    /** Types that never need physical shipping. */
    public const NON_SHIPPING_TYPES = ['digital','service','course','subscription','quote'];

    protected $fillable = [
        'title','slug','excerpt','description','cover_media_id','category_id',
        'meta_title','meta_description','price','is_published','sort_order','site_id',
        'sku','stock','manage_stock','sale_price','specs','catalog_media_id',
        'quote_enabled','price_label','custom_code','custom_code_mode',
        // V4 commerce
        'product_type','purchase_mode','downloadable_media_id','downloadable_file_path',
        'duration_days','b2b_price','tier_prices','sale_starts_at','sale_ends_at',
        'weight','related_product_ids',
        // V5: industrial datasheet + per-product low-stock threshold
        'datasheet_media_id','low_stock_threshold',
        // V7 marketplace + profit reports
        'vendor_id','cost_price',
        // V8 inventory: reorder point + weighted-average cost
        'reorder_point','average_cost',
    ];
    protected $casts = [
        'is_published'=>'boolean','price'=>'integer','cover_media_id'=>'integer',
        'category_id'=>'integer','sort_order'=>'integer','stock'=>'integer',
        'manage_stock'=>'boolean','sale_price'=>'integer','specs'=>'array',
        'catalog_media_id'=>'integer','quote_enabled'=>'boolean',
        'downloadable_media_id'=>'integer','duration_days'=>'integer',
        'b2b_price'=>'integer','tier_prices'=>'array',
        'sale_starts_at'=>'datetime','sale_ends_at'=>'datetime',
        'weight'=>'float','related_product_ids'=>'array',
        'datasheet_media_id'=>'integer','low_stock_threshold'=>'integer',
        'vendor_id'=>'integer','cost_price'=>'integer',
        'reorder_point'=>'integer','average_cost'=>'integer',
    ];

    public function cover(): BelongsTo { return $this->belongsTo(Media::class, 'cover_media_id'); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    /** V7 marketplace vendor (null = sold by the site itself). */
    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function catalog(): BelongsTo { return $this->belongsTo(Media::class, 'catalog_media_id'); }
    public function downloadableMedia(): BelongsTo { return $this->belongsTo(Media::class, 'downloadable_media_id'); }
    /** V5 industrial datasheet file (streamed via the datasheet route). */
    public function datasheet(): BelongsTo { return $this->belongsTo(Media::class, 'datasheet_media_id'); }
    public function hasDatasheet(): bool
    {
        return !empty($this->datasheet_media_id) || !empty($this->catalog_media_id);
    }
    /** V5: managed stock at/under the (per-product or default) threshold. */
    public function isLowStock(int $defaultThreshold = 5): bool
    {
        if (!$this->manage_stock || $this->stock === null) return false;
        $threshold = $this->low_stock_threshold ?? $defaultThreshold;
        return (int) $this->stock <= max(0, (int) $threshold);
    }
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }
    public function activeVariants(): HasMany
    {
        return $this->variants()->where('is_active', true);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order')->orderByDesc('id');
    }
    public function comments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->latest();
    }

    public function productType(): string
    {
        $type = (string) ($this->product_type ?? 'physical');
        return array_key_exists($type, self::TYPES) ? $type : 'physical';
    }

    public function purchaseMode(): string
    {
        $mode = (string) ($this->purchase_mode ?? 'inherit');
        return array_key_exists($mode, self::PURCHASE_MODES) ? $mode : 'inherit';
    }

    public function needsShipping(): bool
    {
        return !in_array($this->productType(), self::NON_SHIPPING_TYPES, true);
    }

    public function isDownloadable(): bool
    {
        return in_array($this->productType(), ['digital','course'], true)
            && ($this->downloadable_file_path || $this->downloadable_media_id);
    }

    /**
     * Safe relative path of the downloadable file on the private disk, or
     * null. Absolute paths and ".." traversal are rejected so a bad admin
     * value can never expose files outside storage/app/private.
     */
    public function downloadablePath(): ?string
    {
        $path = trim(str_replace('\\', '/', (string) ($this->downloadable_file_path ?? '')));
        if ($path === '' || str_starts_with($path, '/') || preg_match('#^[a-zA-Z]:/#', $path)) return null;
        foreach (explode('/', $path) as $segment) {
            if ($segment === '..' || $segment === '') return null;
        }
        return $path;
    }

    /** Is the timed-sale window open right now? (No window = always open.) */
    public function saleWindowOpen(): bool
    {
        $now = now();
        if ($this->sale_starts_at && $this->sale_starts_at->gt($now)) return false;
        if ($this->sale_ends_at && $this->sale_ends_at->lt($now)) return false;
        return true;
    }

    public function saleActive(): bool
    {
        return $this->sale_price !== null && $this->price !== null
            && $this->sale_price < $this->price && $this->saleWindowOpen();
    }

    /** Legacy price: sale price (inside its window) or regular price. */
    public function effectivePrice(): ?int
    {
        if ($this->saleActive()) return (int) $this->sale_price;
        return $this->price !== null ? (int) $this->price : null;
    }

    /** Is this user entitled to B2B pricing? */
    public static function userIsB2b(?User $user): bool
    {
        if (!$user) return false;
        if (!empty($user->is_b2b)) return true;
        // Partner/wholesale roles (when defined) plus staff roles.
        return method_exists($user, 'hasRole')
            && $user->hasRole('admin', 'shop_manager', 'partner', 'b2b', 'wholesale', 'reseller');
    }

    /**
     * Tier price for a quantity. tier_prices accepts either
     * [{"min_quantity":10,"price":90000}, ...] or {"10":90000, ...}.
     */
    public function tierPriceFor(int $quantity): ?int
    {
        $best = null;
        $bestMin = 0;
        foreach ((array) ($this->tier_prices ?? []) as $key => $tier) {
            if (is_array($tier)) {
                $min = (int) ($tier['min_quantity'] ?? $tier['quantity'] ?? $tier['min'] ?? 0);
                $price = $tier['price'] ?? null;
            } else {
                $min = (int) $key;
                $price = $tier;
            }
            if ($price === null || $min <= 0 || $quantity < $min) continue;
            if ($min >= $bestMin) {
                $bestMin = $min;
                $best = (int) $price;
            }
        }
        return $best;
    }

    /**
     * Unit price for a quantity / user / variant.
     *
     * Candidates: variant (or product) price, timed sale price, B2B price
     * (entitled users only) and the applicable tier price. The lowest
     * applicable candidate wins, so discounts never stack below the best
     * single offer and a variant premium is never undercut by a higher
     * product-level price.
     */
    public function effectivePriceFor(int $quantity = 1, ?User $user = null, ?ProductVariant $variant = null): ?int
    {
        $quantity = max(1, $quantity);
        $candidates = [];

        if ($variant) {
            $variantPrice = $variant->effectivePrice();
            if ($variantPrice !== null) $candidates[] = $variantPrice;
        } elseif ($this->effectivePrice() !== null) {
            $candidates[] = $this->effectivePrice();
        }

        if (self::userIsB2b($user) && $this->b2b_price !== null) {
            $candidates[] = (int) $this->b2b_price;
        }
        $tier = $this->tierPriceFor($quantity);
        if ($tier !== null) $candidates[] = $tier;

        return $candidates === [] ? null : min($candidates);
    }

    public function inStock(int $quantity = 1, ?ProductVariant $variant = null): bool
    {
        if ($variant) return $variant->inStock($quantity);
        return !$this->manage_stock || (int) $this->stock >= $quantity;
    }

    /**
     * Can this product be bought right now? Site capability + product
     * purchase mode/type + a resolvable price + stock. For variable
     * products without a chosen variant, any buyable active variant counts
     * (the variant itself is enforced when adding to the cart).
     */
    public function canBuy(?ProductVariant $variant = null, int $quantity = 1, ?User $user = null): bool
    {
        if (!$this->is_published || !Commerce::canBuy()) return false;
        $mode = $this->purchaseMode();
        if (in_array($mode, ['quote','none'], true)) return false;
        if ($mode === 'inherit' && $this->productType() === 'quote') return false;

        if ($variant) {
            return $variant->product_id === $this->id
                && $this->effectivePriceFor($quantity, $user, $variant) !== null
                && $variant->inStock($quantity);
        }
        if ($this->productType() === 'variable') {
            return $this->activeVariants()->get()->contains(
                fn (ProductVariant $v) => $this->effectivePriceFor($quantity, $user, $v) !== null && $v->inStock($quantity)
            );
        }
        return $this->effectivePriceFor($quantity, $user) !== null && $this->inStock($quantity);
    }

    /**
     * Can a quote be requested? Site capability + product mode. In inherit
     * mode the legacy quote_enabled flag (or quote product type) decides, so
     * quote+direct works by enabling both site capabilities.
     */
    public function canQuote(): bool
    {
        if (!$this->is_published || !Commerce::canQuote()) return false;
        return match ($this->purchaseMode()) {
            'quote', 'both' => true,
            'direct', 'none' => false,
            default => (bool) $this->quote_enabled || $this->productType() === 'quote',
        };
    }

    /** Should the price be displayed for this product? */
    public function showsPrice(?ProductVariant $variant = null, ?User $user = null): bool
    {
        return Commerce::showsPrice()
            && $this->effectivePriceFor(1, $user, $variant) !== null;
    }

    /** Related published products, in the configured order. */
    public function relatedProducts(int $limit = 8): Collection
    {
        $ids = array_values(array_filter(array_map('intval', (array) ($this->related_product_ids ?? []))));
        $ids = array_diff($ids, [$this->id]);
        if ($ids === []) return new Collection();
        return static::published()->whereIn('id', $ids)->get()
            ->sortBy(fn (Product $p) => array_search($p->id, $ids, true))
            ->take($limit)->values();
    }

    public function getRouteKeyName(): string { return 'slug'; }
}
