<?php
namespace App\Filament\Support;

use Filament\Forms;

/**
 * fix77: per-page custom code for the description section, in the
 * record's own edit form. Empty = site default / built-in design.
 * Same form in customer panel (sanitized on render, no PHP/script).
 */
class DescriptionSectionFields
{
    public static function make(string $noun): array
    {
        return [
            Forms\Components\Textarea::make('description_custom_code')
                ->label("کد سفارشی بخش توضیحات این {$noun} (HTML/CSS)")
                ->rows(8)->maxLength(20000)->columnSpanFull()
                ->placeholder('<section><h2>توضیحات {{title}}</h2>{{description}}{{specs}}</section>')
                ->helperText('خالی یعنی قالب پیش‌فرض سایت. جایگزین‌ها: {{description}} متن توضیحات، {{specs}} جدول مشخصات فنی، {{title}} عنوان همین صفحه. با CSS ظاهر و جای بخش توضیحات را عوض کن؛ PHP و اسکریپت اجرا نمی‌شود.'),
        ];
    }
}
