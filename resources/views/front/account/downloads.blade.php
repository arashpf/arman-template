@extends(\App\Support\Theme::layout())
@section('title', 'حساب من | دانلودها')
@section('content')
@php
    // Accepts $downloads (flat list) or $orders to derive downloads from.
    $downloadItems = collect($downloads ?? []);
    if ($downloadItems->isEmpty() && !empty($orders)
        && class_exists(\App\Services\InvoiceService::class)
        && method_exists(\App\Services\InvoiceService::class, 'downloadsFor')) {
        foreach ($orders as $downloadOrder) {
            try {
                foreach (\App\Services\InvoiceService::downloadsFor($downloadOrder) as $download) {
                    $downloadItems->push($download + ['order_number' => $downloadOrder->number]);
                }
            } catch (\Throwable) {
            }
        }
    }
@endphp
<section class="py-16"><div class="container mx-auto px-4 max-w-4xl">
    <h1 class="text-3xl font-bold mb-2">حساب من</h1>
    <nav class="flex flex-wrap gap-4 text-sm mb-8" aria-label="بخش‌های حساب کاربری">
        <a href="{{ route('account.orders') }}" class="hover-primary">سفارش‌ها</a>
        <a href="{{ route('account.downloads') }}" class="font-bold text-primary" aria-current="page">دانلودهای من</a>
        @if(\Illuminate\Support\Facades\Route::has('account.installments'))
            <a href="{{ route('account.installments') }}" class="hover-primary">اقساط من</a>
        @endif
    </nav>
    @forelse($downloadItems as $download)
        <div class="bg-white rounded-xl shadow-sm p-5 mb-4 flex flex-wrap justify-between items-center gap-3">
            <span>
                <strong class="block">{{ $download['title'] ?? $download['item']->title ?? 'فایل دانلودی' }}</strong>
                @if(!empty($download['order_number']) || !empty($download['order']))
                    <span class="text-sm opacity-60">سفارش {{ $download['order_number'] ?? $download['order']->number }}</span>
                @endif
            </span>
            @if(!empty($download['url']))
                <a href="{{ $download['url'] }}" class="btn-cart text-white px-5 py-2 rounded-lg text-sm">دانلود فایل</a>
            @endif
        </div>
    @empty
        <p class="text-gray-500">هنوز محصول دانلودی پرداخت‌شده‌ای ندارید.</p>
        <a href="{{ route('products.index') }}" class="btn-cart text-white px-6 py-3 rounded-lg inline-block mt-6">
            مشاهده {{ \App\Support\Commerce::productsLabel() }}
        </a>
    @endforelse
    <p class="text-xs opacity-60 mt-4">لینک‌های دانلود زمان‌دارند؛ این صفحه همیشه لینک تازه تولید می‌کند.</p>
</div></section>
@endsection
