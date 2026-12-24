<x-filament-panels::page>
<style>
.arman-ov{--bd:rgba(128,128,128,.25);--card:rgba(128,128,128,.06);--mut:rgba(128,128,128,.95)}
.arman-ov *{box-sizing:border-box}
.arman-ov .hero{display:flex;flex-wrap:wrap;gap:14px;align-items:center;justify-content:space-between;border:1px solid var(--bd);border-radius:20px;padding:22px;background:linear-gradient(135deg,rgba(99,102,241,.18),rgba(6,182,212,.10))}
.arman-ov .hero h2{font-size:28px;font-weight:800;margin:0}
.arman-ov .meta{opacity:.75;margin-top:6px;font-size:14px}
.arman-ov .meta b{direction:ltr;unicode-bidi:embed}
.arman-ov .btns{display:flex;gap:10px;flex-wrap:wrap}
.arman-ov .btn{display:inline-block;padding:13px 22px;border-radius:13px;font-weight:800;text-decoration:none;background:#6366f1;color:#fff}
.arman-ov .btn.ghost{background:transparent;color:inherit;border:1px solid var(--bd)}
.arman-ov h3{font-size:19px;font-weight:800;margin:26px 0 12px}
.arman-ov .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:14px}
.arman-ov .card{display:block;border:1px solid var(--bd);border-radius:18px;padding:20px;background:var(--card);color:inherit;text-decoration:none;transition:.15s}
.arman-ov .card:hover{transform:translateY(-3px);border-color:#6366f1}
.arman-ov .card .ic{font-size:30px}
.arman-ov .card .t{font-size:17px;font-weight:800;margin:10px 0 5px}
.arman-ov .card .d{font-size:13.5px;opacity:.72;line-height:1.8}
.arman-ov .preview{border:1px solid var(--bd);border-radius:20px;overflow:hidden;background:#fff}
.arman-ov .preview iframe{width:100%;height:520px;border:0;display:block}
.arman-ov .check{border:1px solid var(--bd);border-radius:18px;padding:18px;background:var(--card)}
.arman-ov .bar{height:10px;border-radius:99px;background:rgba(128,128,128,.25);overflow:hidden;margin:10px 0 14px}
.arman-ov .bar i{display:block;height:100%;background:#22c55e}
.arman-ov .check ul{margin:0;padding:0;list-style:none;display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:8px;font-size:14px}
.arman-ov .check .hint{opacity:.65;font-size:12.5px}
</style>
<div class="arman-ov" dir="rtl">
    <div class="hero">
        <div>
            <h2>{{ $siteName }}</h2>
            <div class="meta">دامنه: <b>{{ $domain }}</b> &nbsp;•&nbsp; قالب: {{ $themeName }}</div>
            <div class="meta">از کارت‌های پایین هر بخش سایت را ویرایش کنید؛ نتیجه را در پیش‌نمایش زنده ببینید.</div>
        </div>
        <div class="btns">
            <a class="btn" href="{{ $siteUrl }}" target="_blank" rel="noopener">👁 مشاهده سایت</a>
            @if($mobilePreviewPath)
            <button class="btn ghost" type="button" onclick="navigator.clipboard&&navigator.clipboard.writeText(location.origin+'{{ $mobilePreviewPath }}');this.textContent='✅ لینک موبایل کپی شد'">📱 پیش‌نمایش موبایل</button>
            @endif
            <a class="btn ghost" href="{{ $customizerUrl }}">🎨 شخصی‌سازی ظاهر</a>
            <a class="btn ghost" href="{{ $projectsUrl }}">← همه پروژه‌ها</a>
        </div>
    </div>

    <h3>روی چه چیزی کار می‌کنید؟</h3>
    <div class="grid">
        @foreach($cards as $card)
            <a class="card" href="{{ $card['url'] }}">
                <div class="ic">{{ $card['icon'] }}</div>
                <div class="t">{{ $card['title'] }}</div>
                <div class="d">{{ $card['desc'] }}</div>
            </a>
        @endforeach
    </div>

    <h3>پیش‌نمایش زنده سایت</h3>
    <div class="preview"><iframe src="{{ $siteUrl }}" title="پیش‌نمایش سایت" loading="lazy"></iframe></div>

    <h3>چک‌لیست راه‌اندازی ({{ $done }} از {{ $total }})</h3>
    <div class="check">
        <div class="bar"><i style="width:{{ $total ? round($done * 100 / $total) : 0 }}%"></i></div>
        <ul>
            @foreach($checklist as $item)
                <li>{{ $item['done'] ? '✅' : '⬜' }} <strong>{{ $item['label'] }}</strong>
                    @unless($item['done'])<div class="hint">{{ $item['hint'] }}</div>@endunless
                </li>
            @endforeach
        </ul>
    </div>
</div>
</x-filament-panels::page>
