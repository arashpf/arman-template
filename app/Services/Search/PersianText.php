<?php

namespace App\Services\Search;

/**
 * Persian/Arabic text normalisation + bounded fuzzy matching (v8).
 *
 * Pure PHP, no dependency. Used by site search and suggestions so that
 * «يک آپارتمان‌ِ خوب» and «یک آپارتمان خوب» are the same query, Arabic
 * keyboard letters (ي ك ة) match Persian ones (ی ک ه), diacritics and
 * tatweel are ignored, ZWNJ/half-space equals a space (and the joined
 * form is kept as an extra token), and Persian/Arabic digits equal ASCII.
 */
class PersianText
{
    /** Synonym groups (normalised forms). First entry is the canonical one. */
    public const SYNONYMS = [
        ['گوشی', 'موبایل', 'تلفن همراه', 'اسمارت فون', 'smartphone', 'mobile'],
        ['لپ تاپ', 'لپتاپ', 'نوت بوک', 'notebook', 'laptop'],
        ['آپارتمان', 'واحد', 'ملک', 'مسکونی', 'apartment'],
        ['خانه', 'ویلا', 'منزل', 'house', 'villa'],
        ['پزشک', 'دکتر', 'doctor'],
        ['کلینیک', 'درمانگاه', 'مرکز درمانی', 'clinic'],
        ['نوبت', 'رزرو', 'appointment', 'booking'],
        ['دوره', 'آموزش', 'کلاس', 'course', 'training'],
        ['قطعه', 'یدکی', 'قطعات', 'spare part', 'spare'],
        ['رستوران', 'غذا', 'منو', 'restaurant', 'menu'],
        ['قیمت', 'هزینه', 'بها', 'price', 'cost'],
        ['خرید', 'سفارش', 'buy', 'order'],
        ['ارزان', 'اقتصادی', 'cheap'],
        ['صنعتی', 'کارخانه', 'industrial', 'factory'],
        ['محصول', 'کالا', 'product'],
        ['مقاله', 'وبلاگ', 'خبر', 'article', 'blog'],
        ['اجاره', 'رهن', 'rent'],
        ['فروش', 'خرید و فروش', 'sale'],
        ['مشاوره', 'consultation'],
        ['تماس', 'پشتیبانی', 'contact', 'support'],
    ];

    /** Normalise for comparison: letters, diacritics, ZWNJ, digits, case. */
    public static function normalize(?string $text): string
    {
        $text = (string) $text;
        // Arabic presentation / keyboard variants -> Persian canonical.
        $text = strtr($text, [
            'ي' => 'ی', 'ى' => 'ی', 'ئ' => 'ی',
            'ك' => 'ک',
            'ة' => 'ه', 'ۀ' => 'ه',
            'ؤ' => 'و',
            'إ' => 'ا', 'أ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
            '‌' => ' ', // ZWNJ (half-space) -> space
            'ـ' => '',       // tatweel
        ]);
        // Diacritics (harakat), superscript marks, Quranic marks.
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $text) ?? $text;
        // Persian + Arabic-Indic digits -> ASCII.
        $text = strtr($text, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $text = mb_strtolower($text);
        // Punctuation (fa + en) becomes a separator; keep letters/digits.
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? $text;

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /**
     * Tokens of the normalised text, plus the joined form of adjacent
     * tokens so «لپ تاپ» also matches «لپتاپ» (and vice versa via the
     * synonym table / fuzzy pass).
     *
     * @return string[]
     */
    public static function tokens(?string $text): array
    {
        $normalized = self::normalize($text);
        if ($normalized === '') {
            return [];
        }
        $tokens = explode(' ', $normalized);
        $joined = [];
        for ($i = 0, $n = count($tokens) - 1; $i < $n; $i++) {
            $joined[] = $tokens[$i].$tokens[$i + 1];
        }

        return array_values(array_unique(array_merge($tokens, $joined)));
    }

    /**
     * Query expansion: original tokens + synonym tokens (normalised).
     *
     * @return array{exact: string[], synonyms: string[]}
     */
    public static function expand(string $query): array
    {
        $normalized = self::normalize($query);
        $exact = self::tokens($query);
        $synonyms = [];
        foreach (self::SYNONYMS as $group) {
            $groupNormalized = array_map(fn ($w) => self::normalize($w), $group);
            $hit = false;
            foreach ($groupNormalized as $word) {
                if ($word !== '' && ($normalized === $word || in_array($word, $exact, true)
                    || str_contains(' '.$normalized.' ', ' '.$word.' '))) {
                    $hit = true;
                    break;
                }
            }
            if ($hit) {
                foreach ($groupNormalized as $word) {
                    foreach (explode(' ', $word) as $token) {
                        if ($token !== '' && !in_array($token, $exact, true)) {
                            $synonyms[] = $token;
                        }
                    }
                    $joinedWord = str_replace(' ', '', $word);
                    if ($joinedWord !== '' && !in_array($joinedWord, $exact, true)) {
                        $synonyms[] = $joinedWord;
                    }
                }
            }
        }

        return ['exact' => $exact, 'synonyms' => array_values(array_unique($synonyms))];
    }

    /**
     * DB LIKE patterns for a token: the token itself plus the Arabic-keyboard
     * spelling, so rows stored with ي/ك are found by a ی/ک query and back.
     *
     * @return string[] escaped LIKE patterns (without surrounding %)
     */
    public static function likeVariants(string $token): array
    {
        $variants = [$token];
        $arabic = strtr($token, ['ی' => 'ي', 'ک' => 'ك', 'ه' => 'ة']);
        if ($arabic !== $token) {
            $variants[] = $arabic;
        }
        // Joined <-> spaced half-space spellings stored in titles.
        $spaced = str_replace(' ', '‌', $token);
        if ($spaced !== $token) {
            $variants[] = $spaced;
        }

        return array_values(array_unique(array_map(
            fn ($v) => str_replace(['%', '_', '\\'], ['\\%', '\\_', '\\\\'], $v),
            $variants
        )));
    }

    /** Max edit distance tolerated for a token of this length (0 = none). */
    public static function maxDistance(string $token): int
    {
        $length = mb_strlen($token);

        return $length >= 8 ? 2 : ($length >= 4 ? 1 : 0);
    }

    /**
     * Bounded, multibyte-safe Levenshtein. Returns null when the distance
     * exceeds $max (early exit keeps the fuzzy pass cheap).
     */
    public static function editDistance(string $a, string $b, int $max): ?int
    {
        if ($a === $b) {
            return 0;
        }
        $aChars = mb_str_split($a);
        $bChars = mb_str_split($b);
        $la = count($aChars);
        $lb = count($bChars);
        if (abs($la - $lb) > $max) {
            return null;
        }
        $previous = range(0, $lb);
        for ($i = 1; $i <= $la; $i++) {
            $current = [$i];
            $rowMin = $i;
            for ($j = 1; $j <= $lb; $j++) {
                $cost = $aChars[$i - 1] === $bChars[$j - 1] ? 0 : 1;
                $current[$j] = min(
                    $previous[$j] + 1,          // deletion
                    $current[$j - 1] + 1,       // insertion
                    $previous[$j - 1] + $cost,  // substitution
                );
                $rowMin = min($rowMin, $current[$j]);
            }
            if ($rowMin > $max) {
                return null;
            }
            $previous = $current;
        }

        return $previous[$lb] <= $max ? $previous[$lb] : null;
    }

    /**
     * Relevance score of one document against an expanded query.
     * Title hits dominate, then excerpt, then body; synonyms count less
     * than exact tokens, fuzzy (typo) title hits least.
     *
     * @param  array{exact: string[], synonyms: string[]}  $expanded
     */
    public static function score(string $query, array $expanded, ?string $title, ?string $excerpt = null, ?string $body = null): int
    {
        $normalizedQuery = self::normalize($query);
        $normalizedTitle = self::normalize($title);
        if ($normalizedQuery === '' || $normalizedTitle === '') {
            return 0;
        }
        $score = 0;
        if ($normalizedTitle === $normalizedQuery) {
            $score += 100;
        } elseif (str_starts_with($normalizedTitle, $normalizedQuery)) {
            $score += 80;
        } elseif (str_contains($normalizedTitle, $normalizedQuery)) {
            $score += 60;
        }
        $titleTokens = self::tokens($title);
        $excerptText = ' '.self::normalize($excerpt).' ';
        $bodyText = ' '.self::normalize($body).' ';

        foreach ($expanded['exact'] as $token) {
            if (in_array($token, $titleTokens, true)) {
                $score += 40;
            } elseif (str_contains($normalizedTitle, $token)) {
                $score += 25;
            } else {
                // Typo tolerance: one title token within bounded distance.
                $max = self::maxDistance($token);
                if ($max > 0) {
                    foreach ($titleTokens as $titleToken) {
                        $distance = self::editDistance($token, $titleToken, $max);
                        if ($distance !== null && $distance > 0) {
                            $score += 30 - ($distance * 8);
                            break;
                        }
                    }
                }
            }
            if (trim($excerptText) !== '' && str_contains($excerptText, $token)) {
                $score += 12;
            }
            if (trim($bodyText) !== '' && str_contains($bodyText, $token)) {
                $score += 4;
            }
        }
        foreach ($expanded['synonyms'] as $token) {
            if (in_array($token, $titleTokens, true)) {
                $score += 18;
            } elseif (str_contains($normalizedTitle, $token)) {
                $score += 10;
            }
        }

        return $score;
    }
}
