<?php
namespace App\Models\Concerns;
use App\Support\I18n;
/**
 * fa/en core translations stored as JSON: {"en":{"title":"...","body":"..."}}.
 * The base columns stay the Persian (default-locale) values, so existing
 * routes, slugs and queries are untouched. Works on any model that has a
 * `translations` column; for models we must not edit (Product) use
 * I18n::translated($product, 'title') which shares this logic.
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        $this->mergeFillable(['translations']);
        $this->mergeCasts(['translations' => 'array']);
    }

    /** Translated value of $field, falling back to the base column. */
    public function translated(string $field, ?string $locale = null): mixed
    {
        return I18n::translated($this, $field, $locale);
    }

    public function translation(string $locale, string $field): ?string
    {
        $value = data_get((array) $this->translations, "{$locale}.{$field}");
        return filled($value) ? (string) $value : null;
    }

    public function setTranslation(string $locale, string $field, ?string $value): static
    {
        $translations = (array) $this->translations;
        if (filled($value)) {
            $translations[$locale][$field] = $value;
        } else {
            unset($translations[$locale][$field]);
            if (empty($translations[$locale])) unset($translations[$locale]);
        }
        $this->translations = $translations ?: null;
        return $this;
    }

    public function hasTranslation(?string $locale = null, ?string $field = null): bool
    {
        $locale = I18n::normalize($locale);
        if ($locale === I18n::DEFAULT_LOCALE) return true;
        $fields = (array) data_get((array) $this->translations, $locale, []);
        return $field ? filled($fields[$field] ?? null) : $fields !== [];
    }

    /** @return string[] locales with at least one translated field, plus fa */
    public function availableLocales(): array
    {
        $locales = [I18n::DEFAULT_LOCALE];
        foreach (I18n::LOCALES as $locale) {
            if ($locale !== I18n::DEFAULT_LOCALE && $this->hasTranslation($locale)) $locales[] = $locale;
        }
        return $locales;
    }

    /** hreflang alternates for this record's canonical $url (same slug). */
    public function hreflangUrls(string $url): array
    {
        return I18n::hreflangUrls($url, $this->availableLocales());
    }
}
