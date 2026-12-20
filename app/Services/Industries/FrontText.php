<?php

namespace App\Services\Industries;

use App\Support\I18n;
use App\Support\Persian;
use DateTimeInterface;

/**
 * Bilingual front labels for the industry pages (v8).
 * fa is the default (RTL, Persian digits, تومان); en mirrors under /en
 * get English labels, Latin digits and LTR from the shared layout.
 * Model content itself falls back to the base (fa) columns, matching
 * I18n::translated() behaviour for models without translations.
 */
class FrontText
{
    public static function en(): bool
    {
        return I18n::current() === 'en';
    }

    public static function t(string $fa, string $en): string
    {
        return self::en() ? $en : $fa;
    }

    /** Localised integer (Persian digits in fa). */
    public static function num(int|float|null $value): string
    {
        if ($value === null) {
            return '—';
        }
        $formatted = number_format((float) $value);

        return self::en() ? $formatted : Persian::digits($formatted);
    }

    /** Money in Toman (stored unit), localised. */
    public static function money(int|null $value): string
    {
        if ($value === null) {
            return self::t('توافقی', 'On request');
        }
        if ($value === 0) {
            return self::t('رایگان', 'Free');
        }

        return self::num($value).' '.self::t('تومان', 'Toman');
    }

    public static function date(?DateTimeInterface $value): string
    {
        if (!$value) {
            return '—';
        }
        $formatted = $value->format('Y/m/d H:i');

        return self::en() ? $value->format('Y-m-d H:i') : Persian::digits($formatted);
    }

    /** URL prefix for the current locale ('' for fa, '/en' for en). */
    public static function prefix(): string
    {
        return self::en() ? '/en' : '';
    }
}
