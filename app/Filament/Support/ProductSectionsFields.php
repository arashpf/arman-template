<?php
namespace App\Filament\Support;

use Filament\Forms;

/**
 * fix79: delete/customize default product-page sections (price note,
 * RFQ form, related products) right in the product's own edit form.
 * Empty = site default; خاموش hides the section entirely.
 * Same form in customer panel (sanitized on render, no PHP/script).
 */
class ProductSectionsFields
{
    private static function toggle(string $name, string $label, string $helper): Forms\Components\Select
    {
        return Forms\Components\Select::make($name)
            ->label($label)
            ->options(['1' => 'روشن (نمایش داده شود)', '0' => 'خاموش (حذف شود)'])
            ->nullable()->placeholder('پیش‌فرض سایت')
            ->helperText($helper);
    }

    public static function make(): array
    {
        return [
            self::toggle('price_note_enabled', 'نمایش یادداشت قیمت این محصول',
                '«قیمت این محصول با استعلام اعلام می‌شود»؛ خاموش یعنی این متن کامل حذف شود. خالی یعنی تنظیم شخصی‌ساز سایت.'),
            self::toggle('rfq_enabled', 'نمایش بخش استعلام این محصول',
                'فرم درخواست استعلام قیمت؛ خاموش یعنی کل فرم و دکمه استعلام حذف شود. خالی یعنی تنظیم شخصی‌ساز سایت.'),
            Forms\Components\Textarea::make('rfq_custom_code')
                ->label('کد سفارشی بخش استعلام این محصول (HTML/CSS)')
                ->rows(8)->maxLength(20000)->columnSpanFull()
                ->placeholder('<section><h2>استعلام {{title}}</h2>{{rfq_form}}</section>')
                ->helperText('خالی یعنی قالب پیش‌فرض سایت. جایگزین‌ها: {{rfq_form}} فرم واقعی استعلام، {{title}} عنوان همین محصول. با CSS ظاهر و جای بخش استعلام را عوض کن؛ PHP و اسکریپت اجرا نمی‌شود.'),
            self::toggle('related_enabled', 'نمایش محصولات مرتبط این محصول',
                'بخش «محصولات مرتبط و مکمل»؛ خاموش یعنی کامل حذف شود. خالی یعنی تنظیم شخصی‌ساز سایت.'),
            Forms\Components\Textarea::make('related_custom_code')
                ->label('کد سفارشی محصولات مرتبط این محصول (HTML/CSS)')
                ->rows(8)->maxLength(20000)->columnSpanFull()
                ->placeholder('<section><h2>محصولات مرتبط با {{title}}</h2>{{related}}</section>')
                ->helperText('خالی یعنی قالب پیش‌فرض سایت. جایگزین‌ها: {{related}} کارت‌های محصولات مرتبط، {{title}} عنوان همین محصول. با CSS ظاهر و جای بخش را عوض کن؛ PHP و اسکریپت اجرا نمی‌شود.'),
        ];
    }
}
