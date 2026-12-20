<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>واردکننده وردپرس</title></head>
<body style="font-family: Tahoma, Arial, sans-serif; line-height: 1.9; max-width: 760px; margin: 40px auto; padding: 0 16px; color: #1f2937;">
    <h1>واردکننده وردپرس</h1>
    <p>فایل XML خروجی «ابزارها ← برون‌بری» وردپرس را بارگذاری کنید. برگه‌ها، مقاله‌ها و دسته‌بندی‌ها وارد می‌شوند؛
       وارد کردن دوباره همان فایل، رکوردها را به‌روز می‌کند و تکراری نمی‌سازد. کد و شورت‌کد اجرا نمی‌شود.</p>
    @if(session('success'))<p style="background:#ecfdf5;border:1px solid #a7f3d0;padding:12px;border-radius:8px;">{{ session('success') }}</p>@endif
    @if(session('error'))<p style="background:#fef2f2;border:1px solid #fecaca;padding:12px;border-radius:8px;">{{ session('error') }}</p>@endif
    @if($errors->any())<p style="background:#fef2f2;border:1px solid #fecaca;padding:12px;border-radius:8px;">{{ $errors->first() }}</p>@endif
    <form method="post" enctype="multipart/form-data" style="display:grid;gap:16px;">
        @csrf
        <label>فایل XML صادرات وردپرس
            <input type="file" name="xml" accept=".xml,text/xml,application/xml" required style="display:block;margin-top:6px;">
        </label>
        <label>وضعیت انتشار
            <select name="publish" style="display:block;margin-top:6px;padding:8px;">
                <option value="keep">طبق وضعیت وردپرس</option>
                <option value="publish">همه منتشر شوند</option>
                <option value="draft">همه پیش‌نویس شوند</option>
            </select>
        </label>
        <label><input type="checkbox" name="download_media" value="1"> دانلود رسانه‌های ارجاع‌شده (فقط از میزبان‌های مجاز، حداکثر ۵ مگابایت هر فایل)</label>
        <label>میزبان‌های مجاز رسانه (با کاما؛ خالی یعنی دامنه سایت وردپرس)
            <input type="text" name="media_hosts" placeholder="example.com" style="display:block;margin-top:6px;padding:8px;width:100%;">
        </label>
        <button type="submit" style="padding:12px;font-weight:bold;">شروع وارد کردن</button>
    </form>
    @if(!empty($report))
        <h2>گزارش وارد کردن</h2>
        <ul>
            <li>جدید: {{ $report['imported'] }}</li>
            <li>به‌روز شده: {{ $report['updated'] }}</li>
            <li>ردشده: {{ $report['skipped'] }}</li>
            <li>ناموفق: {{ $report['failed'] }}</li>
        </ul>
        @if(!empty($report['details']))
            <ul>@foreach($report['details'] as $detail)<li>{{ $detail }}</li>@endforeach</ul>
        @endif
    @endif
    <p><a href="/admin">بازگشت به پنل مدیریت</a></p>
</body>
</html>
