<x-filament-panels::page>
    <p class="text-sm text-gray-500 dark:text-gray-400">
        سبد خرید، استعلام قیمت، رزرو، نمایش قیمت و روش‌های پرداخت هرکدام جداگانه روشن و خاموش می‌شوند؛
        پروفایل سایت فقط مقدار پیش‌فرض آن‌ها را پیشنهاد می‌دهد و هیچ قابلیتی را قفل نمی‌کند.
        مثلاً یک سایت صنعتی می‌تواند امروز فقط استعلام داشته باشد و فردا سبد خرید و پرداخت آنلاین را هم فعال کند.
    </p>
    <form wire:submit="save">
        {{ $this->form }}
        <div class="mt-6">
            <x-filament::button type="submit">
                ذخیره تنظیمات تجارت
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
