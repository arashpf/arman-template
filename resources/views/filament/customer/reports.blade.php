<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">فروش ۳۰ روز اخیر</x-slot>
        <table class="arman-table">
            <thead><tr><th>روز</th><th>تعداد سفارش</th><th>مبلغ فروش (تومان)</th></tr></thead>
            <tbody>
            @forelse($this->getReport() as $r)
                <tr><td>{{ $r['day'] }}</td><td>{{ $r['orders'] }}</td><td>{{ number_format($r['revenue']) }}</td></tr>
            @empty
                <tr><td colspan="3">در ۳۰ روز اخیر سفارشی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-filament::section>
</x-filament-panels::page>
