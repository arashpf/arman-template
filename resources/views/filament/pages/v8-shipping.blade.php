<x-filament-panels::page>
    <div class="space-y-6">
        @unless($migrated)
            <x-filament::section><p class="text-sm text-amber-600">مایگریشن نسخه ۸ اجرا نشده است.</p></x-filament::section>
        @endunless
        <x-filament::section>
            <x-slot name="heading">ارزش موجودی و سود واقعی (۳۰ روز)</x-slot>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                <div class="rounded-lg border p-3"><div class="text-gray-500">ارزش موجودی</div><div class="text-lg font-bold">{{ \App\Support\Persian::price($valuation['value']) }}</div><div class="text-gray-500">{{ \App\Support\Persian::digits($valuation['units']) }} واحد — {{ \App\Support\Persian::digits($valuation['without_cost']) }} قلم بدون بها</div></div>
                <div class="rounded-lg border p-3"><div class="text-gray-500">فروش پرداخت‌شده</div><div class="text-lg font-bold">{{ \App\Support\Persian::price($profit['revenue']) }}</div></div>
                <div class="rounded-lg border p-3"><div class="text-gray-500">بهای تمام‌شده</div><div class="text-lg font-bold">{{ \App\Support\Persian::price($profit['cost']) }}</div></div>
                <div class="rounded-lg border p-3"><div class="text-gray-500">سود واقعی</div><div class="text-lg font-bold">{{ \App\Support\Persian::price($profit['profit']) }}</div><div class="text-gray-500">حاشیه: {{ $profit['margin_percent'] === null ? '—' : \App\Support\Persian::digits($profit['margin_percent']).'٪' }}</div></div>
            </div>
            @if($reorder->isNotEmpty())
                <h3 class="font-bold mt-4 mb-2 text-sm">هشدار نقطه سفارش مجدد</h3>
                <ul class="text-sm space-y-1">
                    @foreach($reorder as $alert)
                        <li>«{{ $alert['product']->title }}»: موجودی {{ \App\Support\Persian::digits($alert['stock']) }} (نقطه سفارش {{ \App\Support\Persian::digits($alert['reorder_point']) }}) — پیشنهاد سفارش {{ \App\Support\Persian::digits($alert['suggested']) }} عدد</li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">ساخت مرسوله برای سفارش</x-slot>
            <form wire:submit="createShipment" class="flex flex-wrap items-end gap-3 text-sm">
                <label>شناسه سفارش<input type="number" wire:model="orderId" min="1" class="block rounded-lg border px-3 py-2"></label>
                <label>حامل
                    <select wire:model="carrier" class="block rounded-lg border px-3 py-2">
                        <option value="manual">ارسال دستی</option><option value="post">پست</option>
                        <option value="tipax">تیپاکس</option><option value="courier">پیک موتوری</option>
                    </select></label>
                <label>کد رهگیری (اختیاری)<input type="text" wire:model="trackingCode" class="block rounded-lg border px-3 py-2" dir="ltr"></label>
                <x-filament::button type="submit">ساخت مرسوله و برچسب</x-filament::button>
            </form>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">مرسوله‌ها</x-slot>
            <table class="w-full text-sm">
                <thead><tr class="text-gray-500"><th class="text-start py-1">سفارش</th><th class="text-start">حامل</th><th class="text-start">کد رهگیری</th><th class="text-start">وضعیت</th><th class="text-start">اقدام</th></tr></thead>
                <tbody>
                @forelse($shipments as $shipment)
                    <tr class="border-t">
                        <td class="py-2">{{ $shipment->order?->number ?? $shipment->order_id }}</td>
                        <td>{{ $shipment->carrier }}</td>
                        <td dir="ltr">{{ $shipment->tracking_code ?? '—' }}</td>
                        <td>{{ $shipment->statusLabel() }}</td>
                        <td class="flex flex-wrap gap-1 py-1">
                            <a class="text-primary-600 hover:underline" target="_blank" href="{{ route('v8.shipments.label', $shipment->id) }}">برچسب</a>
                            @foreach(\App\Services\Shipping\ShipmentService::TRANSITIONS[$shipment->status] ?? [] as $next)
                                <button type="button" wire:click="transitionShipment({{ $shipment->id }}, '{{ $next }}')" class="text-primary-600 hover:underline">{{ $statuses[$next] ?? $next }}</button>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-2 text-gray-500">مرسوله‌ای ثبت نشده است.</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-filament::section>
    </div>
</x-filament-panels::page>
