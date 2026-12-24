<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">مشتریان</x-slot>
        <table class="arman-table">
            <thead><tr><th>نام</th><th>ایمیل</th><th>تلفن</th><th>سفارش‌ها</th><th>عضویت</th></tr></thead>
            <tbody>
            @forelse($this->getCustomers() as $c)
                <tr><td>{{ $c['name'] }}</td><td dir="ltr">{{ $c['email'] }}</td><td dir="ltr">{{ $c['phone'] ?? '—' }}</td><td>{{ $c['orders'] }}</td><td>{{ $c['created_at'] }}</td></tr>
            @empty
                <tr><td colspan="5">هنوز مشتری‌ای ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-filament::section>
</x-filament-panels::page>
