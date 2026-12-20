<!DOCTYPE html>
<html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>گواهی پایان دوره</title>
<style>body{font-family:Tahoma,Arial,sans-serif;text-align:center;padding:40px;color:#1f2937}.cert{border:4px double #b45309;border-radius:16px;padding:48px 32px;max-width:760px;margin:auto}h1{font-size:28px}.name{font-size:24px;font-weight:bold;margin:20px 0}@media print{button{display:none}}</style></head>
<body><div class="cert">
    <p>{{ $settings['site_name'] ?? config('app.name') }}</p>
    <h1>گواهی پایان دوره</h1>
    <p>بدین‌وسیله گواهی می‌شود</p>
    <p class="name">{{ $enrollment->name }}</p>
    <p>دوره «{{ $course->title }}» را با موفقیت به پایان رسانده است.</p>
    <p>تاریخ تکمیل: {{ optional($enrollment->completed_at)->format('Y/m/d') }} · کد گواهی: <b dir="ltr">{{ $enrollment->certificate_code }}</b></p>
    <button onclick="window.print()">چاپ گواهی</button>
</div></body></html>
