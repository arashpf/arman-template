<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تأیید دومرحله‌ای</title>
    <style>
        body{font-family:Tahoma,system-ui,sans-serif;background:#f8fafc;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
        .card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:32px;max-width:380px;width:92%;box-shadow:0 10px 30px rgb(0 0 0/.06)}
        h1{font-size:20px;margin:0 0 8px} p{color:#64748b;font-size:14px;line-height:1.9}
        input{width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:10px;font-size:18px;text-align:center;letter-spacing:4px;direction:ltr}
        button{width:100%;margin-top:16px;padding:12px;border:0;border-radius:10px;background:#d97706;color:#fff;font-size:15px;font-weight:bold;cursor:pointer}
        .error{color:#dc2626;font-size:13px;margin-top:10px}
    </style>
</head>
<body>
<div class="card">
    <h1>تأیید دومرحله‌ای</h1>
    <p>کد ۶ رقمی برنامه احراز هویت (Google Authenticator) یا یکی از کدهای بازیابی را وارد کنید.</p>
    <form method="POST" action="{{ route('two-factor.verify') }}">
        @csrf
        <input name="code" inputmode="numeric" autocomplete="one-time-code" autofocus required maxlength="32" placeholder="------">
        @error('code')<div class="error">{{ $message }}</div>@enderror
        <button type="submit">تأیید و ورود</button>
    </form>
</div>
</body>
</html>
