<x-filament-panels::page>
    <p class="text-sm opacity-80">با خروجی JSON می‌توانید تنظیمات، قالب، پروفایل، منوها و برگه‌های یک سایت تمام‌شده را به سایت مشتری بعدی منتقل کنید. مرچنت، رمزها، CSS و اسکریپت سفارشی منتقل نمی‌شوند.</p>
    <form wire:submit="import">{{ $this->form }}</form>
</x-filament-panels::page>
