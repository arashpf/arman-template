<x-filament-panels::page>
    <div class="rounded-xl border p-4">
        <div class="font-bold">پیشرفت راه‌اندازی: {{ $done }} از {{ $total }}</div>
        <div class="h-3 rounded bg-gray-200 mt-2 overflow-hidden">
            <div class="h-full bg-primary-500" style="width: {{ $total ? round($done * 100 / $total) : 0 }}%"></div>
        </div>
        <ul class="mt-4 space-y-2">
            @foreach($checklist as $item)
                <li class="flex gap-2"><span>{{ $item['done'] ? '✅' : '⬜' }}</span>
                    <span><strong>{{ $item['label'] }}</strong>
                    @unless($item['done'])<span class="opacity-70"> — {{ $item['hint'] }}</span>@endunless</span></li>
            @endforeach
        </ul>
    </div>
    <div class="grid gap-4 md:grid-cols-3">
        <div class="rounded-xl border p-4"><div class="text-sm opacity-70">نسخه هسته</div><div class="font-bold">{{ $version }}</div></div>
        <div class="rounded-xl border p-4"><div class="text-sm opacity-70">پروفایل / حالت فروش</div><div class="font-bold">{{ $profile ?: 'انتخاب نشده' }} / {{ $commerceMode }}</div></div>
        <div class="rounded-xl border p-4"><div class="text-sm opacity-70">حجم آپلودها</div><div class="font-bold">{{ number_format($uploadSize / 1048576, 1) }} مگابایت</div></div>
        <div class="rounded-xl border p-4"><div class="text-sm opacity-70">آخرین بکاپ</div><div class="font-bold">{{ $lastBackup['name'] ?? 'ندارد' }}</div></div>
        <div class="rounded-xl border p-4 md:col-span-2"><div class="text-sm opacity-70">ماژول‌های فعال</div><div>{{ implode('، ', $activeModules) }}</div></div>
    </div>
    @if($errors)
        <div class="rounded-xl border p-4"><div class="font-bold mb-2">خطاهای اخیر</div>
            @foreach($errors as $error)<p class="text-xs font-mono" dir="ltr">{{ $error }}</p>@endforeach
        </div>
    @endif
</x-filament-panels::page>
