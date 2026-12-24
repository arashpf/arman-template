<x-filament-panels::page>
    @php
        $s = $this->getStats();
        $can = $s['can'] ?? [];
        $link = function (?string $name) {
            if (!$name) return null;
            try { return route($name); } catch (\Throwable) { return null; }
        };
        $cards = [];
        if ($can['orders'] ?? false) {
            $cards[] = ['🛒', 'سفارش‌های موفق', number_format($s['successful_orders']), '#2563eb'];
            if ($can['reports'] ?? false) {
                $cards[] = ['💰', 'مبلغ سفارش‌ها (تومان)', number_format($s['revenue']), '#059669'];
            }
        }
        if ($can['products'] ?? false) {
            $cards[] = ['🏷️', 'تعداد محصولات', number_format($s['products']), '#7c3aed'];
        }
        if ($can['customers'] ?? false) {
            $cards[] = ['👥', 'مشتریان', number_format($s['customers']), '#db2777'];
        }
        $maxBucket = max(1, ...array_map(fn ($b) => $b['count'], $s['buckets'] ?: [['count' => 0]]));
    @endphp

    <div class="arman-hero">
        <div>
            <h2>{{ $s['site'] ?? 'سایت شما' }}</h2>
            <p>پیشخوان مدیریت سایت شما
                @if($s['domain']) — <span class="domain">{{ $s['domain'] }}</span>@endif
            </p>
        </div>
        <div class="arman-actions">
            @if($can['orders'] ?? false)
                <a class="arman-action" href="{{ $link('filament.customer.resources.orders.index') }}">سفارش‌های ثبت شده</a>
            @endif
            @if($can['products'] ?? false)
                <a class="arman-action" href="{{ $link('filament.customer.resources.products.index') }}">لیست محصولات</a>
            @endif
            <a class="arman-action ghost" href="{{ url('/') }}" target="_blank" rel="noopener">مشاهده سایت ↗</a>
        </div>
    </div>

    @if(!empty($s['steps']))
        <section style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.09);border-radius:16px;padding:20px;margin-top:18px">
            <h3 style="margin:0 0 14px">مراحل فعال‌سازی فروشگاه</h3>
            <div style="display:grid;gap:10px">
                @foreach($s['steps'] as $i => [$label, $hint, $done, $route])
                    <div style="display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap">
                        <div style="display:flex;gap:12px;align-items:center">
                            <span style="width:30px;height:30px;border-radius:50%;display:grid;place-items:center;font-weight:900;color:#fff;background:{{ $done ? '#16a34a' : '#0e7490' }}">{{ $done ? '✓' : $i + 1 }}</span>
                            <div>
                                <strong>{{ $label }}</strong>
                                <div style="opacity:.75;font-size:13px">{{ $hint }}</div>
                            </div>
                        </div>
                        @if($route && $link($route))
                            <a href="{{ $link($route) }}" style="color:#fb923c;font-weight:800;text-decoration:none">{{ $done ? 'ویرایش' : 'انجام بده' }} ←</a>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if($cards !== [])
        <div class="arman-stats" style="margin-top:18px">
            @foreach($cards as [$icon, $label, $value, $accent])
                <div class="arman-stat" style="--accent: {{ $accent }}">
                    <div class="icon">{{ $icon }}</div>
                    <div class="label">{{ $label }}</div>
                    <div class="value">{{ $value }}</div>
                </div>
            @endforeach
        </div>
    @endif

    @if(($can['orders'] ?? false) && !empty($s['buckets']))
        <section style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.09);border-radius:16px;padding:20px;margin-top:18px">
            <h3 style="margin:0 0 4px">{{ ($can['reports'] ?? false) ? 'تعداد و مبلغ سفارش‌ها' : 'تعداد سفارش‌ها' }}</h3>
            <p style="margin:0 0 16px;opacity:.7;font-size:13px">۳۰ روز اخیر</p>
            <div style="display:grid;gap:14px">
                @foreach($s['buckets'] as $b)
                    <div>
                        <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
                            <span><span style="display:inline-block;width:11px;height:11px;border-radius:3px;background:{{ $b['color'] }}"></span>
                                {{ $b['label'] }}</span>
                            <strong>{{ number_format($b['count']) }} سفارش @if($b['amount'] !== null) — {{ number_format($b['amount']) }} تومان @endif</strong>
                        </div>
                        <div style="height:9px;border-radius:99px;background:rgba(255,255,255,.08);margin-top:6px;overflow:hidden">
                            <div style="height:100%;border-radius:99px;background:{{ $b['color'] }};width:{{ max(2, round($b['count'] / $maxBucket * 100)) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.09);border-radius:16px;padding:20px;margin-top:18px">
        <h3 style="margin:0 0 8px">آموزش‌های کار با پنل فروشگاه</h3>
        <p style="margin:0;opacity:.85;line-height:2">از بخش «راهنما» در منو، آموزش کوتاه هر بخش را ببینید؛
            برای شروع، تنظیمات عمومی را کامل و اولین محصول را اضافه کنید.</p>
    </section>
</x-filament-panels::page>
