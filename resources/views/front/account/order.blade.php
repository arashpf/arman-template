@extends(\App\Support\Theme::layout())
@section('title', 'سفارش '.$order->number)
@section('content')
<section class="py-16"><div class="container mx-auto px-4 max-w-3xl">
    <a href="{{ route('account.orders') }}" class="text-sm text-primary">→ سفارش‌های من</a>
    <h1 class="text-3xl font-bold mt-4 mb-4">سفارش {{ $order->number }}</h1>
    <p class="mb-6">وضعیت: <strong>{{ $order->statusLabel() }}</strong>
        <span class="opacity-60 text-sm">— ثبت‌شده در {{ \App\Support\Persian::digits($order->created_at->format('Y/m/d')) }}</span>
    </p>
    @include('front.shop.order-details', ['order' => $order])
    @if(\Illuminate\Support\Facades\Route::has('orders.reorder'))
        <form action="{{ route('orders.reorder', $order->number) }}" method="post" class="mt-6">
            @csrf
            <button type="submit" class="btn-outline px-6 py-3 rounded-lg font-bold">سفارش دوباره همین اقلام</button>
        </form>
    @endif
</div></section>
@endsection
