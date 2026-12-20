@extends(\App\Support\Theme::layout())
@section('title', 'دانلودهای سفارش '.($order->number ?? ''))
@section('content')
@php
    $downloadItems = collect($downloads ?? []);
    if ($downloadItems->isEmpty() && !empty($order)
        && class_exists(\App\Services\InvoiceService::class)
        && method_exists(\App\Services\InvoiceService::class, 'downloadsFor')) {
        try { $downloadItems = collect(\App\Services\InvoiceService::downloadsFor($order)); } catch (\Throwable) {}
    }
    $orderPaid = !empty($order) && (method_exists($order, 'isPaid') ? $order->isPaid() : !empty($order->paid_at));
@endphp
<section class="py-16"><div class="container mx-auto px-4 max-w-3xl">
    <h1 class="text-3xl font-bold mb-4">دانلودهای سفارش {{ $order->number ?? '' }}</h1>
    @if($downloadItems->isNotEmpty())
        <div class="bg-white rounded-xl shadow-sm p-6">
            <ul class="space-y-4 text-sm">
                @foreach($downloadItems as $download)
                    <li class="flex flex-wrap justify-between items-center gap-3 border-b pb-3 last:border-0">
                        <span class="font-bold">{{ $download['title'] ?? $download['item']->title ?? 'فایل دانلودی' }}</span>
                        @if(!empty($download['url']))
                            <a href="{{ $download['url'] }}" class="btn-cart text-white px-5 py-2 rounded-lg">دانلود فایل</a>
                        @else
                            <span class="opacity-60">لینک دانلود در دسترس نیست</span>
                        @endif
                    </li>
                @endforeach
            </ul>
            <p class="text-xs opacity-60 mt-4">
                لینک‌های دانلود زمان‌دار و مخصوص سفارش شما هستند؛ آن‌ها را با دیگران به اشتراک نگذارید.
                در صورت انقضا، از صفحه سفارش در حساب کاربری لینک تازه بگیرید.
            </p>
        </div>
    @elseif(!empty($order) && !$orderPaid)
        <p class="bg-amber-50 border border-amber-200 text-amber-800 rounded-lg px-4 py-3 text-sm" role="alert">
            دانلود پس از پرداخت کامل سفارش فعال می‌شود.
            @auth<a href="{{ route('account.order', $order->number) }}" class="underline font-bold">پیگیری سفارش</a>@endauth
        </p>
    @else
        <p class="text-gray-500">برای این سفارش فایل دانلودی وجود ندارد.</p>
    @endif
    <a href="{{ route('products.index') }}" class="btn-outline px-6 py-3 rounded-lg inline-block mt-6">ادامه خرید</a>
</div></section>
@endsection
