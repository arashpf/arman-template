<x-filament-panels::page>
    <div class="space-y-6">
        @unless($migrated)
            <x-filament::section><p class="text-sm text-amber-600">مایگریشن نسخه ۸ اجرا نشده است.</p></x-filament::section>
        @endunless
        <x-filament::section>
            <x-slot name="heading">وضعیت کانال‌ها</x-slot>
            <ul class="text-sm space-y-1">
                <li>اعلان یکپارچه: {{ !empty($config['enabled']) ? 'روشن' : 'خاموش' }}</li>
                <li>پیامک: {{ !empty($config['sms']['enabled']) ? 'روشن' : 'خاموش' }} — ارائه‌دهنده: <span dir="ltr">{{ $config['sms']['provider'] ?? 'log' }}</span>{{ ($config['sms']['provider'] ?? 'log') === 'log' ? ' (فقط لاگ، ارسال واقعی ندارد)' : '' }}</li>
                <li>Web Push: {{ !empty($config['push']['enabled']) ? 'روشن (اسکلت امن؛ تحویل نیازمند کتابخانه Push است)' : 'خاموش' }}</li>
                <li>محدودیت نرخ: {{ \App\Support\Persian::digits($config['rate_limit_per_hour'] ?? 0) }} پیام/ساعت برای هر گیرنده در هر کانال</li>
            </ul>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">قالب اعلان</x-slot>
            <form wire:submit="saveTemplate" class="grid md:grid-cols-2 gap-3 text-sm">
                <label>کلید موضوع (مثل shipment_status)<input type="text" wire:model="templateKey" class="block w-full rounded-lg border px-3 py-2" dir="ltr"></label>
                <label>کانال
                    <select wire:model="templateChannel" class="block w-full rounded-lg border px-3 py-2">
                        <option value="sms">پیامک</option><option value="email">ایمیل</option>
                        <option value="panel">داخل پنل</option><option value="push">Web Push</option>
                    </select></label>
                <label>عنوان<input type="text" wire:model="templateSubject" class="block w-full rounded-lg border px-3 py-2"></label>
                <label>متن (متغیر با {{ '{{ نام }}' }})<textarea wire:model="templateBody" rows="3" class="block w-full rounded-lg border px-3 py-2"></textarea></label>
                <x-filament::button type="submit">ذخیره قالب</x-filament::button>
            </form>
            <ul class="text-sm mt-4 space-y-1">
                @foreach($templates as $template)
                    <li><span dir="ltr">{{ $template->key }}/{{ $template->channel }}</span> — {{ $template->subject ?: mb_substr($template->body, 0, 80) }}</li>
                @endforeach
            </ul>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">لاگ ارسال (گیرنده ماسک‌شده)</x-slot>
            <table class="w-full text-sm">
                <thead><tr class="text-gray-500"><th class="text-start py-1">زمان</th><th class="text-start">کانال</th><th class="text-start">موضوع</th><th class="text-start">گیرنده</th><th class="text-start">وضعیت</th><th class="text-start">توضیح</th></tr></thead>
                <tbody>
                @forelse($logs as $log)
                    <tr class="border-t">
                        <td class="py-1">{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                        <td>{{ $log->channel }}</td><td dir="ltr">{{ $log->topic }}</td>
                        <td dir="ltr">{{ $log->recipient_hint }}</td>
                        <td>{{ \App\Models\NotificationLog::STATUSES[$log->status] ?? $log->status }}</td>
                        <td class="text-gray-500">{{ $log->error }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-2 text-gray-500">لاگی ثبت نشده است.</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-filament::section>
    </div>
</x-filament-panels::page>
