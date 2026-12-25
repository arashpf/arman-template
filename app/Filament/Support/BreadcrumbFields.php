<?php
namespace App\Filament\Support;

use App\Support\BreadcrumbSettings;
use Filament\Forms;

/**
 * fix68/69: per-page breadcrumb controls in the record's own edit form.
 * Plain text breadcrumb (like before, no framed bar); place it anywhere
 * with the mini drag canvas / X-Y percent, font size percent and font
 * type. Empty = «پیش‌فرض سایت». Same form in customer panel.
 */
class BreadcrumbFields
{
    public static function make(string $noun): array
    {
        return [
            Forms\Components\Select::make('breadcrumb_enabled')
                ->label("نمایش مسیر صفحه این {$noun}")
                ->options(['1' => 'روشن', '0' => 'خاموش'])
                ->nullable()->placeholder('پیش‌فرض سایت')
                ->helperText('فقط برای همین صفحه؛ خالی یعنی تنظیم شخصی‌ساز سایت.'),
            Forms\Components\Select::make('breadcrumb_position')
                ->label("جای مسیر صفحه این {$noun}")
                ->options(BreadcrumbSettings::POSITIONS)
                ->nullable()->placeholder('پیش‌فرض سایت')
                ->helperText('اگر جای آزاد پایین را تنظیم کنی، همان جای آزاد اعمال می‌شود.'),
            Forms\Components\Select::make('breadcrumb_font_family')
                ->label("نوع فونت مسیر صفحه این {$noun}")
                ->options(BreadcrumbSettings::FONTS)
                ->nullable()->placeholder('پیش‌فرض سایت')
                ->helperText('فقط برای همین صفحه؛ خالی یعنی فونت سایت.'),
            Forms\Components\Hidden::make('breadcrumb_font_size'), // legacy preset, preserved on save
            Forms\Components\Hidden::make('breadcrumb_x_percent')
                ->rules(['nullable','integer','min:0','max:100']),
            Forms\Components\Hidden::make('breadcrumb_y_percent')
                ->rules(['nullable','integer','min:0','max:100']),
            Forms\Components\Hidden::make('breadcrumb_font_percent')
                ->rules(['nullable','integer','min:50','max:200']),
            Forms\Components\ViewField::make('breadcrumb_free_editor')
                ->label("اندازه فونت مسیر صفحه این {$noun} و جای آزاد — بکش و رها کن")
                ->view('filament.forms.breadcrumb-free-editor')
                ->dehydrated(false)->columnSpanFull(),
            // fix72: custom breadcrumb template code for this page
            Forms\Components\Textarea::make('breadcrumb_custom_code')
                ->label("کد سفارشی مسیر صفحه این {$noun} (HTML/CSS)")
                ->rows(6)->maxLength(20000)->columnSpanFull()
                ->placeholder('<div style="text-align:right;font-size:15px">{{breadcrumb}}</div>')
                ->helperText('خالی یعنی قالب پیش‌فرض. {{breadcrumb}} یعنی لینک‌های مسیر، {{home_url}} لینک خانه، {{current_title}} عنوان همین صفحه. با CSS می‌توانی جایش را هم عوض کنی؛ PHP و اسکریپت اجرا نمی‌شود.'),
        ];
    }
}
