@extends(\App\Support\Theme::layout())
@section('title', 'حساب من | سفارش‌ها')
@section('content')
<section class="py-16"><div class="container mx-auto px-4 max-w-4xl">
    <h1 class="text-3xl font-bold mb-2">حساب من</h1>
    <nav class="flex flex-wrap gap-4 text-sm mb-8" aria-label="بخش‌های حساب کاربری">
        <a href="{{ route('account.orders') }}" class="font-bold text-primary" aria-current="page">سفارش‌ها</a>
        @if(\Illuminate\Support\Facades\Route::has('account.downloads'))
            <a href="{{ route('account.downloads') }}" class="hover-primary">دانلودهای من</a>
        @endif
        @if(\Illuminate\Support\Facades\Route::has('account.installments'))
            <a href="{{ route('account.installments') }}" class="hover-primary">اقساط من</a>
        @endif
    </nav>
    @forelse($orders as $order)
        @php
            $balance = null;
            try {
                $balance = method_exists($order, 'balanceDue')
                    ? $order->balanceDue()
                    : max(0, (int) $order->total - (int) ($order->paid_amount ?? 0));
            } catch (\Throwable) {
            }
        @endphp
        <a href="{{ route('account.order', $order->number) }}"
           class="block bg-white rounded-xl shadow-sm p-5 mb-4 hover:shadow"
           aria-label="سفارش {{ $order->number }}، {{ $order->statusLabel() }}">
            <span class="flex flex-wrap justify-between gap-3 text-sm">
                <strong>{{ $order->number }}</strong>
                <span class="bg-gray-100 rounded-full px-3 py-0.5">{{ $order->statusLabel() }}</span>
                <span>{{ \App\Support\Persian::price($order->total) }}</span>
                @if($balance)
                    <span class="text-amber-700 font-bold">مانده: {{ \App\Support\Persian::price($balance) }}</span>
                @endif
                <span class="text-gray-400">{{ \App\Support\Persian::digits($order->created_at->format('Y/m/d')) }}</span>
            </span>
        </a>
    @empty
        <p class="text-gray-500">هنوز سفارشی ثبت نکرده‌اید.</p>
        <a href="{{ route('products.index') }}" class="btn-cart text-white px-6 py-3 rounded-lg inline-block mt-6">
            مشاهده {{ \App\Support\Commerce::productsLabel() }}
        </a>
    @endforelse
    <div class="mt-6">{{ $orders->links() }}</div>
</div></section>
@endsection
