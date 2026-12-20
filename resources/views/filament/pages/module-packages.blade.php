<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">آپلود بسته ماژول (ZIP)</x-slot>
            <p class="text-sm text-gray-500">
                بسته ابتدا در <span dir="ltr">storage/app/modules-quarantine</span> قرنطینه و اسکن می‌شود و هیچ کدی از آن اجرا نمی‌شود.
                فعال‌سازی جدا، دستی و نیازمند تأیید صریح اعتماد است؛ بسته دارای یافته بحرانی قابل فعال‌سازی نیست.
                ماژول فعال از درخواست بعدی توسط لودر بارگذاری می‌شود (سرویس‌پروایدر/روت/ویوی اعلام‌شده در مانیفست) و checksum آن بررسی می‌شود.
                اسکن الگویی تضمین امنیت نیست و سندباکسی در کار نیست؛ پیش از فعال‌سازی کد منبع را خودتان بررسی کنید.
                @unless($loaderEnabled)<strong class="text-warning-600">لودر ماژول با ARMAN_MODULE_LOADER=false خاموش است؛ ماژول فعال هم بارگذاری نمی‌شود.</strong>@endunless
            </p>
            @if(!$migrated)
                <p class="mt-3 text-sm text-danger-600">جدول installed_modules هنوز ساخته نشده است؛ مایگریشن نسخه ۵ را اجرا کنید.</p>
            @else
                <form wire:submit="upload" class="mt-4 flex flex-wrap items-center gap-3">
                    <input type="file" wire:model="package" accept=".zip"
                           class="fi-input rounded-lg border-gray-300 text-sm">
                    <x-filament::button type="submit" wire:loading.attr="disabled">آپلود به قرنطینه</x-filament::button>
                    <span wire:loading wire:target="package" class="text-sm text-gray-500">در حال آپلود…</span>
                </form>
                @error('package')<p class="mt-2 text-sm text-danger-600">{{ $message }}</p>@enderror
            @endif
        </x-filament::section>

        @foreach($modules as $module)
            <x-filament::section>
                <x-slot name="heading">{{ $module->name }} <span class="text-sm text-gray-500" dir="ltr">{{ $module->slug }} v{{ $module->version }}</span></x-slot>
                <div class="space-y-3 text-sm">
                    <p>
                        وضعیت:
                        <strong>{{ ['quarantined'=>'قرنطینه','active'=>'فعال','disabled'=>'غیرفعال'][$module->status] ?? $module->status }}</strong>
                        — مسیر: <span dir="ltr">{{ $module->path }}</span>
                        @if($module->installer)— نصب‌کننده: {{ $module->installer->name }}@endif
                    </p>
                    @php $report = $module->scan_report ?? []; @endphp
                    <p>گزارش اسکن: {{ $report['files'] ?? 0 }} فایل،
                        <span class="{{ ($report['critical'] ?? 0) ? 'text-danger-600 font-bold' : '' }}">{{ $report['critical'] ?? 0 }} بحرانی</span>،
                        {{ $report['warnings'] ?? 0 }} هشدار</p>
                    @if(!empty($report['findings']))
                        <ul class="list-disc ps-5 space-y-1" dir="ltr">
                            @foreach(array_slice($report['findings'], 0, 50) as $finding)
                                <li class="{{ $finding['severity'] === 'critical' ? 'text-danger-600' : 'text-warning-600' }}">
                                    [{{ $finding['severity'] }}] {{ $finding['file'] }}:{{ $finding['line'] }} — {{ $finding['pattern'] }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @php $manifest = (array) $module->manifest; @endphp
                    <p class="text-gray-500">
                        @if(!empty($manifest['provider']))پروایدر: <span dir="ltr">{{ $manifest['provider'] }}</span> — @endif
                        @if(!empty($manifest['routes']))روت: <span dir="ltr">{{ $manifest['routes'] }}</span> — @endif
                        @if(!empty($manifest['views']))ویو: <span dir="ltr">{{ $manifest['views'] }}</span> — @endif
                        @if(!empty($manifest['permissions']))دسترسی‌های اعلام‌شده: {{ implode('، ', (array) $manifest['permissions']) }} — @endif
                        @if($module->checksum)checksum: <span dir="ltr">{{ substr($module->checksum, 0, 12) }}…</span>@endif
                        @if(in_array($module->slug, $loadedSlugs ?? [], true))— <strong>در این درخواست بارگذاری شده</strong>@endif
                    </p>
                    @if($module->last_error || !empty($loaderErrors[$module->slug] ?? null))
                        <p class="text-danger-600">خطای لودر: {{ $loaderErrors[$module->slug] ?? $module->last_error }}</p>
                    @endif
                    <div class="flex flex-wrap items-center gap-3">
                        @if($module->status !== 'active')
                            <label class="flex items-center gap-2">
                                <input type="checkbox" wire:model="trust.{{ $module->id }}" class="rounded">
                                کد منبع و گزارش اسکن را بررسی کردم و به این ماژول اعتماد می‌کنم
                            </label>
                            <x-filament::button wire:click="activate({{ $module->id }})"
                                :disabled="$module->hasCriticalFindings()"
                                wire:confirm="این ماژول فعال شود؟ فعال‌سازی یعنی اجرای کد شخص ثالث با دسترسی کامل برنامه.">فعال‌سازی</x-filament::button>
                        @else
                            <x-filament::button color="gray" wire:click="deactivate({{ $module->id }})">غیرفعال‌سازی</x-filament::button>
                        @endif
                        <x-filament::button color="danger" wire:click="deleteModule({{ $module->id }})"
                            wire:confirm="فایل‌ها و رکورد این ماژول حذف شود؟">حذف</x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
