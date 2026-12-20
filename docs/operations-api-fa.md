# بکاپ، به‌روزرسانی و API

## بکاپ و بازگردانی
- ساخت بکاپ: پنل «سیستم ← وضعیت سیستم و بکاپ» یا `php artisan arman:backup`
- بکاپ شامل دیتابیس SQLite (یا dump MySQL اگر `mysqldump` موجود باشد) و فایل‌های آپلودی است و در `storage/app/backups` ذخیره می‌شود.
- دانلود بکاپ فقط برای مدیر ارشد از همان صفحه ممکن است.
- بازگردانی فقط از CLI و با تأیید صریح: `php artisan arman:restore arman-backup-YYYYMMDD-HHMMSS.zip` — قبل از بازگردانی، بکاپ ایمنی از وضعیت فعلی گرفته می‌شود.

## به‌روزرسانی
- صفحه وضعیت سیستم نسخه فعلی و آخرین نسخه GitHub Releases را نشان می‌دهد (با کش ۶ ساعته و خطای امن).
- `php artisan arman:update --check` فقط بررسی می‌کند.
- `php artisan arman:update` اول بکاپ می‌گیرد، بعد migrate و پاک‌سازی کش. با `--pull` کد جدید با `git pull --ff-only` گرفته می‌شود؛ اجرای خودکار از وب عمداً وجود ندارد.

## ریدایرکت و لاگ فعالیت
ریدایرکت‌های 301/302 از پنل «سیستم ← ریدایرکت‌ها» مدیریت می‌شوند و تعداد بازدیدشان شمرده می‌شود. ساخت/ویرایش/حذف محتوا و ورود کاربران در «لاگ فعالیت» ثبت می‌شود.

## API
خواندن عمومی (فقط محتوای منتشرشده):
```
GET /api/articles?per_page=15
GET /api/articles/{slug}
GET /api/products
GET /api/products/{slug}
GET /api/pages
```
نوشتن با توکن Bearer (پیش‌نویس ساخته می‌شود مگر `is_published` بفرستید):
```
php artisan arman:api-token admin@example.com
POST /api/articles   {"title":"...","body":"..."}
POST /api/products   {"title":"...","price":100000}
POST /api/pages      {"title":"...","body":"..."}
```
توکن فقط به‌صورت هش SHA-256 ذخیره می‌شود و مقدار خام یک بار نمایش داده می‌شود. ماژول API از پنل قابل خاموش‌کردن است.
