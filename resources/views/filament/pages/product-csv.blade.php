<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">خروجی CSV محصول</x-slot>
            <p class="text-sm mb-3">
                ستون‌ها: <span dir="ltr">{{ implode(', ', $headers) }}</span>
            </p>
            <x-filament::button wire:click="export" icon="heroicon-o-arrow-down-tray">
                دانلود خروجی محصولات
            </x-filament::button>
            @if($exportUrl)
                <a href="{{ $exportUrl }}" class="text-sm text-primary-600 hover:underline ms-3">پیوند مستقیم خروجی</a>
            @endif
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">ورود CSV</x-slot>
            <form wire:submit="import" class="space-y-4">
                <div class="flex flex-wrap items-center gap-3">
                    <label class="text-sm">نوع ورود
                        <select wire:model="kind" class="fi-input rounded-lg border-gray-300 text-sm ms-2">
                            <option value="products">محصولات (ساخت/به‌روزرسانی)</option>
                            <option value="inventory">موجودی و قیمت (بر اساس کد کالا)</option>
                        </select>
                    </label>
                    <input type="file" wire:model="file" accept=".csv,text/csv" class="text-sm">
                    <label class="text-sm flex items-center gap-2">
                        <input type="checkbox" wire:model="dryRun">
                        فقط پیش‌نمایش (بدون ذخیره)
                    </label>
                </div>
                @error('file')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror
                <p class="text-xs text-gray-500">
                    حداکثر ۵ مگابایت و {{ \App\Support\Persian::digits(\App\Services\Commerce\ProductCsvService::MAX_ROWS) }} ردیف.
                    ردیف‌های نامعتبر رد می‌شوند و خطای هر ردیف گزارش می‌شود؛ بقیه ردیف‌ها اعمال می‌شوند.
                </p>
                <x-filament::button type="submit" icon="heroicon-o-arrow-up-tray">شروع ورود</x-filament::button>
            </form>

            @if($lastResult)
                <div class="mt-4 text-sm space-y-2">
                    <p>
                        نتیجه: {{ \App\Support\Persian::digits($lastResult['created']) }} ساخته —
                        {{ \App\Support\Persian::digits($lastResult['updated']) }} به‌روز —
                        {{ \App\Support\Persian::digits($lastResult['skipped']) }} ردشده
                    </p>
                    @if($lastResult['errors'])
                        <ul class="list-disc ps-5 text-danger-600 space-y-1">
                            @foreach(array_slice($lastResult['errors'], 0, 50) as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">ویرایش گروهی قیمت و موجودی</x-slot>
            <form wire:submit="bulkUpdate" class="space-y-4">
                <label class="block text-sm">محصول‌ها (چند انتخاب با Ctrl)
                    <select wire:model="bulkProductIds" multiple size="8"
                            class="fi-input rounded-lg border-gray-300 text-sm w-full mt-1">
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">
                                {{ $product->title }}{{ $product->sku ? ' ('.$product->sku.')' : '' }}
                                — {{ \App\Support\Persian::price($product->price) }}
                                — موجودی: {{ $product->stock === null ? '—' : \App\Support\Persian::digits($product->stock) }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <div class="flex flex-wrap gap-4 text-sm">
                    <label>تغییر قیمت (درصد، مثلاً ۱۰ یا ‎-۵)
                        <input type="number" step="0.1" wire:model="bulkPricePercent"
                               class="fi-input rounded-lg border-gray-300 text-sm block mt-1">
                    </label>
                    <label>تنظیم موجودی روی
                        <input type="number" min="0" wire:model="bulkSetStock"
                               class="fi-input rounded-lg border-gray-300 text-sm block mt-1">
                    </label>
                    <label>یا تغییر موجودی (+/-)
                        <input type="number" wire:model="bulkStockDelta"
                               class="fi-input rounded-lg border-gray-300 text-sm block mt-1">
                    </label>
                </div>
                <x-filament::button type="submit" icon="heroicon-o-pencil-square">اعمال روی انتخاب‌شده‌ها</x-filament::button>
            </form>
        </x-filament::section>
    </div>
</x-filament-panels::page>
