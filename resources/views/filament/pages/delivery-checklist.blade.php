<x-filament-panels::page>
    @php $checklist = $this->getChecklist(); @endphp
    <x-filament::section>
        <x-slot name="heading">آمادگی تحویل: {{ $checklist['score'] }}٪</x-slot>
        <x-slot name="description">هر مورد از داده واقعی سایت بررسی شده. موارد قرمز را قبل از تحویل حتماً درست کنید؛ زردها توصیه‌ای‌اند.</x-slot>
        <div class="mb-4 h-3 overflow-hidden rounded-full bg-gray-200" role="progressbar"
             aria-valuenow="{{ $checklist['score'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="درصد آمادگی تحویل">
            <div class="h-full {{ $checklist['score'] >= 80 ? 'bg-success-500' : ($checklist['score'] >= 50 ? 'bg-warning-500' : 'bg-danger-500') }}"
                 style="width: {{ $checklist['score'] }}%"></div>
        </div>
        <ul class="divide-y">
            @foreach($checklist['items'] as $item)
                <li class="flex flex-wrap items-center gap-3 py-3">
                    <span aria-hidden="true">{{ $item['status'] === 'pass' ? '✅' : ($item['status'] === 'warn' ? '⚠️' : '❌') }}</span>
                    <strong class="min-w-40">{{ $item['label'] }}</strong>
                    <span class="flex-1 text-sm opacity-80">{{ $item['hint'] }}</span>
                    @if($item['url'] && $item['status'] !== 'pass')
                        <a href="{{ $item['url'] }}" class="text-sm font-bold text-primary-600 underline">درستش کن ←</a>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-filament::section>
    <x-filament::section>
        <x-slot name="heading">بسته تحویل مشتری</x-slot>
        <x-slot name="description">دکمه «خروجی بسته تحویل» بالای صفحه، یک JSON می‌سازد: تنظیمات سایت، قالب فعال (با تعریف قالب سفارشی)، منوها و ساختار برگه‌ها. رمزها، کلیدهای API و اطلاعات پرداخت عمداً داخلش نیستند.</x-slot>
        <p class="text-sm opacity-80">برای ساخت سایت بعدی از روی همین بسته: قالب سفارشی را در «استودیو قالب» وارد کنید، بعد تنظیمات را از شخصی‌ساز برگردانید. کپی کامل سایت (با محتوا) از «انتقال سایت» انجام می‌شود.</p>
    </x-filament::section>
</x-filament-panels::page>
