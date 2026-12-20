<x-filament-panels::page>
    <div class="space-y-6">
        @unless($migrated)
            <x-filament::section><p class="text-sm text-amber-600">مایگریشن نسخه ۸ اجرا نشده است.</p></x-filament::section>
        @endunless
        @unless($enabled)
            <x-filament::section>
                <p class="text-sm">حسابداری خاموش است؛ با <span dir="ltr">ARMAN_V8_ACCOUNTING=true</span> فعال می‌شود و ثبت خودکار فروش/کیف پول/کمیسیون/تسویه شروع می‌شود.</p>
            </x-filament::section>
        @endunless
        <x-filament::section>
            <x-slot name="heading">تراز آزمایشی</x-slot>
            <div class="flex gap-2 mb-3">
                <x-filament::button wire:click="seedAccounts" color="gray">ساخت حساب‌های پیش‌فرض</x-filament::button>
                <x-filament::button tag="a" href="{{ route('v8.accounting.trial-balance.csv') }}" color="gray">خروجی CSV تراز</x-filament::button>
            </div>
            <table class="w-full text-sm">
                <thead><tr class="text-gray-500"><th class="text-start py-1">کد</th><th class="text-start">حساب</th><th class="text-start">نوع</th><th class="text-start">بدهکار</th><th class="text-start">بستانکار</th><th class="text-start">مانده</th></tr></thead>
                <tbody>
                @foreach($trialBalance as $row)
                    <tr class="border-t">
                        <td class="py-1" dir="ltr">{{ $row['code'] }}</td><td>{{ $row['name'] }}</td>
                        <td>{{ \App\Models\AccountingAccount::TYPES[$row['type']] ?? $row['type'] }}</td>
                        <td>{{ \App\Support\Persian::price($row['debit']) }}</td>
                        <td>{{ \App\Support\Persian::price($row['credit']) }}</td>
                        <td class="font-bold">{{ \App\Support\Persian::price($row['balance']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">ثبت سند دستی متوازن</x-slot>
            <form wire:submit="postManual" class="flex flex-wrap items-end gap-3 text-sm">
                <label>بدهکار
                    <select wire:model="debitAccount" class="block rounded-lg border px-3 py-2">
                        @foreach($accounts as $account)<option value="{{ $account->code }}">{{ $account->code }} — {{ $account->name }}</option>@endforeach
                    </select></label>
                <label>بستانکار
                    <select wire:model="creditAccount" class="block rounded-lg border px-3 py-2">
                        @foreach($accounts as $account)<option value="{{ $account->code }}">{{ $account->code }} — {{ $account->name }}</option>@endforeach
                    </select></label>
                <label>مبلغ (تومان)<input type="number" wire:model="amount" min="1" class="block rounded-lg border px-3 py-2"></label>
                <label class="flex-1 min-w-40">شرح<input type="text" wire:model="description" class="block w-full rounded-lg border px-3 py-2"></label>
                <x-filament::button type="submit">ثبت سند</x-filament::button>
            </form>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">آخرین اسناد</x-slot>
            <ul class="space-y-2 text-sm">
                @forelse($entries as $entry)
                    <li class="border-b pb-2">
                        <span dir="ltr" class="text-gray-500">{{ $entry->reference }}</span>
                        — {{ $entry->description }}
                        <span class="text-gray-500">({{ $entry->lines->map(fn ($l) => ($l->account?->code ?? '').' '.($l->debit ? 'بدهکار '.\App\Support\Persian::price($l->debit) : 'بستانکار '.\App\Support\Persian::price($l->credit)))->implode(' / ') }})</span>
                    </li>
                @empty
                    <li class="text-gray-500">سندی ثبت نشده است.</li>
                @endforelse
            </ul>
        </x-filament::section>
    </div>
</x-filament-panels::page>
