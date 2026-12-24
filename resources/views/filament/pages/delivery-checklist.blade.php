<x-filament-panels::page>
    @php
        $checklist = $this->getChecklist();
        $items = collect($checklist['items']);
        $pass = $items->where('status', 'pass')->count();
        $warn = $items->where('status', 'warn')->count();
        $fail = $items->where('status', 'fail')->count();
    @endphp
    <style>
        .dc-wrap{font-family:Vazirmatn,Tahoma,sans-serif}
        .dc-head{display:flex;flex-wrap:wrap;align-items:center;gap:18px;padding:22px;border-radius:20px;color:#fff;
            background:radial-gradient(700px 240px at 90% -60px,rgba(249,115,22,.5),transparent 60%),linear-gradient(135deg,#020617,#0f172a)}
        .dc-score{font-size:44px;font-weight:900;line-height:1}
        .dc-head p{margin:6px 0 0;color:#cbd5e1;font-size:14px}
        .dc-pills{display:flex;gap:10px;flex-wrap:wrap;margin-inline-start:auto}
        .dc-pill{padding:9px 15px;border-radius:999px;font-weight:900;font-size:13px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16)}
        .dc-bar{height:12px;border-radius:999px;background:rgba(255,255,255,.14);overflow:hidden;margin-top:16px}
        .dc-bar i{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#f97316,#22c55e)}
        .dc-list{display:grid;gap:10px;margin-top:16px}
        .dc-item{display:flex;align-items:center;gap:14px;padding:15px 18px;border-radius:16px;
            background:var(--dc-card,#fff);border:1px solid var(--dc-border,#e5e7eb)}
        .dark .dc-item{--dc-card:#111827;--dc-border:#1f2937}
        .dc-icon{width:40px;height:40px;flex:0 0 40px;display:grid;place-items:center;border-radius:50%;font-size:19px;font-weight:900}
        .dc-pass .dc-icon{background:#dcfce7;color:#15803d}
        .dc-warn .dc-icon{background:#fef3c7;color:#b45309}
        .dc-fail .dc-icon{background:#fee2e2;color:#b91c1c}
        .dc-item b{display:block;font-size:15px}
        .dc-item span{font-size:13px;opacity:.75}
        .dc-fix{margin-inline-start:auto;flex:0 0 auto;background:linear-gradient(135deg,#fb923c,#ea580c);color:#fff!important;
            text-decoration:none;font-weight:900;padding:11px 20px;border-radius:999px;border:0;cursor:pointer;font-family:inherit;font-size:14px;
            box-shadow:0 10px 22px rgba(234,88,12,.3)}
        .dc-fix:hover{filter:brightness(1.08)}
        .dc-links{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
        .dc-demo{display:inline-flex;align-items:center;gap:10px;background:#fff7ed;color:#9a3412;border:1px solid #fed7aa;font-weight:800;font-size:13px;padding:6px 8px 6px 14px;border-radius:999px}
        .dark .dc-demo{background:#431407;color:#fdba74;border-color:#7c2d12}
        .dc-del{background:linear-gradient(135deg,#f87171,#dc2626);color:#fff;border:0;cursor:pointer;font-family:inherit;font-weight:900;font-size:13px;padding:7px 14px;border-radius:999px}
        .dc-del:hover{filter:brightness(1.1)}
        .dc-done{margin-inline-start:auto;flex:0 0 auto;color:#15803d;font-weight:900;font-size:13px}
        @media(max-width:700px){.dc-item{flex-wrap:wrap}.dc-fix,.dc-done{margin-inline-start:54px}}
    </style>
    <div class="dc-wrap" dir="rtl">
        <div class="dc-head">
            <div>
                <div class="dc-score">{{ $checklist['score'] }}٪</div>
                <p>آمادگی تحویل سایت — هر مورد ناقص را با دکمه «درستش کن» همان‌جا کامل کنید؛ درست که شد خودش تیک سبز می‌خورد.</p>
            </div>
            <div class="dc-pills">
                <span class="dc-pill">✅ درست: {{ $pass }}</span>
                <span class="dc-pill">⚠️ ناقص: {{ $warn }}</span>
                <span class="dc-pill">❌ خطا: {{ $fail }}</span>
            </div>
        </div>
        <div class="dc-bar" role="progressbar" aria-valuenow="{{ $checklist['score'] }}" aria-valuemin="0" aria-valuemax="100">
            <i style="width:{{ $checklist['score'] }}%"></i>
        </div>
        <div class="dc-list">
            @foreach($checklist['items'] as $item)
                <div class="dc-item dc-{{ $item['status'] }}">
                    <span class="dc-icon" aria-hidden="true">{{ $item['status'] === 'pass' ? '✓' : ($item['status'] === 'warn' ? '!' : '×') }}</span>
                    <div>
                        <b>{{ $item['label'] }}</b>
                        <span>{{ $item['hint'] }}</span>
                        @if(!empty($item['links']))
                            <span class="dc-links">
                                @foreach($item['links'] as $link)
                                    <span class="dc-demo">{{ $link['label'] }}
                                        <button type="button" class="dc-del"
                                            wire:click="deleteDemo('{{ $link['type'] }}', {{ (int) $link['id'] }})"
                                            wire:confirm="«{{ $link['label'] }}» برای همیشه حذف شود؟">🗑 حذف</button>
                                    </span>
                                @endforeach
                            </span>
                        @endif
                    </div>
                    @if($item['status'] === 'pass')
                        <span class="dc-done">✓ کامل است</span>
                    @elseif(!empty($item['action']))
                        <button type="button" class="dc-fix" wire:click="mountAction('{{ $item['action'] }}')">درستش کن ←</button>
                    @elseif(!empty($item['url']))
                        <a class="dc-fix" href="{{ $item['url'] }}">درستش کن ←</a>
                    @endif
                </div>
            @endforeach
        </div>
        <p style="margin-top:16px;font-size:13px;opacity:.8">برای تحویل نهایی: اول «ست‌کردن دامنه مشتری» را بزنید، بعد «خروجی زیپ سایت» — زیپ مستقل همین سایت با پنل محدود مشتری (/customer) آماده نصب روی سرور مشتری است.</p>
    </div>
</x-filament-panels::page>
