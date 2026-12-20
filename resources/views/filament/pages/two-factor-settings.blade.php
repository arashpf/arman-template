<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">وضعیت</x-slot>
            @if($enabled)
                <p class="text-sm text-success-600">تأیید دومرحله‌ای برای حساب شما فعال است. هنگام ورود به پنل، کد برنامه احراز هویت خواسته می‌شود.</p>
            @else
                <p class="text-sm text-gray-500">تأیید دومرحله‌ای فعال نیست. با فعال‌کردن آن، علاوه بر رمز عبور، کد یک‌بارمصرف برنامه‌ای مثل Google Authenticator لازم می‌شود.</p>
                @if(!$pendingSecret)
                    <x-filament::button class="mt-4" wire:click="beginEnrolment">شروع فعال‌سازی</x-filament::button>
                @endif
            @endif
        </x-filament::section>

        @if($pendingSecret)
            <x-filament::section>
                <x-slot name="heading">۱) کلید را در برنامه احراز هویت وارد کنید</x-slot>
                <p class="text-sm">کلید دستی (فقط همین یک بار نمایش داده می‌شود):</p>
                <p class="my-2 font-mono text-lg" dir="ltr">{{ $pendingSecret }}</p>
                <p class="text-sm text-gray-500">نشانی otpauth برای ساخت QR:</p>
                <div class="my-3 inline-block bg-white p-3" role="img" aria-label="QR کد فعال‌سازی تأیید دومرحله‌ای">{!! \App\Support\TotpQr::svg($pendingUri) !!}</div>
                <p class="my-2 break-all font-mono text-xs" dir="ltr">{{ $pendingUri }}</p>
                <p class="text-sm">۲) کد ۶ رقمی برنامه را برای تأیید وارد کنید. تا تأیید نکنید، ورود دومرحله‌ای فعال نمی‌شود و قفل نخواهید شد.</p>
                <div class="mt-3 flex items-center gap-3">
                    <input type="text" wire:model="confirmCode" inputmode="numeric" maxlength="6" dir="ltr"
                           class="fi-input rounded-lg border-gray-300 text-center tracking-widest" placeholder="------">
                    <x-filament::button wire:click="confirmEnrolment">تأیید و فعال‌سازی</x-filament::button>
                </div>
            </x-filament::section>
        @endif

        @if($recoveryCodes)
            <x-filament::section>
                <x-slot name="heading">کدهای بازیابی (فقط همین یک بار)</x-slot>
                <p class="text-sm text-warning-600">اگر به برنامه احراز هویت دسترسی نداشتید، هر کد یک بار قابل استفاده است. آن‌ها را در جای امن نگه دارید.</p>
                <ul class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm" dir="ltr">
                    @foreach($recoveryCodes as $code)<li>{{ $code }}</li>@endforeach
                </ul>
            </x-filament::section>
        @endif

        @if($enabled)
            <x-filament::section>
                <x-slot name="heading">مدیریت</x-slot>
                <div class="flex flex-wrap items-center gap-3">
                    <x-filament::button color="gray" wire:click="regenerateRecoveryCodes">ساخت کدهای بازیابی جدید</x-filament::button>
                </div>
                <div class="mt-6 space-y-3">
                    <p class="text-sm">غیرفعال‌کردن با کد برنامه احراز هویت/بازیابی یا رمز عبور:</p>
                    <div class="flex flex-wrap items-center gap-3">
                        <input type="text" wire:model="disableCode" dir="ltr" maxlength="32"
                               class="fi-input rounded-lg border-gray-300 text-center" placeholder="کد">
                        <input type="password" wire:model="disablePassword"
                               class="fi-input rounded-lg border-gray-300" placeholder="یا رمز عبور">
                        <x-filament::button color="danger" wire:click="disable"
                            wire:confirm="تأیید دومرحله‌ای غیرفعال شود؟">غیرفعال‌کردن</x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
