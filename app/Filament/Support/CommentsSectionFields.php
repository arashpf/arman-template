<?php
namespace App\Filament\Support;

use Filament\Forms;

/**
 * fix76: per-page custom code for the comments/reviews section, in the
 * record's own edit form. Empty = site default / built-in design.
 * Same form in customer panel (sanitized on render, no PHP/script).
 */
class CommentsSectionFields
{
    public static function make(string $noun): array
    {
        return [
            Forms\Components\Textarea::make('comments_custom_code')
                ->label("کد سفارشی بخش نظرات این {$noun} (HTML/CSS)")
                ->rows(8)->maxLength(20000)->columnSpanFull()
                ->placeholder('<section><h2>نظرات مشتریان درباره {{title}}</h2>{{comments}}</section>')
                ->helperText('خالی یعنی قالب پیش‌فرض سایت. جایگزین‌ها: {{comments}} لیست نظرات و فرم با هم، {{comments_list}} فقط لیست نظرات تاییدشده، {{comment_form}} فقط فرم ثبت نظر، {{title}} عنوان همین صفحه. با CSS ظاهر و جای بخش نظرات را عوض کن؛ مثلاً با position:absolute و left/top کادر نظرات را کنار بالای صفحه بگذار (مبدأ، بالای کل صفحه است). PHP و اسکریپت اجرا نمی‌شود.'),
        ];
    }
}
