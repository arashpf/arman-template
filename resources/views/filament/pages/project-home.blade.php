<x-filament-panels::page>
    {{-- fix9: self-contained CSS (no uncompiled Tailwind) + no sidebar on home --}}
    <style>
        /* Hide Filament sidebar ONLY on project home; this style tag lives
           inside this page's view, so other admin pages keep the sidebar. */
        .fi-sidebar, .fi-sidebar-close-overlay, aside.fi-sidebar,
        .fi-layout > aside, .fi-topbar, header.fi-topbar,
        .fi-topbar-open-sidebar-btn, .fi-topbar-close-sidebar-btn { display: none !important; }
        .fi-simple-layout, .fi-simple-main-ctn, .fi-simple-main { max-width:none !important; width:100% !important; }
        .fi-main-ctn { padding-inline-start: 0 !important; margin-inline-start: 0 !important; }
        .fi-main { max-width: 1240px !important; margin-inline: auto !important; width: 100%; }
        .fi-page-header { display: none !important; }

        .ah { --ah-card:#fff; --ah-border:#e5e7eb; --ah-text:#111827; --ah-muted:#6b7280; --ah-soft:#f3f4f6;
              font-family:'Vazirmatn',ui-sans-serif,system-ui,sans-serif; color:var(--ah-text); padding:8px 4px 32px; }
        .dark .ah { --ah-card:rgba(255,255,255,.04); --ah-border:rgba(255,255,255,.1);
                    --ah-text:#f9fafb; --ah-muted:#9ca3af; --ah-soft:rgba(255,255,255,.05); }
        .ah-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:16px; margin-bottom:28px; }
        .ah-head h2 { font-size:30px; font-weight:900; margin:0 0 6px; letter-spacing:-.02em; }
        .ah-head p { margin:0; color:var(--ah-muted); font-size:15px; }
        .ah-new { display:inline-flex; align-items:center; gap:8px; background:#4f46e5; color:#fff !important;
                  font-weight:800; font-size:16px; padding:14px 26px; border-radius:14px; text-decoration:none;
                  box-shadow:0 10px 24px rgba(79,70,229,.35); transition:transform .15s, box-shadow .15s; }
        .ah-new:hover { transform:translateY(-2px); box-shadow:0 14px 30px rgba(79,70,229,.45); }
        .ah-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(290px,1fr)); gap:22px; }
        @media (min-width:1150px){ .ah-grid{ grid-template-columns:repeat(3,1fr); } }
        .ah-card { background:var(--ah-card); border:1px solid var(--ah-border); border-radius:20px;
                   overflow:hidden; display:flex; flex-direction:column;
                   transition:transform .15s, box-shadow .15s; }
        .ah-card:hover { transform:translateY(-4px); box-shadow:0 18px 36px rgba(0,0,0,.18); }
        .ah-preview { position:relative; height:150px; flex:none; }
        .ah-preview .bar1{position:absolute;top:22px;inset-inline-start:22px;width:55%;height:14px;border-radius:99px;background:rgba(255,255,255,.85)}
        .ah-preview .bar2{position:absolute;top:48px;inset-inline-start:22px;width:38%;height:10px;border-radius:99px;background:rgba(255,255,255,.5)}
        .ah-preview .btns{position:absolute;top:82px;inset-inline-start:22px;display:flex;gap:8px}
        .ah-preview .btns span{width:78px;height:28px;border-radius:9px;background:rgba(255,255,255,.92)}
        .ah-preview .btns span:last-child{background:transparent;border:2px solid rgba(255,255,255,.75)}
        .ah-status { position:absolute; bottom:14px; inset-inline-start:16px; background:rgba(0,0,0,.4);
                     color:#fff; font-size:12px; font-weight:800; padding:4px 12px; border-radius:99px; }
        .ah-body { padding:20px; display:flex; flex-direction:column; gap:5px; flex:1; }
        .ah-body h3 { font-size:19px; font-weight:900; margin:0; }
        .ah-meta { color:var(--ah-muted); font-size:14px; }
        .ah-domain { color:var(--ah-muted); font-size:13px; direction:ltr; text-align:end; }
        .ah-updated { color:var(--ah-muted); font-size:12px; opacity:.75; }
        .ah-open { margin-top:auto; padding-top:14px; }
        .ah-open button { width:100%; background:#4f46e5; color:#fff; border:0; cursor:pointer;
                          font-family:inherit; font-weight:800; font-size:15px; padding:12px;
                          border-radius:12px; transition:background .15s; }
        .ah-open button:hover { background:#4338ca; }
        .ah-add { border:2px dashed var(--ah-border); border-radius:20px; min-height:300px;
                  display:flex; flex-direction:column; align-items:center; justify-content:center; gap:10px;
                  text-align:center; padding:28px; text-decoration:none; color:var(--ah-text);
                  transition:border-color .15s, background .15s; }
        .ah-add:hover { border-color:#6366f1; background:var(--ah-soft); }
        .ah-add .plus { width:60px; height:60px; border-radius:50%; background:#4f46e5; color:#fff;
                        font-size:34px; line-height:58px; font-weight:300; }
        .ah-add strong { font-size:18px; font-weight:900; }
        .ah-add span { color:var(--ah-muted); font-size:14px; line-height:1.9; }
        .ah-steps { margin-top:36px; background:var(--ah-card); border:1px solid var(--ah-border);
                    border-radius:20px; padding:26px; }
        .ah-steps h3 { margin:0 0 20px; font-size:19px; font-weight:900; }
        .ah-steps ol { list-style:none; margin:0; padding:0; display:grid; gap:16px;
                       grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); }
        .ah-steps li { background:var(--ah-soft); border-radius:16px; padding:18px; }
        .ah-steps .num { width:34px; height:34px; border-radius:50%; background:#4f46e5; color:#fff;
                         font-weight:900; display:flex; align-items:center; justify-content:center; margin-bottom:12px; }
        .ah-steps strong { display:block; margin-bottom:5px; font-size:15px; }
        .ah-steps span { color:var(--ah-muted); font-size:13px; line-height:1.9; }
    </style>

    <div class="ah" dir="rtl">
        <div class="ah-head">
            <div>
                <h2>پروژه‌های سایت من</h2>
                <p>مثل فتوشاپ؛ اول پروژه را انتخاب کنید، بعد وارد ویرایش همان سایت شوید.</p>
            </div>
            <a class="ah-new" href="{{ $this->newSiteUrl() }}">＋ ساخت سایت جدید</a>
        </div>

        <div class="ah-grid">
            @foreach($this->projects() as $project)
                <article class="ah-card">
                    <div class="ah-preview" style="background:linear-gradient(135deg, {{ $project['primary'] }}, {{ $project['secondary'] }})">
                        <div class="bar1"></div><div class="bar2"></div>
                        <div class="btns"><span></span><span></span></div>
                        <span class="ah-status">{{ $project['status'] }}</span>
                    </div>
                    <div class="ah-body">
                        <h3>{{ $project['name'] }}</h3>
                        <div class="ah-meta">قالب {{ $project['theme'] }} • {{ $project['profile'] }}</div>
                        @if($project['domain'])
                            <div class="ah-domain">{{ $project['domain'] }}</div>
                        @endif
                        @if($project['updated'])
                            <div class="ah-updated">آخرین تغییر: {{ $project['updated'] }}</div>
                        @endif
                        <div class="ah-open">
                            <button type="button" wire:click="openProject({{ $project['id'] ?? 'null' }})">ورود و ویرایش</button>
                        </div>
                    </div>
                </article>
            @endforeach

            <a class="ah-add" href="{{ $this->newSiteUrl() }}">
                <span class="plus">+</span>
                <strong>ساخت سایت جدید</strong>
                <span>اطلاعات مهم، قالب، فیچرها، شخصی‌سازی و تحویل؛<br>مرحله‌به‌مرحله</span>
            </a>
        </div>

        <section class="ah-steps">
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
