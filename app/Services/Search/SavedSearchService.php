<?php

namespace App\Services\Search;

use App\Models\SavedSearch;
use App\Models\User;
use App\Support\CurrentSite;
use App\Support\I18n;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Saved search filters (v8): own-data only, whitelisted filter keys,
 * capped per user. Table may not exist on partially migrated installs,
 * so every entry point degrades to "feature unavailable".
 */
class SavedSearchService
{
    public const MAX_PER_USER = 30;

    /** Filter keys a saved search may carry (everything else is dropped). */
    public const ALLOWED_FILTERS = [
        'category', 'type', 'deal_type', 'property_type', 'city',
        'min_price', 'max_price', 'min_area', 'rooms', 'in_stock', 'sort',
    ];

    public static function available(): bool
    {
        return Schema::hasTable('saved_searches');
    }

    /** @return Collection<int, SavedSearch> */
    public static function forUser(User $user): Collection
    {
        if (!self::available()) {
            return collect();
        }

        return SavedSearch::where('user_id', $user->id)
            ->orderByDesc('id')->limit(self::MAX_PER_USER)->get();
    }

    /**
     * @param  array<string, mixed>  $filters  raw request filters (whitelisted here)
     *
     * @throws RuntimeException when the cap is hit or the table is missing
     */
    public static function save(User $user, string $name, string $query, array $filters): SavedSearch
    {
        if (!self::available()) {
            throw new RuntimeException('جستجوی ذخیره‌شده هنوز فعال نشده است.');
        }
        if (SavedSearch::where('user_id', $user->id)->count() >= self::MAX_PER_USER) {
            throw new RuntimeException('سقف جستجوهای ذخیره‌شده پر شده است؛ یکی را حذف کنید.');
        }
        $clean = [];
        foreach (self::ALLOWED_FILTERS as $key) {
            if (!isset($filters[$key]) || !is_scalar($filters[$key])) {
                continue;
            }
            $value = trim((string) $filters[$key]);
            if ($value !== '') {
                $clean[$key] = mb_substr($value, 0, 120);
            }
        }
        $name = trim($name) !== '' ? trim($name) : (trim($query) !== '' ? trim($query) : 'جستجوی من');

        return SavedSearch::create([
            'site_id' => CurrentSite::id(),
            'user_id' => $user->id,
            'name' => mb_substr($name, 0, 190),
            'query' => mb_substr(trim($query), 0, 500),
            'filters' => $clean ?: null,
            'locale' => I18n::current(),
        ]);
    }

    /** Delete only the owner's row; false when it is not theirs. */
    public static function delete(User $user, int $id): bool
    {
        if (!self::available()) {
            return false;
        }

        return SavedSearch::where('user_id', $user->id)->whereKey($id)->delete() > 0;
    }
}
