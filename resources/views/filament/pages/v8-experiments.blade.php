<x-filament-panels::page>
    <div class="space-y-6">
        @unless($enabled)
            <x-filament::section><p class="text-sm">آزمایش‌ها خاموش‌اند؛ با <span dir="ltr">ARMAN_V8_EXPERIMENTS=true</span> فعال می‌شوند. آمار فقط تجمیعی روزانه است و هیچ داده شخصی ذخیره نمی‌شود.</p></x-filament::section>
        @endunless
        <x-filament::section>
            <x-slot name="heading">Feature Flag و فعال‌سازی تدریجی</x-slot>
            <form wire:submit="saveFlag" class="flex flex-wrap items-end gap-3 text-sm">
                <label>کلید<input type="text" wire:model="flagKey" class="block rounded-lg border px-3 py-2" dir="ltr"></label>
                <label>درصد فعال‌سازی<input type="number" wire:model="flagRollout" min="0" max="100" class="block rounded-lg border px-3 py-2"></label>
                <x-filament::button type="submit">ذخیره و فعال‌کردن</x-filament::button>
            </form>
            <ul class="text-sm mt-4 space-y-1">
                @foreach($flags as $flag)
                    <li><span dir="ltr">{{ $flag->key }}</span> — {{ $flag->is_enabled ? 'روشن' : 'خاموش' }}، {{ \App\Support\Persian::digits($flag->rollout_percent) }}٪
                        <button type="button" wire:click="toggleFlag({{ $flag->id }})" class="text-primary-600 hover:underline">تغییر وضعیت</button></li>
                @endforeach
            </ul>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">آزمایش A/B عنوان/دکمه/لندینگ</x-slot>
            <form wire:submit="createExperiment" class="grid md:grid-cols-2 gap-3 text-sm">
                <label>کلید<input type="text" wire:model="experimentKey" class="block w-full rounded-lg border px-3 py-2" dir="ltr"></label>
                <label>نام آزمایش<input type="text" wire:model="experimentName" class="block w-full rounded-lg border px-3 py-2"></label>
                <label>متن نسخه A<input type="text" wire:model="variantA" class="block w-full rounded-lg border px-3 py-2"></label>
                <label>متن نسخه B<input type="text" wire:model="variantB" class="block w-full rounded-lg border px-3 py-2"></label>
                <x-filament::button type="submit">ساخت و فعال‌کردن آزمایش</x-filament::button>
            </form>
            @foreach($experiments as $experiment)
                <div class="border-t mt-4 pt-3 text-sm">
                    <strong>{{ $experiment->name }}</strong> <span dir="ltr" class="text-gray-500">{{ $experiment->key }}</span>
                    — {{ $experiment->is_active ? 'فعال' : 'غیرفعال' }}
                    <button type="button" wire:click="toggleExperiment({{ $experiment->id }})" class="text-primary-600 hover:underline">تغییر وضعیت</button>
                    <table class="w-full mt-2">
                        <thead><tr class="text-gray-500"><th class="text-start">نسخه</th><th class="text-start">نمایش</th><th class="text-start">تبدیل</th><th class="text-start">نرخ تبدیل</th></tr></thead>
                        <tbody>
                        @foreach($reports[$experiment->id] ?? [] as $row)
                            <tr><td>{{ $row['label'] }}</td><td>{{ \App\Support\Persian::digits($row['exposures']) }}</td>
                            <td>{{ \App\Support\Persian::digits($row['conversions']) }}</td>
                            <td>{{ $row['rate_percent'] === null ? '—' : \App\Support\Persian::digits($row['rate_percent']).'٪' }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        </x-filament::section>
    </div>
</x-filament-panels::page>
