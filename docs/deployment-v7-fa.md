# استقرار آرمان v7 — Docker، Redis، صف، بکاپ و CDN

بدون وابستگی اجباری جدید: همه‌چیز با همان Laravel/Filament کار می‌کند و
Redis/Horizon/Octane فقط گزینه‌های production‌اند، نه پیش‌نیاز.

## استک آماده Docker

فایل‌ها: `Dockerfile` (چندمرحله‌ای: composer، ساخت asset با Vite، runtime
PHP-FPM سبک و non-root)، `docker-compose.yml` و `.dockerignore`.

سرویس‌ها: `web` (nginx روی پورت داخلی 8080)، `app` (PHP-FPM)، `db`
(MySQL 8.4، بدون پورت منتشرشده)، `redis` (با رمز و appendonly)،
`queue` (worker صف‌های default/mail/webhooks) و `scheduler`
(`schedule:work`). برای app/db/redis/web healthcheck تعریف شده و
volumeها: `app-storage`، `db-data`، `redis-data`.

```bash
cp .env.example .env
# در .env سرور این‌ها را با مقدار واقعی پر کنید (هرگز در گیت):
# APP_KEY, APP_URL=https://..., DB_DATABASE, DB_USERNAME, DB_PASSWORD,
# DB_ROOT_PASSWORD, REDIS_PASSWORD, SESSION_SECURE_COOKIE=true
docker compose build
ARMAN_RUN_MIGRATIONS=true docker compose up -d   # فقط اولین بار / هنگام آپدیت
docker compose ps                                 # همه healthy باشند
curl -s http://127.0.0.1:8080/up                  # سلامت Laravel
```

نکته‌ها و هشدارهای امنیتی:

- `APP_DEBUG=false` در compose قفل شده؛ در production هرگز true نکنید.
- پورت web را پشت ریورس‌پروکسی با TLS (Caddy/Nginx/Cloudflare) بگذارید و
  مستقیم با HTTP خام روی اینترنت منتشر نکنید. `APP_URL` باید https باشد.
- سکرت‌ها فقط در `.env` سرور یا secret manager؛ داخل تصویر و compose
  هیچ رمز واقعی نیست و `.dockerignore` فایل `.env` را از build حذف می‌کند.
- مایگریشن خودکار فقط با `ARMAN_RUN_MIGRATIONS=true` و فقط روی سرویس app
  اجرا می‌شود؛ قبل از آن بکاپ بگیرید.
- آپدیت: `docker compose build && ARMAN_RUN_MIGRATIONS=true docker compose up -d`
  و بعد `docker compose exec app php artisan queue:restart`.

## Redis، صف و اسکجولر (بدون Docker هم)

```dotenv
CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=<رمز قوی>
REDIS_PORT=6379
```

- worker: `php artisan queue:work redis --queue=default,mail,webhooks --tries=3 --timeout=120`
  زیر supervisor/systemd با `autorestart`؛ بعد از هر دیپلوی `queue:restart`.
- اسکجولر: یا `php artisan schedule:work` به‌صورت سرویس، یا cron یک‌دقیقه‌ای
  `* * * * * php /path/artisan schedule:run`. هر دو را هم‌زمان اجرا نکنید.
- **Horizon اختیاری است** و در این پروژه نصب نیست؛ اگر خواستید:
  `composer require laravel/horizon`، انتشار کانفیگ، و محدودکردن دسترسی
  داشبورد Horizon فقط به مدیر ارشد (Gate) — داشبورد را عمومی نگذارید.
  تا آن موقع همان `queue:work` + لاگ کافی است.

## بکاپ سازگار با S3

دیسک `s3` لاراول با هر ذخیره‌ساز سازگار با S3 کار می‌کند (AWS، MinIO،
ArvanCloud و…). متغیرها (بدون مقدار واقعی در گیت):

```dotenv
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=arman-backups
AWS_ENDPOINT=https://s3.example.com
AWS_USE_PATH_STYLE_ENDPOINT=true
```

- بکاپ دیتابیس + `storage/app` را زمان‌بندی کنید و نسخه‌ها را با lifecycle
  باکت (مثلاً نگهداری ۳۰ روز) مدیریت کنید؛ بکاپ را روی همان سرور تنها نگذارید.
- کلید S3 فقط روی همان باکت دسترسی داشته باشد (least privilege) و
  بازگردانی را دوره‌ای روی محیط آزمایشی تمرین کنید؛ بکاپ تست‌نشده بکاپ نیست.

## CDN رسانه

- ساده‌ترین مسیر: `FILESYSTEM_DISK=s3` برای رسانه‌ها + دامنه CDN جلوی باکت
  و تنظیم `AWS_URL=https://cdn.example.com` تا URL فایل‌ها از CDN بیاید.
- کش طولانی برای فایل‌های رسانه (`Cache-Control: public, max-age=31536000, immutable`)
  فقط وقتی نام فایل با تغییر محتوا عوض می‌شود؛ وگرنه purge بعد از آپلود لازم است.
- فایل‌های خصوصی (دانلود محصول، فاکتور) نباید از CDN عمومی سرو شوند؛
  برای آن‌ها URL امضاشده کوتاه‌عمر استفاده کنید.

## Octane / FrankenPHP (اختیاری، با احتیاط)

در این پروژه نصب نیستند و برای بیشتر سایت‌های مشتری لازم نیستند؛ PHP-FPM
+ OPcache + کش صفحه مهمان کافی است. اگر ترافیک بالا رفت:

- FrankenPHP می‌تواند جایگزین nginx+php-fpm شود (یک باینری، HTTPS خودکار)؛
  قبل از سوییچ، آپلود فایل، صف و اسکجولر را جدا نگه دارید.
- Octane (Swoole/RoadRunner) اپ را در حافظه نگه می‌دارد: state سراسری و
  singletonهای وابسته به درخواست می‌توانند بین درخواست‌ها نشت کنند؛
  حتماً روی staging با تست هم‌زمانی و چندسایته بررسی شود و
  `octane:reload` بعد از هر دیپلوی اجرا شود.
- در هر دو حالت سکرت‌ها از env می‌آیند و پورت داخلی را مستقیم منتشر نکنید.
