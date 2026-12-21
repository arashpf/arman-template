<?php
namespace App\Filament\Support;
use App\Models\CustomForm;
use App\Models\Media;
use App\Models\ReusableBlock;
use Filament\Forms;
/** Single source of truth for page-builder blocks (pages + reusable blocks). */
class BlockSchemas
{
    public static function blocks(): array
    {
        return array_map(
            fn (array $definition) => Forms\Components\Builder\Block::make($definition[0])
                ->label($definition[1])
                ->schema([...$definition[2], ...self::styleFields()]),
            self::definitions()
        );
    }
    public static function styleFields(): array
    {
        return [
            Forms\Components\Select::make('_bg')->label('پس‌زمینه بخش')->options([
                'none'=>'بدون پس‌زمینه','surface'=>'سطح/کارت','soft'=>'ملایم','primary'=>'رنگ اصلی','dark'=>'تیره',
            ])->default('none'),
            Forms\Components\Select::make('_padding')->label('فاصله عمودی')->options([
                'small'=>'کم','normal'=>'معمولی','large'=>'زیاد','none'=>'بدون فاصله',
            ])->default('normal'),
            Forms\Components\Select::make('_align')->label('تراز متن')->options([
                'right'=>'راست','center'=>'وسط','left'=>'چپ',
            ])->default('right'),
            Forms\Components\Select::make('_columns')->label('تعداد ستون')->options([
                '2'=>'۲','3'=>'۳','4'=>'۴',
            ])->default('3'),
            Forms\Components\Select::make('_width')->label('عرض بخش')->options([
                'normal'=>'معمولی','wide'=>'عریض','full'=>'تمام‌عرض','narrow'=>'باریک',
            ])->default('normal'),
            Forms\Components\Toggle::make('_hidden')->label('مخفی در سایت')
                ->helperText('بلوک در پنل می‌ماند ولی در سایت نمایش داده نمی‌شود.'),
            Forms\Components\Toggle::make('_hide_mobile')->label('مخفی در موبایل'),
            Forms\Components\Toggle::make('_hide_desktop')->label('مخفی در دسکتاپ'),
        ];
    }
    private static function mediaOptions(): \Closure
    {
        return fn () => Media::where('mime_type','like','image/%')
            ->where('mime_type','!=','image/svg+xml')->pluck('filename','id');
    }
    private static function items(array $fields, int $default = 3): Forms\Components\Repeater
    {
        return Forms\Components\Repeater::make('items')->label('موارد')->schema($fields)->defaultItems($default)->columnSpanFull()->reorderable()->cloneable()->collapsible();
    }
    private static function definitions(): array
    {
        return [
            ['hero','هیرو',[
                Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(190),
                Forms\Components\Textarea::make('subtitle')->label('زیرعنوان')->rows(2)->maxLength(500),
                Forms\Components\TextInput::make('button_text')->label('متن دکمه')->maxLength(60),
                Forms\Components\TextInput::make('button_url')->label('لینک دکمه')->maxLength(500),
                Forms\Components\Select::make('image_media_id')->label('تصویر')->searchable()->nullable()->options(self::mediaOptions()),
            ]],
            ['raw_code','کد خام (HTML/CSS/JS)',[
                Forms\Components\Textarea::make('code')->label('کد خام')->rows(12)->required()->columnSpanFull()
                    ->helperText('مثل Raw HTML وردپرس: HTML/CSS/JS مستقیم روی سایت اعمال می‌شود. PHP اجرا نمی‌شود.'),
            ]],
            ['text','متن',[
                Forms\Components\TextInput::make('title')->label('عنوان')->maxLength(190),
                Forms\Components\RichEditor::make('body')->label('متن')->required()->columnSpanFull(),
            ]],
            ['features','ویژگی‌ها',[
                Forms\Components\TextInput::make('title')->label('عنوان بخش')->maxLength(190),
                self::items([
                    Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(120),
                    Forms\Components\Textarea::make('text')->label('توضیح')->rows(2)->maxLength(500),
                ]),
            ]],
            ['services','خدمات',[
                Forms\Components\TextInput::make('title')->label('عنوان بخش')->maxLength(190),
                Forms\Components\Toggle::make('from_module')->label('خواندن خودکار از بخش خدمات'),
                self::items([
                    Forms\Components\TextInput::make('title')->label('عنوان خدمت')->required()->maxLength(120),
                    Forms\Components\Textarea::make('text')->label('توضیح')->rows(2)->maxLength(500),
                    Forms\Components\TextInput::make('url')->label('لینک')->maxLength(500),
                ]),
            ]],
            ['portfolio','نمونه‌کار / پروژه‌ها',[
                Forms\Components\TextInput::make('title')->label('عنوان بخش')->maxLength(190),
                Forms\Components\TextInput::make('limit')->label('تعداد نمایش')->numeric()->integer()->minValue(1)->maxValue(24)->default(6),
            ]],
            ['team','تیم / پزشکان / مدرس‌ها',[
                Forms\Components\TextInput::make('title')->label('عنوان بخش')->maxLength(190),
                Forms\Components\TextInput::make('limit')->label('تعداد نمایش')->numeric()->integer()->minValue(1)->maxValue(24)->default(8),
            ]],
            ['certificates','گواهی‌ها و مجوزها',[
                Forms\Components\TextInput::make('title')->label('عنوان بخش')->maxLength(190),
                Forms\Components\TextInput::make('limit')->label('تعداد نمایش')->numeric()->integer()->minValue(1)->maxValue(24)->default(8),
            ]],
            ['gallery','گالری',[
                Forms\Components\TextInput::make('title')->label('عنوان بخش')->maxLength(190),
                Forms\Components\Select::make('media_ids')->label('تصاویر')->multiple()->searchable()->options(self::mediaOptions()),
            ]],
            ['logos','لوگوی مشتریان',[
                Forms\Components\TextInput::make('title')->label('عنوان بخش')->maxLength(190),
                Forms\Components\Select::make('media_ids')->label('لوگوها')->multiple()->searchable()->options(self::mediaOptions()),
            ]],
            ['cta','دعوت به اقدام',[
                Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(190),
                Forms\Components\Textarea::make('text')->label('توضیح')->rows(2)->maxLength(500),
                Forms\Components\TextInput::make('button_text')->label('متن دکمه')->maxLength(60),
                Forms\Components\TextInput::make('button_url')->label('لینک دکمه')->maxLength(500),
            ]],
            ['testimonials','نظرات مشتریان',[
                Forms\Components\TextInput::make('title')->label('عنوان بخش')->maxLength(190),
                self::items([
                    Forms\Components\TextInput::make('name')->label('نام')->required()->maxLength(120),
                    Forms\Components\Textarea::make('text')->label('متن نظر')->required()->rows(3)->maxLength(1000),
                ], 2),
            ]],
            ['faq','پرسش‌های متداول',[
                Forms\Components\TextInput::make('title')->label('عنوان بخش')->maxLength(190),
                Forms\Components\Toggle::make('from_module')->label('خواندن خودکار از بخش FAQ'),
                self::items([
                    Forms\Components\TextInput::make('question')->label('پرسش')->required()->maxLength(255),
                    Forms\Components\Textarea::make('answer')->label('پاسخ')->required()->rows(3)->maxLength(2000),
                ], 2),
            ]],
            ['pricing','قیمت‌گذاری',[
                Forms\Components\TextInput::make('title')->label('عنوان بخش')->maxLength(190),
                self::items([
                    Forms\Components\TextInput::make('title')->label('نام پلن')->required()->maxLength(120),
                    Forms\Components\TextInput::make('price')->label('قیمت')->maxLength(60),
                    Forms\Components\Textarea::make('features')->label('ویژگی‌ها')->rows(3)->maxLength(1000),
                    Forms\Components\TextInput::make('button_url')->label('لینک دکمه')->maxLength(500),
                ], 2),
            ]],
            ['stats','آمار',[
                self::items([
                    Forms\Components\TextInput::make('value')->label('عدد')->required()->maxLength(30),
                    Forms\Components\TextInput::make('label')->label('برچسب')->required()->maxLength(120),
                ]),
            ]],
            ['process','فرایند کاری',[
                Forms\Components\TextInput::make('title')->label('عنوان بخش')->maxLength(190),
                self::items([
                    Forms\Components\TextInput::make('title')->label('مرحله')->required()->maxLength(120),
                    Forms\Components\Textarea::make('text')->label('توضیح')->rows(2)->maxLength(500),
                ], 4),
            ]],
            ['spec_table','جدول مشخصات فنی',[
                Forms\Components\TextInput::make('title')->label('عنوان بخش')->maxLength(190),
                self::items([
                    Forms\Components\TextInput::make('label')->label('مشخصه')->required()->maxLength(120),
                    Forms\Components\TextInput::make('value')->label('مقدار')->required()->maxLength(255),
                ], 4),
            ]],
            ['catalog_download','دانلود کاتالوگ',[
                Forms\Components\TextInput::make('title')->label('عنوان')->maxLength(190),
                Forms\Components\Textarea::make('text')->label('توضیح')->rows(2)->maxLength(500),
                Forms\Components\Select::make('media_id')->label('فایل کاتالوگ')->searchable()->nullable()
                    ->options(fn () => Media::pluck('filename','id')),
                Forms\Components\TextInput::make('button_text')->label('متن دکمه')->maxLength(60)->default('دانلود کاتالوگ'),
            ]],
            ['map_contact','نقشه و تماس',[
                Forms\Components\TextInput::make('title')->label('عنوان بخش')->maxLength(190),
                Forms\Components\Toggle::make('show_map')->label('نمایش نقشه')->default(true),
                Forms\Components\Toggle::make('show_contact')->label('نمایش اطلاعات تماس')->default(true),
            ]],
            ['countdown','شمارش معکوس رویداد',[
                Forms\Components\TextInput::make('title')->label('عنوان رویداد')->required()->maxLength(190),
                Forms\Components\DateTimePicker::make('ends_at')->label('زمان پایان')->required(),
                Forms\Components\TextInput::make('button_text')->label('متن دکمه')->maxLength(60),
                Forms\Components\TextInput::make('button_url')->label('لینک دکمه')->maxLength(500),
            ]],
            ['reusable','بلوک قابل استفاده مجدد',[
                Forms\Components\Select::make('reusable_block_id')->label('بلوک ذخیره‌شده')->required()->searchable()
                    ->options(fn () => ReusableBlock::where('is_active', true)->pluck('title','id')),
            ]],
            ['contact_form','فرم تماس',[
                Forms\Components\TextInput::make('title')->label('عنوان بخش')->maxLength(190),
                Forms\Components\Select::make('form_slug')->label('فرم دلخواه (اختیاری)')->nullable()->searchable()
                    ->options(fn () => CustomForm::where('is_active', true)->pluck('title','slug'))
                    ->helperText('خالی بماند تا فرم تماس پیش‌فرض نمایش داده شود.'),
            ]],
        ];
    }
}
