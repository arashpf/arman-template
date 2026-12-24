<x-filament-panels::page>
    @php
        $s = $this->getStats();
        $link = function (string $name) {
            try { return route($name); } catch (\Throwable) { return '#'; }
        };
        $cards = [
            ['🛒', 'سفارش‌های امروز', number_format($s['orders_today']), 'سفارش ثبت‌شده امروز', '#ea580c'],
            ['📦', 'کل سفارش‌ها', number_format($s['orders']), 'همه سفارش‌های فروشگاه', '#2563eb'],
            ['💰', 'مبلغ فروش (تومان)', number_format($s['revenue']), 'فروش ثبت‌شده تا امروز', '#059669'],
            ['🏷️', 'تعداد محصولات', number_format($s['products']), 'محصول فعال در فروشگاه', '#7c3aed'],
            ['👥', 'مشتریان', number_format($s['customers']), 'مشتری ثبت‌نام‌کرده', '#db2777'],
        ];
    @endphp
    <div class="arman-hero">
        <div>
            <h2>{{ $s['site'] ?? 'سایت شما' }}</h2>
            <p>پیشخوان مدیریت سایت شما
                @if($s['domain']) — <span class="domain">{{ $s['domain'] }}</span>@endif
            </p>
        </div>
        <div class="arman-actions">
            <a class="arman-action" href="{{ $link('filament.customer.resources.orders.index') }}">سفارش‌ها</a>
            <a class="arman-action" href="{{ $link('filament.customer.resources.products.index') }}">محصولات</a>
            <a class="arman-action ghost" href="{{ url('/') }}" target="_blank" rel="noopener">مشاهده سایت ↗</a>
        </div>
    </div>
    <div class="arman-stats">
        @foreach($cards as [$icon, $label, $value, $hint, $accent])
            <div class="arman-stat" style="--accent: {{ $accent }}">
                <div class="icon">{{ $icon }}</div>
                <div class="label">{{ $label }}</div>
                <div class="value">{{ $value }}</div>
                <div class="hint">{{ $hint }}</div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
