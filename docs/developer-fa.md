# معماری و توسعه آرمان برای برنامه‌نویس‌ها

## ساختار اصلی

- `config/profiles.php` پروفایل‌های صنعت؛ `app/Services/ProfileApplier.php` اعمال آن‌ها.
- `config/modules.php` رجیستری ماژول‌ها؛ `app/Support/Modules.php` روشن/خاموش و هوک رویداد.
- `config/themes.php` قالب‌ها و پالت‌ها؛ `app/Support/Design.php` متغیرهای طراحی.
- `config/site_settings.php` تعریف همه تنظیمات؛ `app/Models/Setting.php` ذخیره، کش، رمزنگاری سکرت و پیش‌نمایش شخصی‌ساز.
- `app/Filament/Support/BlockSchemas.php` تعریف همه بلوک‌های صفحه‌ساز؛ رندر در `resources/views/front/partials/blocks.blade.php`.
- `app/Support/Commerce.php` حالت فروش؛ روت‌های سبد با middleware `commerce:direct` گیت می‌شوند.
- محتوای نمایشی (نمونه‌کار/تیم/FAQ/گواهی/خدمت) در مدل `ShowcaseItem` با ستون `type` است تا ماژول‌ها مستقل روشن/خاموش شوند.
- انواع محتوای سفارشی: `ContentType` + `ContentEntry` با فیلدهای JSON و نمایش عمومی `/content/{type}`.

## چرخه ساخت سایت مشتری جدید

1. نصب جدا از هسته یا سایت جدید در چندسایته؛ `php artisan arman:install --profile=industrial` (یا پروفایل مناسب).
2. در پنل، چک‌لیست «شروع سریع و سلامت سایت» را کامل کنید.
3. برند و گرافیک را در شخصی‌ساز تنظیم و پیش‌نمایش بگیرید.
4. برگه‌ها را با صفحه‌ساز و قالب آماده بسازید؛ منو و فوتر را بچینید.
5. محصول/خدمت/نمونه‌کار واقعی را وارد کنید؛ حالت فروش را بررسی کنید.
6. سئو، تماس، حالت تعمیرات و بکاپ را قبل از انتشار چک کنید.
7. برای مشتری بعدی مشابه، از «خروجی / ورودی سایت» پیکربندی را کلون کنید.

## ساخت قالب، ماژول و بلوک

```bash
php artisan make:arman-theme industrial-dark --name="صنعتی تیره"
php artisan make:arman-module warranty --name="گارانتی"
php artisan make:arman-block price_table --name="جدول قیمت"
```

- قالب جدید را به `config/themes.php` اضافه کنید؛ layout پیش‌فرض از شخصی‌ساز می‌آید و می‌توانید `home.blade.php` یا layout را override کنید.
- ماژول را به `config/modules.php` اضافه کنید، روت‌ها را با `middleware('module:key')` و ریسورس پنل را با `canAccess` گیت کنید. خاموش‌کردن ماژول نباید داده را حذف کند.
- بلوک جدید: فیلدها در `BlockSchemas` و رندر در `blocks.blade.php`؛ تنظیمات ظاهر مشترک خودکار اضافه می‌شود.
- هوک‌ها: `Modules::hook('order.paid', $order)` رویداد `arman.order.paid` را منتشر می‌کند؛ شنونده را در `AppServiceProvider` یا ماژول خودتان ثبت کنید.

## قراردادها

- بدون React و فریم‌ورک JS جدید؛ Blade + Tailwind + JS وانیل حداقلی.
- نامک‌ها فارسی‌پسند، پایدار و به‌ازای هر سایت یکتا هستند.
- سکرت‌ها هرگز در خروجی JSON، گیت یا چت نمی‌آیند.
- هر قابلیت جدید باید با ماژول یا تنظیم قابل خاموش‌کردن باشد و سایت تک‌سایته قبلی را نشکند.

## خروجی و ورودی سایت

```bash
php artisan arman:export site.json
php artisan arman:import site.json
php artisan arman:import site.json --force
```

تنظیمات، قالب، پروفایل، ماژول‌ها، منوها و برگه‌ها منتقل می‌شوند؛ مرچنت، رمزها، CSS و اسکریپت سفارشی منتقل نمی‌شوند. فایل‌های رسانه منتقل نمی‌شوند و تصویر برگه فقط با نام فایل به رسانه موجود مقصد وصل می‌شود.
