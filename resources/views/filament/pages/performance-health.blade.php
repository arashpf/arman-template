<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">کش و صف</x-slot>
            <ul class="space-y-2 text-sm">
                <li>ذخیره‌ساز کش: <strong dir="ltr">{{ $snapshot['cache']['store'] }}</strong>
                    — {{ $snapshot['cache']['reachable'] ? 'در دسترس' : 'در دسترس نیست' }}</li>
                <li>نسخه‌های کش صفحات عمومی:
                    @foreach($snapshot['cache']['versions'] as $group => $version)
                        <span dir="ltr">{{ $group }}: {{ $version }}</span>{{ $loop->last ? '' : '، ' }}
                    @endforeach
                </li>
                <li>اتصال صف: <strong dir="ltr">{{ $snapshot['queue']['connection'] }}</strong>
                    — در انتظار: {{ $snapshot['queue']['pending'] === null ? '—' : \App\Support\Persian::digits($snapshot['queue']['pending']) }}
                    — ناموفق: {{ $snapshot['queue']['failed'] === null ? '—' : \App\Support\Persian::digits($snapshot['queue']['failed']) }}</li>
                <li>PHP: <span dir="ltr">{{ $snapshot['php'] }}</span> — Laravel: <span dir="ltr">{{ $snapshot['laravel'] }}</span>
                    — حالت اشکال‌زدایی: {{ $snapshot['debug'] ? 'روشن (در محیط واقعی خاموش کنید)' : 'خاموش' }}</li>
            </ul>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">آپلودها</x-slot>
            <p class="text-sm">
                {{ \App\Support\Persian::digits($snapshot['uploads']['files'] ?? 0) }} فایل رسانه —
                حجم ثبت‌شده: <strong>{{ $snapshot['uploads']['human'] }}</strong>
            </p>
        </x-filament::section>

        @if(!empty($snapshot['budgets']))
        <x-filament::section>
            <x-slot name="heading">بودجه عملکرد و نقاط کند</x-slot>
            <ul class="space-y-2 text-sm">
                @foreach($snapshot['budgets'] as $budget)
                    <li>
                        <span @class(['font-bold', 'text-green-600' => $budget['status'] === 'ok', 'text-amber-600' => $budget['status'] === 'warn', 'text-red-600' => $budget['status'] === 'fail'])>
                            {{ $budget['status'] === 'ok' ? '✓' : ($budget['status'] === 'warn' ? '!' : '✗') }}
                        </span>
                        {{ $budget['label'] }}: <strong>{{ $budget['value'] === null ? '—' : \App\Support\Persian::digits($budget['value']) }}</strong>
                        (سقف: {{ \App\Support\Persian::digits($budget['limit']) }})
                        @if($budget['status'] !== 'ok')<span class="text-gray-500">— {{ $budget['hint'] }}</span>@endif
                    </li>
                @endforeach
            </ul>
            @if(!empty($snapshot['slow']['recommendations']))
                <ul class="mt-3 space-y-1 text-sm text-gray-600">
                    @foreach($snapshot['slow']['recommendations'] as $recommendation)
                        <li>• {{ $recommendation }}</li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
        @endif

        <x-filament::section>
            <x-slot name="heading">شمارش رکوردها</x-slot>
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4 text-sm">
                @foreach($snapshot['counts'] as $row)
                    <div class="rounded-lg border p-3">
                        <div class="text-gray-500">{{ $row['label'] }}</div>
                        <div class="text-lg font-bold">{{ \App\Support\Persian::digits($row['count']) }}</div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
