@extends(\App\Support\Theme::layout())
@section('title', 'حساب من | اقساط')
@section('content')
@php
    $installmentItems = collect($installments ?? []);
    $payRoute = \Illuminate\Support\Facades\Route::has('installments.pay')
        ? 'installments.pay'
        : (\Illuminate\Support\Facades\Route::has('account.installment.pay') ? 'account.installment.pay' : null);
@endphp
<section class="py-16"><div class="container mx-auto px-4 max-w-4xl">
    <h1 class="text-3xl font-bold mb-2">حساب من</h1>
    <nav class="flex flex-wrap gap-4 text-sm mb-8" aria-label="بخش‌های حساب کاربری">
        <a href="{{ route('account.orders') }}" class="hover-primary">سفارش‌ها</a>
        @if(\Illuminate\Support\Facades\Route::has('account.downloads'))
            <a href="{{ route('account.downloads') }}" class="hover-primary">دانلودهای من</a>
        @endif
        <a href="{{ route('account.installments') }}" class="font-bold text-primary" aria-current="page">اقساط من</a>
    </nav>
    @if($installmentItems->isNotEmpty())
        <div class="bg-white rounded-xl shadow-sm p-6 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-right opacity-70 border-b">
                        <th class="py-2">سفارش</th><th class="py-2">قسط</th><th class="py-2">سررسید</th>
                        <th class="py-2">مبلغ</th><th class="py-2">مانده</th><th class="py-2">وضعیت</th><th class="py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($installmentItems as $installment)
                        @php
                            $balance = method_exists($installment, 'balanceDue')
                                ? $installment->balanceDue()
                                : max(0, (int) $installment->amount - (int) ($installment->paid_amount ?? 0));
                            $orderNumber = null;
                            try { $orderNumber = $installment->order?->number; } catch (\Throwable) {}
                        @endphp
                        <tr class="border-b last:border-0">
                            <td class="py-2">
                                @if($orderNumber)
                                    <a href="{{ route('account.order', $orderNumber) }}" class="text-primary">{{ $orderNumber }}</a>
                                @else — @endif
                            </td>
                            <td class="py-2">{{ \App\Support\Persian::digits($installment->sequence ?? $loop->iteration) }}</td>
                            <td class="py-2">{{ $installment->due_date ? \App\Support\Persian::digits(\Illuminate\Support\Carbon::parse($installment->due_date)->format('Y/m/d')) : '—' }}</td>
                            <td class="py-2">{{ \App\Support\Persian::price($installment->amount) }}</td>
                            <td class="py-2">{{ \App\Support\Persian::price($balance) }}</td>
                            <td class="py-2">{{ method_exists($installment, 'statusLabel') ? $installment->statusLabel() : $installment->status }}</td>
                            <td class="py-2">
                                @if($payRoute && $balance > 0)
                                    <a href="{{ route($payRoute, $installment->id) }}"
                                       class="btn-cart text-white px-3 py-1 rounded-lg text-xs inline-block">پرداخت قسط</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(method_exists($installmentItems, 'links'))
            <div class="mt-6">{{ $installmentItems->links() }}</div>
        @endif
    @else
        <p class="text-gray-500">قسطی برای شما ثبت نشده است.</p>
    @endif
</div></section>
@endsection
