<x-filament-panels::page>
    <div class="flex flex-wrap items-center gap-2">
        @foreach([7 => '۷ روز', 30 => '۳۰ روز', 90 => '۹۰ روز'] as $d => $label)
            <a href="?days={{ $d }}" @class([
                'px-4 py-2 rounded-lg text-sm font-medium border',
                'bg-primary-600 text-white border-primary-600' => $days === $d,
                'border-gray-300 dark:border-gray-700' => $days !== $d,
            ])>{{ $label }}</a>
        @endforeach
        <span class="flex-1"></span>
        <x-filament::button tag="a" href="{{ $exportUrl }}" icon="heroicon-o-arrow-down-tray">خروجی CSV روزانه</x-filament::button>
        <x-filament::button tag="a" href="{{ $exportUrl }}&mode=pages" color="gray">CSV صفحات برتر</x-filament::button>
        <x-filament::button tag="a" href="{{ $exportUrl }}&mode=sources" color="gray">CSV منابع</x-filament::button>
    </div>

    <p class="text-sm text-gray-500 dark:text-gray-400">
        بدون ذخیره IP خام و بدون کوکی ردیابی؛ بازدیدکننده یکتا با هش روزانه ناشناس شمرده می‌شود
        (یک نفر در روزهای مختلف، هر روز یک بازدیدکننده یکتا حساب می‌شود). درخواست Do Not Track محترم شمرده می‌شود.
    </p>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach([
            ['کل بازدید', number_format($summary['views'])],
            ['بازدیدکننده یکتای روزانه', number_format($summary['unique_visitors'])],
            ['ارسال فرم', number_format($summary['form_submissions']).' ('.$summary['form_conversion_rate'].'٪)'],
            ['لید جدید', number_format($summary['leads']).' ('.$summary['lead_conversion_rate'].'٪)'],
            ['سفارش', number_format($summary['orders']).' ('.$summary['order_conversion_rate'].'٪)'],
            ['سفارش پرداخت‌شده', number_format($summary['paid_orders'])],
        ] as [$label, $value])
            <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4">
                <p class="text-sm text-gray-500">{{ $label }}</p>
                <p class="text-2xl font-bold mt-1">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4">
        <h3 class="font-bold mb-4">بازدید روزانه</h3>
        <div class="flex items-end gap-1 h-32" dir="ltr">
            @foreach($daily as $row)
                <div class="flex-1 bg-primary-500/80 rounded-t" title="{{ $row['day'] }}: {{ $row['views'] }} بازدید، {{ $row['uniques'] }} یکتا"
                     style="height: {{ max(2, round($row['views'] / $maxViews * 100)) }}%"></div>
            @endforeach
        </div>
        <div class="flex justify-between text-xs text-gray-500 mt-2" dir="ltr">
            <span>{{ $daily[0]['day'] ?? '' }}</span><span>{{ $daily[count($daily) - 1]['day'] ?? '' }}</span>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4">
            <h3 class="font-bold mb-3">صفحات برتر</h3>
            @forelse($topPages as $row)
                <p class="flex justify-between gap-3 py-1 text-sm"><span dir="ltr" class="truncate">{{ $row['path'] }}</span><b>{{ number_format($row['views']) }}</b></p>
            @empty<p class="text-sm text-gray-500">داده‌ای نیست؛ میدلور TrackPageView باید روی روت‌های عمومی فعال باشد.</p>@endforelse
        </div>
        <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4">
            <h3 class="font-bold mb-3">منابع ورود (دامنه ارجاع‌دهنده)</h3>
            @forelse($topSources as $row)
                <p class="flex justify-between gap-3 py-1 text-sm"><span dir="ltr" class="truncate">{{ $row['source'] }}</span><b>{{ number_format($row['views']) }}</b></p>
            @empty<p class="text-sm text-gray-500">داده‌ای نیست.</p>@endforelse
        </div>
        <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4">
            <h3 class="font-bold mb-3">دستگاه‌ها</h3>
            @forelse($devices as $row)
                <p class="flex justify-between gap-3 py-1 text-sm"><span>{{ $row['device'] }}</span><b>{{ number_format($row['views']) }}</b></p>
            @empty<p class="text-sm text-gray-500">داده‌ای نیست.</p>@endforelse
        </div>
    </div>
</x-filament-panels::page>
