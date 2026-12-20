@extends(\App\Support\Theme::layout())
@section('title', 'سفارش '.$order->number)
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-2xl">
    <h1 class="text-3xl font-bold mb-3">سفارش {{ $order->number }}</h1>
    @if(session('success'))<p class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm mb-6">{{ session('success') }}</p>@endif
    @if(session('error'))<p class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm mb-6">{{ session('error') }}</p>@endif
    <p class="mb-6">وضعیت آشپزخانه: <b>{{ $order->statusLabel() }}</b>@if($order->table) · {{ $order->table->name }}@endif · پرداخت: <b>{{ $order->paymentStatusLabel() }}</b></p>
    <div class="arman-card p-6 grid gap-3">
        @foreach($order->items as $item)
            <p class="flex justify-between"><span>{{ $item->title }} × {{ $item->quantity }}</span><span>{{ number_format($item->price * $item->quantity) }} تومان</span></p>
        @endforeach
        <hr><p class="flex justify-between font-bold"><span>جمع کل</span><span>{{ number_format($order->total) }} تومان</span></p>
    </div>
    @if(($canPay ?? false) && !$order->isPaid() && $order->status !== 'cancelled')
        <div class="arman-card p-6 mt-6 grid gap-4">
            <h2 class="font-bold">پرداخت سر میز</h2>
            <form action="{{ url('/restaurant/order/'.$order->number.'/pay') }}" method="post" class="flex flex-wrap gap-3 items-end">
                @csrf
                <label class="text-sm">روش پرداخت
                    <select name="payment_method" class="border rounded-lg px-3 py-2 block mt-1 text-gray-800">
                        <option value="zibal">پرداخت آنلاین (درگاه)</option>
                        <option value="offline">واریز و ارسال رسید</option>
                    </select>
                </label>
                <button class="btn-primary text-white px-5 py-2 font-bold">پرداخت {{ number_format($order->balanceDue()) }} تومان</button>
            </form>
            <form action="{{ url('/restaurant/order/'.$order->number.'/receipt') }}" method="post" enctype="multipart/form-data" class="flex flex-wrap gap-3 items-end">
                @csrf
                <label class="text-sm">رسید واریز (تصویر یا PDF)
                    <input type="file" name="receipt" accept="image/*,.pdf" required class="block mt-1 text-sm">
                </label>
                <button class="btn-outline px-5 py-2 font-bold">ارسال رسید</button>
            </form>
        </div>
    @endif
    <p class="text-sm opacity-80 mt-4">برای دیدن وضعیت تازه، صفحه را دوباره بارگذاری کنید.</p>
</div></section>
@endsection
