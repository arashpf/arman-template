<x-filament-panels::page>
    {{-- fix117 WebForge project home hero (logo integrated on dark, no white box) (large clear WF logo, filled hero): premium dark, browser-mock site cards.
         Self-contained CSS (no uncompiled Tailwind), no sidebar on home. --}}
    <style>
        .fi-sidebar,.fi-sidebar-close-overlay,aside.fi-sidebar,.fi-layout>aside,
        .fi-topbar,header.fi-topbar,.fi-topbar-open-sidebar-btn,
        .fi-topbar-close-sidebar-btn{display:none !important}
        .fi-simple-layout,.fi-simple-main-ctn,.fi-simple-main{max-width:none !important;width:100% !important;background:transparent !important;border:none !important;box-shadow:none !important;padding:0 !important}
        .fi-main-ctn{padding-inline-start:0 !important;margin-inline-start:0 !important}
        .fi-main{max-width:1320px !important;margin-inline:auto !important;width:100%}
        .fi-page-header{display:none !important}
        .wf{--line:rgba(255,255,255,.1);--muted:#94a3c8;--orange:#f97316;--orange2:#ea580c;--violet:#7c3aed;
            font-family:'Vazirmatn',ui-sans-serif,system-ui,sans-serif;color:#eef2ff;padding:10px 4px 40px}
        .wf-hero{position:relative;overflow:hidden;border:1px solid rgba(255,255,255,.16);border-radius:36px;
            padding:34px 40px 30px;margin-bottom:26px;isolation:isolate;
            background:
              radial-gradient(560px 340px at 12% 8%,rgba(124,58,237,.5),transparent 62%),
              radial-gradient(520px 320px at 88% 0%,rgba(249,115,22,.42),transparent 60%),
              radial-gradient(420px 300px at 55% 115%,rgba(14,165,233,.28),transparent 62%),
              linear-gradient(125deg,rgba(30,20,64,.96),rgba(13,18,36,.94) 48%,rgba(43,18,44,.96));
            box-shadow:0 44px 100px rgba(0,0,0,.58),inset 0 1px 0 rgba(255,255,255,.16)}
        .wf-hero:before{content:"";position:absolute;inset:0;z-index:-1;opacity:.55;
            background-image:linear-gradient(rgba(255,255,255,.055) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.055) 1px,transparent 1px);
            background-size:44px 44px;mask-image:linear-gradient(180deg,#000,transparent 92%)}
        .wf-hero:after{content:"";position:absolute;width:520px;height:520px;border-radius:50%;left:-190px;top:-300px;z-index:-1;
            border:1px solid rgba(167,139,250,.35);box-shadow:0 0 0 54px rgba(124,58,237,.07),0 0 0 118px rgba(249,115,22,.05)}
        .wf-hero-main{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(330px,.85fr);gap:34px;align-items:stretch}
        .wf-hero-copy{display:flex;flex-direction:column;justify-content:center;min-width:0}
        .wf-brand{display:flex;align-items:center;gap:14px;margin-bottom:18px}
        .wf-brand-mark{width:58px;height:58px;flex:none;display:grid;place-items:center;border-radius:18px;padding:7px;
            background:rgba(255,255,255,.06);
            box-shadow:0 16px 36px rgba(0,0,0,.38),0 0 0 1px rgba(255,255,255,.55),0 0 34px rgba(124,58,237,.45)}
        .wf-brand-mark img{width:100%;height:100%;object-fit:contain}
        .wf-brand b{font-size:27px;font-weight:900;letter-spacing:-.02em;display:block;line-height:1.35}
        .wf-brand span{color:#c3cdea;font-size:13px;font-weight:700}
        .wf-hero h2{font-size:clamp(42px,5.4vw,64px);font-weight:900;letter-spacing:-.03em;margin:0;line-height:1.3}
        .wf-hero h2 em{font-style:normal;background:linear-gradient(90deg,#fb923c,#f43f5e,#a78bfa);-webkit-background-clip:text;background-clip:text;color:transparent}
        .wf-hero-actions{display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-top:24px}
        .wf-new{display:inline-flex;align-items:center;gap:9px;color:#fff !important;text-decoration:none;
            font-weight:900;font-size:16px;padding:16px 30px;border-radius:16px;
            background:linear-gradient(135deg,#f97316,#ea580c);
            box-shadow:0 18px 40px rgba(234,88,12,.45),inset 0 1px 0 rgba(255,255,255,.45);transition:transform .18s,box-shadow .18s}
        .wf-new:hover{transform:translateY(-3px);box-shadow:0 22px 46px rgba(255,106,26,.52)}
        .wf-chip{display:inline-flex;align-items:center;gap:8px;border:1px solid rgba(255,255,255,.16);border-radius:99px;
            padding:10px 16px;color:#dbe4ff;background:rgba(255,255,255,.07);backdrop-filter:blur(10px);font-size:13px;font-weight:800}
        .wf-chip i{width:8px;height:8px;border-radius:50%;background:#34d399;box-shadow:0 0 16px #34d399}
        .wf-logo-stage{position:relative;min-height:300px;display:flex;align-items:center;justify-content:center}
        .wf-orbit{position:absolute;width:340px;height:340px;border-radius:50%;border:1px dashed rgba(167,139,250,.45);
            animation:wfspin 26s linear infinite}
        .wf-orbit:before,.wf-orbit:after{content:"";position:absolute;width:12px;height:12px;border-radius:50%;
            background:#f97316;box-shadow:0 0 22px #f97316;top:18px;left:52px}
        .wf-orbit:after{background:#a78bfa;box-shadow:0 0 22px #a78bfa;top:auto;left:auto;bottom:26px;right:38px}
        @keyframes wfspin{to{transform:rotate(360deg)}}
        .wf-glow{position:absolute;width:320px;height:220px;border-radius:50%;filter:blur(46px);
            background:radial-gradient(circle,rgba(147,51,234,.75),rgba(249,115,22,.35) 55%,transparent 72%)}
        .wf-logo{position:relative;z-index:2;width:min(100%,400px);height:auto;object-fit:contain;
            filter:drop-shadow(0 26px 34px rgba(0,0,0,.55)) drop-shadow(0 0 26px rgba(147,51,234,.5))}
        .wf-float{position:absolute;z-index:3;display:flex;align-items:center;gap:8px;padding:10px 15px;border-radius:14px;
            background:rgba(13,18,36,.72);border:1px solid rgba(255,255,255,.2);backdrop-filter:blur(12px);
            font-size:12.5px;font-weight:900;box-shadow:0 18px 40px rgba(0,0,0,.45)}
        .wf-float i{width:8px;height:8px;border-radius:50%;background:#34d399;box-shadow:0 0 14px #34d399}
        .wf-float.f1{top:16px;inset-inline-start:6px}.wf-float.f2{bottom:34px;inset-inline-end:2px}
        .wf-float.f3{bottom:-4px;inset-inline-start:26px}
        .wf-float.f2 i{background:#fb923c;box-shadow:0 0 14px #fb923c}
        .wf-float.f3 i{background:#a78bfa;box-shadow:0 0 14px #a78bfa}
        .wf-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-top:22px}
        .wf-stat{position:relative;overflow:hidden;border:1px solid rgba(255,255,255,.15);border-radius:20px;padding:18px 22px;min-width:0;
            background:linear-gradient(135deg,rgba(255,255,255,.11),rgba(255,255,255,.035));backdrop-filter:blur(12px);
            box-shadow:inset 0 1px 0 rgba(255,255,255,.12)}
        .wf-stat:before{content:"";position:absolute;inset-inline-start:0;top:0;bottom:0;width:4px;background:linear-gradient(180deg,#fb923c,#f43f5e)}
        .wf-stat:nth-child(2):before{background:linear-gradient(180deg,#a78bfa,#4f46e5)}
        .wf-stat:nth-child(3):before{background:linear-gradient(180deg,#38bdf8,#2563eb)}
        .wf-stat b{font-size:34px;font-weight:900;display:block;line-height:1.25}
        .wf-stat span{color:#aebadd;font-size:12.5px;font-weight:800}
        .wf-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:24px}
        @media(min-width:1180px){.wf-grid{grid-template-columns:repeat(3,1fr)}}
        .wf-card{position:relative;border:1px solid rgba(255,255,255,.11);border-radius:28px;overflow:hidden;display:flex;flex-direction:column;
            background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.02));
            box-shadow:0 30px 70px rgba(0,0,0,.5);transition:transform .3s,box-shadow .3s,border-color .3s}
        .wf-card:hover{transform:translateY(-8px);border-color:rgba(249,115,22,.55);box-shadow:0 44px 90px rgba(0,0,0,.6),0 0 0 1px rgba(249,115,22,.25)}
        .wf-card:after{content:"";position:absolute;inset:0;pointer-events:none;opacity:0;transition:opacity .25s;
            background:linear-gradient(115deg,transparent 30%,rgba(255,255,255,.09) 48%,transparent 62%)}
        .wf-card:hover:after{opacity:1}
        .wf-browser{height:188px;flex:none;position:relative;padding:14px}
        .wf-window{height:100%;border-radius:16px;background:rgba(7,11,22,.55);border:1px solid rgba(255,255,255,.22);
            backdrop-filter:blur(3px);overflow:hidden;display:flex;flex-direction:column}
        .wf-bar{display:flex;align-items:center;gap:6px;padding:9px 12px;border-bottom:1px solid rgba(255,255,255,.14);direction:ltr}
        .wf-bar i{width:9px;height:9px;border-radius:50%;background:rgba(255,255,255,.75)}
        .wf-bar i:first-child{background:#fb7185}.wf-bar i:nth-child(2){background:#fbbf24}.wf-bar i:nth-child(3){background:#34d399}
        .wf-url{margin-left:8px;flex:1;background:rgba(255,255,255,.14);border-radius:99px;color:#e2e8f0;
            font-size:11px;padding:3px 12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .wf-mock{flex:1;padding:16px 18px;position:relative}
        .wf-mock .t1{width:58%;height:15px;border-radius:99px;background:rgba(255,255,255,.92)}
        .wf-mock .t2{width:40%;height:10px;border-radius:99px;background:rgba(255,255,255,.5);margin-top:10px}
        .wf-mock .row{display:flex;gap:8px;margin-top:16px}
        .wf-mock .row span{width:82px;height:29px;border-radius:10px;background:#fff}
        .wf-mock .row span:last-child{background:transparent;border:2px solid rgba(255,255,255,.75)}
        .wf-mock .cards{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:16px}
        .wf-mock .cards i{height:34px;border-radius:10px;background:rgba(255,255,255,.2);border:1px solid rgba(255,255,255,.25)}
        .wf-status{position:absolute;bottom:24px;inset-inline-start:26px;background:rgba(0,0,0,.48);color:#fff;
            font-size:12px;font-weight:800;padding:5px 14px;border-radius:99px;border:1px solid rgba(255,255,255,.25)}
        .wf-body{padding:22px 24px 24px;display:flex;flex-direction:column;gap:6px;flex:1}
        .wf-body h3{font-size:21px;font-weight:900;margin:0;letter-spacing:-.01em}
        .wf-meta{color:var(--muted);font-size:14px;font-weight:600}
        .wf-domain{color:#ffc79a;font-size:13px;direction:ltr;text-align:end;font-weight:700}
        .wf-updated{color:var(--muted);font-size:12px;opacity:.8}
        .wf-open{margin-top:auto;padding-top:16px}
        .wf-open button{width:100%;border:0;cursor:pointer;font-family:inherit;font-weight:900;font-size:15.5px;
            padding:14px;border-radius:14px;color:#fff;background:linear-gradient(135deg,#f97316,#ea580c);
            box-shadow:0 18px 40px rgba(234,88,12,.45),inset 0 1px 0 rgba(255,255,255,.45);transition:transform .16s,box-shadow .16s}
        .wf-open button:hover{transform:translateY(-2px);box-shadow:0 17px 36px rgba(255,106,26,.46)}
        .wf-add{border:2px dashed rgba(249,115,22,.45);border-radius:28px;min-height:340px;display:flex;flex-direction:column;
            align-items:center;justify-content:center;gap:12px;text-align:center;padding:30px;text-decoration:none;color:#f5f7fc;
            background:rgba(249,115,22,.05);
            transition:border-color .18s,transform .18s}
        .wf-add:hover{background:rgba(249,115,22,.11);transform:translateY(-8px)}
        .wf-add .plus{width:86px;height:86px;border-radius:50%;display:grid;place-items:center;font-size:36px;font-weight:300;color:#fff;
            background:linear-gradient(135deg,#f97316,#7c3aed);box-shadow:0 22px 48px rgba(234,88,12,.45)}
        .wf-add strong{font-size:19px;font-weight:900}
        .wf-add span{color:var(--muted);font-size:14px;line-height:2}

        .wf-browser{height:232px}
        .wf-site{flex:1;background:#f7f3ec;color:#1c2438;display:flex;flex-direction:column;overflow:hidden}
        .wf-site-head{display:flex;align-items:center;gap:10px;background:#fff;padding:9px 14px;border-bottom:1px solid #f1e3d3}
        .wf-site-head .lg{width:26px;height:26px;border-radius:8px;background:linear-gradient(135deg,var(--orange),#ffb03a);flex:none}
        .wf-site-head .nv{display:flex;gap:7px;flex:1}.wf-site-head .nv i{height:7px;border-radius:99px;background:#cbd5e1}
        .wf-site-head .cta{background:var(--orange);color:#fff;font-size:10px;font-weight:900;border-radius:99px;padding:5px 12px;white-space:nowrap}
        .wf-site-hero{flex:1;display:flex;align-items:center;gap:14px;padding:14px 18px;
            background:radial-gradient(300px 160px at 85% 0%,rgba(255,154,61,.35),transparent 65%),linear-gradient(135deg,#fff7ed,#ffedd5)}
        .wf-site-hero h4{margin:0 0 7px;font-size:16px;font-weight:900;line-height:1.7;color:#172033}
        .wf-site-hero p{margin:0;font-size:10.5px;color:#64748b;line-height:1.9}
        .wf-machine{flex:none;width:104px;height:88px}
        .wf-strip{display:flex;gap:8px;padding:12px 16px;background:#1c2438}
        .wf-strip span{flex:1;text-align:center;color:#fdba74;font-size:10.5px;font-weight:700;border:1px solid rgba(253,186,116,.3);border-radius:9px;padding:7px 2px;white-space:nowrap;overflow:hidden}
        .wf-prog{height:7px;border-radius:99px;background:rgba(255,255,255,.1);overflow:hidden;margin-top:10px}
        .wf-prog i{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#f97316,#f43f5e)}
        .wf-steps{margin-top:30px;border:1px solid var(--line);border-radius:28px;padding:30px;
            background:rgba(13,18,36,.78);box-shadow:0 30px 70px rgba(0,0,0,.45)}
        .wf-steps h3{margin:0 0 22px;font-size:20px;font-weight:900}
        .wf-steps ol{list-style:none;margin:0;padding:0;display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(185px,1fr))}
        .wf-steps li{background:rgba(255,255,255,.04);border:1px solid var(--line);border-radius:18px;padding:19px;transition:transform .18s,border-color .18s}
        .wf-steps li:hover{transform:translateY(-3px);border-color:rgba(255,154,61,.38)}
        .wf-steps .num{width:36px;height:36px;border-radius:12px;color:#fff;font-weight:900;display:grid;place-items:center;margin-bottom:13px;
            background:linear-gradient(135deg,#f97316,#7c3aed);box-shadow:0 14px 30px rgba(234,88,12,.4)}
        .wf-steps strong{display:block;margin-bottom:6px;font-size:15px}
        .wf-steps span{color:var(--muted);font-size:13px;line-height:2}
        @media(max-width:900px){.wf-hero-main{grid-template-columns:1fr}.wf-logo-stage{min-height:250px}.wf-logo{height:160px}}
        @media(max-width:640px){.wf-hero{padding:24px 20px}.wf-new{width:100%;justify-content:center}.wf-stats{grid-template-columns:1fr}.wf-logo{height:140px}}
        @media(prefers-reduced-motion:reduce){.wf-card,.wf-new,.wf-open button,.wf-add{transition:none}.wf-card:hover,.wf-new:hover,.wf-add:hover{transform:none}}
    </style>

    @php($projects = $this->projects())
    <div class="wf" dir="rtl">
        <section class="wf-hero">
            <div class="wf-hero-main">
                <div class="wf-hero-copy">
                    <div class="wf-brand">
                        <span class="wf-brand-mark"><img src="{{ asset('images/webforge-logo.png') }}" alt="لوگوی وب‌فورج"></span>
                        <div><b>وب‌فورج</b><span>استودیو ساخت سایت حرفه‌ای</span></div>
                    </div>
                    <h2>پروژه‌های <em>سایت من</em></h2>
                    <div class="wf-hero-actions">
                        <a class="wf-new" href="{{ $this->newSiteUrl() }}">＋ ساخت سایت جدید</a>
                        <span class="wf-chip"><i></i> پنل سازنده وب‌فورج</span>
                    </div>
                </div>
                <div class="wf-logo-stage" aria-label="لوگوی وب‌فورج">
                    <span class="wf-glow"></span><span class="wf-orbit"></span>
                    <img class="wf-logo" src="{{ asset('images/webforge-logo.png') }}" alt="لوگوی وب‌فورج">
                    <span class="wf-float f1"><i></i> قالب‌های حرفه‌ای</span>
                    <span class="wf-float f2"><i></i> پنل مشتری مستقل</span>
                    <span class="wf-float f3"><i></i> خروجی زیپ آماده تحویل</span>
                </div>
            </div>
            <div class="wf-stats">
                <div class="wf-stat"><b>{{ count($projects) }}</b><span>پروژه سایت</span></div>
                <div class="wf-stat"><b>{{ collect($projects)->whereNotNull('domain')->count() }}</b><span>دامنه ست‌شده</span></div>
                <div class="wf-stat"><b>۵ مرحله</b><span>تا تحویل مشتری</span></div>
            </div>
        </section>

        <div class="wf-grid">
            @foreach($projects as $project)
                <article class="wf-card">
                    <div class="wf-browser" style="background:linear-gradient(135deg, {{ $project['primary'] }}, {{ $project['secondary'] }})">
                        <div class="wf-window">
                            <div class="wf-bar"><i></i><i></i><i></i>
                                <span class="wf-url">{{ $project['domain'] ?: 'پیش‌نمایش سایت' }}</span>
                            </div>
                            <div class="wf-site">
                                <div class="wf-site-head"><span class="lg"></span>
                                    <span class="nv"><i style="width:34px"></i><i style="width:26px"></i><i style="width:30px"></i></span>
                                    <span class="cta">استعلام قیمت</span></div>
                                <div class="wf-site-hero">
                                    <div><h4>{{ $project['name'] }}</h4><p>سایت حرفه‌ای، پنل مشتری مستقل و خروجی آماده تحویل</p></div>
                                    <svg class="wf-machine" viewBox="0 0 120 100" aria-hidden="true"><path d="M18 78 42 34h34l16 44z" fill="#f59e0b"/><path d="M42 34 58 14h22l-4 20z" fill="#fbbf24"/><rect x="12" y="78" width="96" height="10" rx="5" fill="#334155"/><circle cx="38" cy="62" r="10" fill="#fff7ed"/><circle cx="76" cy="62" r="10" fill="#fff7ed"/><path d="M88 44l18-16 6 8-18 14z" fill="#ea580c"/></svg>
                                </div>
                                <div class="wf-strip"><span>محصولات</span><span>دسته‌بندی‌ها</span><span>مقاله‌ها</span><span>تماس</span></div>
                            </div>
                        </div>
                        <span class="wf-status">{{ $project['status'] }}</span>
                    </div>
                    <div class="wf-body">
                        <h3>{{ $project['name'] }}</h3>
                        <div class="wf-meta">قالب {{ $project['theme'] }} • {{ $project['profile'] }}</div>
                        @if($project['domain'])
                            <div class="wf-domain">{{ $project['domain'] }}</div>
                        @endif
                        @if($project['updated'])
                            <div class="wf-updated">آخرین تغییر: {{ $project['updated'] }}</div>
                        @endif
                        <div class="wf-prog" title="وضعیت دامنه"><i style="width:{{ $project['domain'] ? 100 : 45 }}%"></i></div>
                        <div class="wf-open">
                            <button type="button" wire:click="openProject({{ $project['id'] ?? 'null' }})">ورود و ویرایش ←</button>
                        </div>
                    </div>
                </article>
            @endforeach

            <a class="wf-add" href="{{ $this->newSiteUrl() }}">
                <span class="plus">+</span>
                <strong>ساخت سایت جدید</strong>
                <span>اطلاعات مهم، قالب، فیچرها، شخصی‌سازی و تحویل؛<br>مرحله‌به‌مرحله و حرفه‌ای</span>
            </a>
        </div>

        <section class="wf-steps">
            <h3>ساخت سایت جدید، در ۵ مرحله واضح</h3>
            <ol>
                @foreach($this->steps() as $i => $step)
                    <li>
                        <span class="num">{{ $i + 1 }}</span>
                        <strong>{{ $step['title'] }}</strong>
                        <span>{{ $step['desc'] }}</span>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</x-filament-panels::page>
