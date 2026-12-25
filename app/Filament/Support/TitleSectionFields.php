<?php
namespace App\Filament\Support;

use Filament\Forms;

/**
 * fix75: per-page custom code for the title/excerpt/CTA section, in the
 * record's own edit form. Empty = site default / built-in design.
 * Same form in customer panel (sanitized on render, no PHP/script).
 */
class TitleSectionFields
{
    public static function make(string $noun): array
    {
        return [
            Forms\Components\Textarea::make('title_custom_code')
                ->label("کد سفارشی بخش عنوان این {$noun} (HTML/CSS)")
                ->rows(8)->maxLength(20000)->columnSpanFull()
                ->placeholder('<div><h1>{{title}}</h1><p>{{excerpt}}</p>{{cta}}</div>')
                ->helperText('خالی یعنی قالب پیش‌فرض سایت. جایگزین‌ها: {{title}} عنوان، {{category}} دسته‌بندی، {{sku}} کد کالا، {{excerpt}} خلاصه، {{cta}} دکمه استعلام/خرید، {{price_note}} یادداشت قیمت. با CSS ظاهر و جای بخش را عوض کن؛ PHP و اسکریپت اجرا نمی‌شود.'),
        ];
    }
}
