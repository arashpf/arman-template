<?php
namespace App\Services\Builder;
use App\Models\Page;
use App\Support\ActivityLogger;
use Illuminate\Validation\ValidationException;

/**
 * Visual page-builder operations on Page::$blocks.
 *
 * Block shape (existing Filament Builder format, unchanged):
 *   [ ['type' => 'hero', 'data' => ['title' => ..., '_hidden' => bool, ...]], ... ]
 * Blocks have no stable id, so every operation addresses a block by its
 * current index and reorder additionally proves the submitted order is a
 * permutation of the existing set (same count, each index exactly once) —
 * a client can never inject, drop or replace blocks through reorder.
 */
class PageBuilderService
{
    /** Quick-editable plain-text fields, only when already present in data. */
    public const TEXT_FIELDS = ['title', 'text', 'heading', 'button_text'];
    private const MAX_LENGTHS = ['title' => 300, 'heading' => 300, 'button_text' => 120, 'text' => 5000];

    /** @return array<int,array{type:string,data:array}> normalized block list */
    public function blocks(Page $page): array
    {
        $blocks = [];
        foreach ((array) ($page->blocks ?? []) as $block) {
            if (!is_array($block) || !isset($block['type'])) continue;
            $blocks[] = ['type' => (string) $block['type'], 'data' => (array) ($block['data'] ?? [])];
        }
        return $blocks;
    }

    /** Content fingerprint per block; the preview sends these back on reorder. */
    public function fingerprint(array $block): string
    {
        return hash('sha256', (string) json_encode($block, JSON_UNESCAPED_UNICODE));
    }

    /**
     * Save a new order. $order must be a permutation of 0..n-1 and, when
     * $fingerprints are supplied, they must match the current blocks in the
     * submitted order (guards against editing a stale preview after another
     * admin changed the page).
     * @param int[] $order @param string[]|null $fingerprints
     */
    public function reorder(Page $page, array $order, ?array $fingerprints = null): array
    {
        $blocks = $this->blocks($page);
        $count = count($blocks);
        $order = array_map(fn ($i) => filter_var($i, FILTER_VALIDATE_INT), $order);
        if (count($order) !== $count
            || in_array(false, $order, true)
            || array_diff($order, range(0, max(0, $count - 1))) !== []
            || count(array_unique($order)) !== $count) {
            throw ValidationException::withMessages(['order' => 'ترتیب بلوک‌ها معتبر نیست؛ صفحه را تازه‌سازی کنید.']);
        }
        $reordered = array_map(fn (int $i) => $blocks[$i], $order);
        if ($fingerprints !== null) {
            $expected = array_map(fn (array $b) => $this->fingerprint($b), $reordered);
            if (count($fingerprints) !== $count || $expected !== array_values($fingerprints)) {
                throw ValidationException::withMessages(['order' => 'بلوک‌های صفحه از زمان بازکردن پیش‌نمایش تغییر کرده‌اند؛ تازه‌سازی کنید.']);
            }
        }
        return $this->save($page, $reordered, 'builder.reorder');
    }

    public function duplicate(Page $page, int $index): array
    {
        $blocks = $this->blocks($page);
        $this->assertIndex($blocks, $index);
        array_splice($blocks, $index + 1, 0, [$blocks[$index]]);
        return $this->save($page, $blocks, 'builder.duplicate');
    }

    public function delete(Page $page, int $index): array
    {
        $blocks = $this->blocks($page);
        $this->assertIndex($blocks, $index);
        array_splice($blocks, $index, 1);
        return $this->save($page, $blocks, 'builder.delete');
    }

    /** Toggle data._hidden (the flag front/partials/blocks.blade.php already honours). */
    public function toggleHidden(Page $page, int $index): array
    {
        $blocks = $this->blocks($page);
        $this->assertIndex($blocks, $index);
        $blocks[$index]['data']['_hidden'] = empty($blocks[$index]['data']['_hidden']);
        return $this->save($page, $blocks, 'builder.toggle_hidden');
    }

    /**
     * Quick-edit main text fields. Only fields already present in the block's
     * data are written; values are plain text (tags stripped) because these
     * fields are rendered escaped in the front partials.
     * @param array<string,mixed> $fields
     */
    public function updateText(Page $page, int $index, array $fields): array
    {
        $blocks = $this->blocks($page);
        $this->assertIndex($blocks, $index);
        $changed = false;
        foreach (self::TEXT_FIELDS as $field) {
            if (!array_key_exists($field, $fields)) continue;
            if (!array_key_exists($field, $blocks[$index]['data'])) continue;
            if (!is_string($fields[$field]) && !is_numeric($fields[$field])) {
                throw ValidationException::withMessages([$field => 'مقدار متنی معتبر نیست.']);
            }
            $value = trim(strip_tags((string) $fields[$field]));
            $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? $value;
            if (mb_strlen($value) > self::MAX_LENGTHS[$field]) {
                throw ValidationException::withMessages([$field => 'متن بیش از حد طولانی است.']);
            }
            $blocks[$index]['data'][$field] = $value;
            $changed = true;
        }
        if (!$changed) {
            throw ValidationException::withMessages(['fields' => 'فیلد قابل ویرایشی در این بلوک نیست.']);
        }
        return $this->save($page, $blocks, 'builder.update_text');
    }

    /** Style keys that may be copied between blocks (v7 paste-style). */
    public const STYLE_KEYS = ['_bg', '_padding', '_align', '_width', '_columns', '_device', '_only_module', '_only_locale', '_hide_locale', '_hide_mobile', '_hide_desktop'];
    private const STYLE_VALUES = [
        '_bg' => ['none', 'surface', 'soft', 'primary', 'dark'],
        '_padding' => ['none', 'small', 'normal', 'large'],
        '_align' => ['right', 'center', 'left'],
        '_width' => ['normal', 'wide', 'full', 'narrow'],
        '_columns' => ['2', '3', '4'],
        '_device' => ['mobile', 'tablet', 'desktop'],
    ];

    /**
     * Paste a copied block style (v7). Only whitelisted keys with
     * whitelisted/safe values are written; the fingerprint guard stops
     * pasting onto a stale preview.
     * @param array<string,mixed> $style
     */
    public function updateStyle(Page $page, int $index, array $style, ?string $fingerprint = null): array
    {
        $blocks = $this->blocks($page);
        $this->assertIndex($blocks, $index);
        if ($fingerprint !== null && $fingerprint !== '' && !hash_equals($this->fingerprint($blocks[$index]), $fingerprint)) {
            throw ValidationException::withMessages(['style' => 'بلوک از زمان بازکردن پیش‌نمایش تغییر کرده است؛ تازه‌سازی کنید.']);
        }
        $changed = false;
        foreach (self::STYLE_KEYS as $key) {
            if (!array_key_exists($key, $style)) continue;
            $value = $style[$key];
            if (isset(self::STYLE_VALUES[$key])) {
                $value = (string) $value;
                if (!in_array($value, self::STYLE_VALUES[$key], true)) {
                    throw ValidationException::withMessages([$key => 'مقدار استایل معتبر نیست.']);
                }
            } elseif (in_array($key, ['_hide_locale', '_hide_mobile', '_hide_desktop'], true)) {
                $value = (bool) $value;
            } else { // _only_module / _only_locale: short safe identifiers
                $value = trim((string) $value);
                if ($value !== '' && !preg_match('/^[a-z0-9_-]{1,64}$/', $value)) {
                    throw ValidationException::withMessages([$key => 'مقدار شرط بلوک معتبر نیست.']);
                }
            }
            $blocks[$index]['data'][$key] = $value;
            $changed = true;
        }
        if (!$changed) {
            throw ValidationException::withMessages(['style' => 'استایل قابل چسباندنی وجود ندارد.']);
        }
        return $this->save($page, $blocks, 'builder.update_style');
    }

    private function assertIndex(array $blocks, int $index): void
    {
        if ($index < 0 || $index >= count($blocks)) {
            throw ValidationException::withMessages(['index' => 'بلوک یافت نشد؛ صفحه را تازه‌سازی کنید.']);
        }
    }

    private function save(Page $page, array $blocks, string $action): array
    {
        $page->forceFill(['blocks' => array_values($blocks)])->save();
        ActivityLogger::log($action, $page, 'صفحه‌ساز بصری: '.$page->title);
        return array_values($blocks);
    }
}
