@extends(\App\Support\Theme::layout())
@section('title', 'سفارش '.$order->number)
@section('content')
<section class="py-16"><div class="container mx-auto px-4 max-w-3xl">
    <h1 class="text-3xl font-bold mb-4">سفارش {{ $order->number }} ثبت شد</h1>
    <p class="mb-6">وضعیت: <strong>{{ $order->statusLabel() }}</strong>
        @if(method_exists($order, 'isPaid') ? $order->isPaid() : $order->paid_at)
            <span class="text-green-700">— پرداخت‌شده</span>
        @endif
    </p>
    @include('front.shop.order-details', ['order' => $order])
    <div class="flex flex-wrap gap-3 mt-6">
        <a href="{{ route('products.index') }}" class="btn-cart text-white px-6 py-3 rounded-lg inline-block">ادامه خرید</a>
        @auth
            <a href="{{ route('account.order', $order->number) }}" class="btn-outline px-6 py-3 rounded-lg inline-block">پیگیری در حساب من</a>
        @endauth
    </div>
    @guest
        <p class="text-xs opacity-60 mt-4">لینک فاکتور بالا را نگه دارید؛ برای پیگیری سفارش مهمان به آن نیاز دارید.</p>
    @endguest
</div></section>
@endsection
