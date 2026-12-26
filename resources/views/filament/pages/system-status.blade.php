<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">نسخه و به‌روزرسانی</x-slot>
            <ul class="space-y-2 text-sm">
                <li>نسخه وب‌فورج: <strong>{{ $currentVersion }}</strong></li>
                <li>آخرین نسخه منتشرشده: <strong>{{ $latestVersion ?? 'نامشخص' }}</strong>
                    @if($updateAvailable === true)<span class="text-warning-600">(به‌روزرسانی موجود است؛ روی سرور اجرا کنید: <code dir="ltr">php artisan arman:update --pull</code>)</span>@endif
                </li>
                <li>PHP: {{ $phpVersion }} — Laravel: {{ $laravelVersion }}</li>
            </ul>
            <p class="mt-3 text-sm text-gray-500">به‌روزرسانی خودکار از وب انجام نمی‌شود؛ دستور CLI قبل از اجرا بکاپِ راستی‌آزمایی‌شده می‌گیرد.</p>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">سلامت عمیق سیستم — وضعیت کلی: {{ ['ok' => 'سالم', 'warn' => 'هشدار', 'fail' => 'مشکل'][$health['status']] ?? $health['status'] }}</x-slot>
            <ul class="space-y-2 text-sm">
                @foreach($health['checks'] as $check)
                    <li class="flex flex-wrap gap-2">
                        <span>{{ ['ok' => '✅', 'warn' => '⚠️', 'fail' => '❌'][$check['status']] ?? '•' }}</span>
                        <strong>{{ $check['label'] }}:</strong>
                        <span class="{{ $check['status'] === 'fail' ? 'text-danger-600' : ($check['status'] === 'warn' ? 'text-warning-600' : 'text-gray-500') }}">{{ $check['detail'] }}</span>
                    </li>
                @endforeach
            </ul>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">بکاپ‌ها</x-slot>
            @if(empty($backups))
                <p class="text-sm text-gray-500">هنوز بکاپی ساخته نشده است.</p>
            @else
                <ul class="space-y-2 text-sm">
                    @foreach($backups as $backup)
                        <li class="flex flex-wrap items-center justify-between gap-3">
                            <span dir="ltr">{{ $backup['name'] }}</span>
                            <span>{{ number_format($backup['size'] / 1024) }} KB
                                @if(!empty($backup['checksum']))<span class="text-gray-500" dir="ltr">sha256:{{ substr($backup['checksum'], 0, 10) }}…</span>
                                @else<span class="text-warning-600">بدون checksum</span>@endif
                            </span>
                            <span class="flex gap-2">
                                <x-filament::button size="sm" color="gray" wire:click="verifyBackup('{{ $backup['name'] }}')">راستی‌آزمایی</x-filament::button>
                                <x-filament::button size="sm" color="gray" wire:click="testRestoreBackup('{{ $backup['name'] }}')">بازگردانی آزمایشی</x-filament::button>
                                <x-filament::button size="sm" wire:click="downloadBackup('{{ $backup['name'] }}')">دانلود</x-filament::button>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <p class="mt-3 text-sm text-gray-500">بازگردانی واقعی فقط از CLI انجام می‌شود: <code dir="ltr">php artisan arman:restore نام-فایل</code> — بکاپ دوره‌ای روزانه ساعت ۲ با نگهداری ۱۴ نسخه زمان‌بندی شده است.</p>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">خطاهای اخیر (بدون سکرت)</x-slot>
            @if(empty($errors))
                <p class="text-sm text-gray-500">خطای تازه‌ای در لاگ نیست.</p>
            @else
                <ul class="space-y-2 text-xs" dir="ltr">
                    @foreach($errors as $error)
                        <li><span class="text-gray-500">[{{ $error['time'] }}] {{ $error['level'] }}</span> {{ $error['message'] }}</li>
                    @endforeach
                </ul>
            @endif
            <p class="mt-3 text-sm text-gray-500">فایل خام لاگ از پنل قابل دانلود نیست و رمز/توکن/مسیرها پیش از نمایش حذف می‌شوند.</p>
        </x-filament::section>
    </div>
</x-filament-panels::page>
