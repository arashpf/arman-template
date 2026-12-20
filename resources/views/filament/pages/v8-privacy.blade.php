<x-filament-panels::page>
    <div class="space-y-6">
        @unless($migrated)
            <x-filament::section><p class="text-sm text-amber-600">مایگریشن نسخه ۸ اجرا نشده است.</p></x-filament::section>
        @endunless
        <x-filament::section>
            <x-slot name="heading">سیاست نگهداری و پاک‌سازی خودکار</x-slot>
            <p class="text-sm text-gray-600 mb-3">فقط لاگ‌های عملیاتی/شخصی پاک می‌شوند؛ سفارش، پرداخت و اسناد حسابداری هرگز خودکار حذف نمی‌شوند. مقادیر از <span dir="ltr">config/arman.php → v8.privacy.retention_days</span> خوانده می‌شوند (۰ = نگهداری همیشگی).</p>
            <ul class="text-sm space-y-1 mb-3">
                @foreach($policy as $key => $days)
                    <li><span dir="ltr">{{ $key }}</span>: {{ (int) $days > 0 ? \App\Support\Persian::digits($days).' روز' : 'همیشگی' }}</li>
                @endforeach
            </ul>
            <div class="flex gap-2">
                <x-filament::button wire:click="previewRetention" color="gray">پیش‌نمایش (بدون حذف)</x-filament::button>
                <x-filament::button wire:click="runRetention" color="warning" wire:confirm="پاک‌سازی داده‌های قدیمی طبق سیاست نگهداری انجام شود؟">اجرای پاک‌سازی</x-filament::button>
            </div>
            @if($retentionPreview !== null)
                <ul class="text-sm mt-3 space-y-1">
                    @forelse($retentionPreview as $table => $count)
                        <li><span dir="ltr">{{ $table }}</span>: {{ \App\Support\Persian::digits($count) }} رکورد</li>
                    @empty
                        <li class="text-gray-500">چیزی برای پاک‌سازی نیست.</li>
                    @endforelse
                </ul>
            @endif
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">درخواست‌های خروجی/حذف داده</x-slot>
            <table class="w-full text-sm">
                <thead><tr class="text-gray-500"><th class="text-start py-1">زمان</th><th class="text-start">کاربر</th><th class="text-start">نوع</th><th class="text-start">وضعیت</th></tr></thead>
                <tbody>
                @forelse($requests as $request)
                    <tr class="border-t">
                        <td class="py-1">{{ $request->created_at?->format('Y-m-d H:i') }}</td>
                        <td>{{ $request->user?->name ?? $request->user_id }}</td>
                        <td>{{ \App\Models\PrivacyRequest::TYPES[$request->type] ?? $request->type }}</td>
                        <td>{{ \App\Models\PrivacyRequest::STATUSES[$request->status] ?? $request->status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-2 text-gray-500">درخواستی ثبت نشده است.</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-filament::section>
    </div>
</x-filament-panels::page>
