{{-- Shared order summary: items, totals, payment state, installments,
     downloads, invoice link and status history. Expects $order; every
     backend relation/service/route is guarded so older orders still render. --}}
@php
    $balanceDue = null;
    try {
        $balanceDue = method_exists($order, 'balanceDue')
            ? $order->balanceDue()
            : max(0, (int) $order->total - (int) ($order->paid_amount ?? 0));
    } catch (\Throwable) {
    }
    $isPaid = method_exists($order, 'isPaid') ? $order->isPaid() : !empty($order->paid_at);
    $paymentLabels = ['zibal' => 'پرداخت آنلاین (زیبال)', 'offline' => 'کارت‌به‌کارت / واریز آفلاین',
        'cod' => 'پرداخت در محل', 'deposit' => 'پرداخت بیعانه', 'installments' => 'پرداخت اقساطی'];
    $paymentMethod = $order->payment_method ?? null;
    $paymentInstructions = null;
    if (!$isPaid && $paymentMethod && class_exists(\App\Services\PaymentMethodService::class)
        && method_exists(\App\Services\PaymentMethodService::class, 'instructions')) {
        try { $paymentInstructions = \App\Services\PaymentMethodService::instructions($paymentMethod); } catch (\Throwable) {}
    }
    $acceptsReceipt = $paymentMethod && in_array($paymentMethod, ['offline', 'deposit', 'installments'], true)
        && ($balanceDue ?? 0) > 0;
    $receiptRoute = \Illuminate\Support\Facades\Route::has('orders.receipt')
        ? 'orders.receipt'
        : (\Illuminate\Support\Facades\Route::has('account.order.receipt') ? 'account.order.receipt' : null);
    $invoiceUrl = null;
    if (class_exists(\App\Services\InvoiceService::class)
        && method_exists(\App\Services\InvoiceService::class, 'invoiceUrl')) {
        try { $invoiceUrl = \App\Services\InvoiceService::invoiceUrl($order); } catch (\Throwable) {}
    } elseif (\Illuminate\Support\Facades\Route::has('invoice.show')) {
        $invoiceUrl = route('invoice.show', ['number' => $order->number, 'token' => $order->invoice_token ?? null]);
    }
    $downloads = collect();
    if (class_exists(\App\Services\InvoiceService::class)
        && method_exists(\App\Services\InvoiceService::class, 'downloadsFor')) {
        try { $downloads = collect(\App\Services\InvoiceService::downloadsFor($order)); } catch (\Throwable) {}
    }
    $installments = collect();
    try { $installments = collect($order->installments ?? []); } catch (\Throwable) {}
    $histories = collect();
    try { $histories = collect($order->statusHistories ?? []); } catch (\Throwable) {}
    $checkoutRows = [];
    if (class_exists(\App\Services\InvoiceService::class)
        && method_exists(\App\Services\InvoiceService::class, 'checkoutFieldRows')) {
        try { $checkoutRows = \App\Services\InvoiceService::checkoutFieldRows($order); } catch (\Throwable) {}
    }
    $payRoute = \Illuminate\Support\Facades\Route::has('orders.pay')
        ? 'orders.pay'
        : (\Illuminate\Support\Facades\Route::has('account.order.pay') ? 'account.order.pay' : null);
    $installmentPayRoute = \Illuminate\Support\Facades\Route::has('installments.pay')
        ? 'installments.pay'
        : (\Illuminate\Support\Facades\Route::has('account.installment.pay') ? 'account.installment.pay' : null);
    $taxLabel = filled($settings['commerce_tax_label'] ?? null) ? $settings['commerce_tax_label'] : 'مالیات بر ارزش افزوده';
@endphp

<div class="bg-white rounded-xl shadow-sm p-6 space-y-2 text-sm" aria-label="اقلام و مبلغ سفارش">
    @foreach($order->items as $item)
        <p class="flex justify-between gap-3">
            <span>
                {{ method_exists($item, 'displayTitle') ? $item->displayTitle() : $item->title }}
                × {{ \App\Support\Persian::digits($item->quantity) }}
                <span class="opacity-60">({{ \App\Support\Persian::price($item->price) }})</span>
            </span>
            <span>{{ \App\Support\Persian::price($item->total) }}</span>
        </p>
    @endforeach
    <p class="flex justify-between border-t pt-2"><span>جمع جزء</span><span>{{ \App\Support\Persian::price($order->subtotal) }}</span></p>
    @if($order->discount_total)
        <p class="flex justify-between text-green-700">
            <span>تخفیف@if($order->coupon_code) ({{ $order->coupon_code }})@endif</span>
            <span>-{{ \App\Support\Persian::price($order->discount_total) }}</span>
        </p>
    @endif
    @if(!empty($order->tax_total))
        <p class="flex justify-between"><span>{{ $taxLabel }}</span><span>{{ \App\Support\Persian::price($order->tax_total) }}</span></p>
    @endif
    <p class="flex justify-between"><span>ارسال</span>
        <span>{{ $order->shipping_total ? \App\Support\Persian::price($order->shipping_total) : 'رایگان' }}</span></p>
    <p class="flex justify-between font-bold border-t pt-3">
        <span>مبلغ نهایی</span><span>{{ \App\Support\Persian::price($order->total) }}</span>
    </p>
    @if(!empty($order->paid_amount))
        <p class="flex justify-between text-green-700">
            <span>پرداخت‌شده</span><span>{{ \App\Support\Persian::price($order->paid_amount) }}</span>
        </p>
    @endif
    @if(!empty($order->deposit_amount))
        <p class="flex justify-between"><span>بیعانه توافق‌شده</span><span>{{ \App\Support\Persian::price($order->deposit_amount) }}</span></p>
    @endif
    @if($balanceDue !== null && $balanceDue > 0)
        <p class="flex justify-between font-bold text-amber-700">
            <span>مانده قابل پرداخت</span><span>{{ \App\Support\Persian::price($balanceDue) }}</span>
        </p>
    @endif
    @if($paymentMethod)
        <p class="flex justify-between"><span>روش پرداخت</span>
            <span>{{ $paymentLabels[$paymentMethod] ?? $paymentMethod }}</span></p>
    @endif
    @if($order->address)
        <p class="text-gray-500 pt-2">
            گیرنده: {{ $order->customer_name }}@if(!empty($order->company)) — {{ $order->company }}@endif
            @if(!empty($order->city))، {{ $order->city }}@endif
            <span class="block">نشانی: {{ $order->address }}
                @if(!empty($order->postal_code)) — کد پستی {{ \App\Support\Persian::digits($order->postal_code) }}@endif
            </span>
        </p>
    @endif
    @foreach($checkoutRows as $row)
        <p class="flex justify-between text-gray-500"><span>{{ $row['label'] }}</span><span>{{ $row['value'] }}</span></p>
    @endforeach
</div>

@if($paymentInstructions)
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 mt-6 text-sm">
        <h2 class="font-bold mb-2">دستورالعمل پرداخت</h2>
        <p class="whitespace-pre-line">{{ $paymentInstructions }}</p>
        @if($balanceDue)
            <p class="mt-2 font-bold">مبلغ قابل پرداخت: {{ \App\Support\Persian::price($balanceDue) }}</p>
        @endif
    </div>
@endif

@if($payRoute && ($balanceDue ?? 0) > 0 && in_array($paymentMethod, ['zibal', 'deposit', 'installments'], true))
    <form action="{{ route($payRoute, $order->number) }}" method="post" class="mt-6">
        @csrf
        <button type="submit" class="btn-cart text-white px-6 py-3 rounded-lg font-bold">
            پرداخت آنلاین مانده ({{ \App\Support\Persian::price($balanceDue) }})
        </button>
    </form>
@endif

@if($acceptsReceipt && $receiptRoute)
    <form action="{{ route($receiptRoute, $order->number) }}" method="post" enctype="multipart/form-data"
          class="bg-white rounded-xl shadow-sm p-5 mt-6">
        @csrf
        <label class="block text-sm font-bold" for="order-receipt">بارگذاری رسید پرداخت</label>
        <p class="text-xs opacity-60 mt-1">تصویر یا PDF رسید را بفرستید تا پرداخت شما بررسی و تأیید شود.</p>
        <input id="order-receipt" type="file" name="receipt" accept="image/*,.pdf" required
               class="mt-3 block w-full text-sm">
        @error('receipt')<p class="text-red-600 text-sm mt-2" role="alert">{{ $message }}</p>@enderror
        <button type="submit" class="btn-cart text-white px-5 py-2 rounded-lg mt-3 text-sm">ارسال رسید</button>
    </form>
@endif

@if($installments->isNotEmpty())
    <div class="bg-white rounded-xl shadow-sm p-6 mt-6">
        <h2 class="font-bold mb-4">اقساط</h2>
        <table class="w-full text-sm">
            <thead>
                <tr class="text-right opacity-70 border-b">
                    <th class="py-2">قسط</th><th class="py-2">سررسید</th><th class="py-2">مبلغ</th>
                    <th class="py-2">مانده</th><th class="py-2">وضعیت</th><th class="py-2"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($installments as $installment)
                    @php
                        $instBalance = method_exists($installment, 'balanceDue')
                            ? $installment->balanceDue()
                            : max(0, (int) $installment->amount - (int) ($installment->paid_amount ?? 0));
                        $instLabel = method_exists($installment, 'statusLabel')
                            ? $installment->statusLabel() : ($installment->status ?? '');
                    @endphp
                    <tr class="border-b last:border-0">
                        <td class="py-2">{{ \App\Support\Persian::digits($installment->sequence ?? $loop->iteration) }}</td>
                        <td class="py-2">{{ $installment->due_date ? \App\Support\Persian::digits(\Illuminate\Support\Carbon::parse($installment->due_date)->format('Y/m/d')) : '—' }}</td>
                        <td class="py-2">{{ \App\Support\Persian::price($installment->amount) }}</td>
                        <td class="py-2">{{ \App\Support\Persian::price($instBalance) }}</td>
                        <td class="py-2">{{ $instLabel }}</td>
                        <td class="py-2">
                            @if($installmentPayRoute && $instBalance > 0)
                                <a href="{{ route($installmentPayRoute, $installment->id) }}"
                                   class="btn-cart text-white px-3 py-1 rounded-lg text-xs inline-block">پرداخت قسط</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

@if($downloads->isNotEmpty())
    <div class="bg-white rounded-xl shadow-sm p-6 mt-6">
        <h2 class="font-bold mb-4">دانلودها</h2>
        <ul class="space-y-3 text-sm">
            @foreach($downloads as $download)
                <li class="flex flex-wrap justify-between items-center gap-3">
                    <span>{{ $download['title'] ?? $download['item']->title ?? 'فایل دانلودی' }}</span>
                    @if(!empty($download['url']))
                        <a href="{{ $download['url'] }}" class="btn-cart text-white px-4 py-2 rounded-lg text-sm">دانلود</a>
                    @endif
                </li>
            @endforeach
        </ul>
        <p class="text-xs opacity-60 mt-3">لینک‌های دانلود زمان‌دارند؛ در صورت انقضا از همین صفحه لینک تازه بگیرید.</p>
    </div>
@endif

@if($histories->isNotEmpty())
    <div class="bg-white rounded-xl shadow-sm p-6 mt-6">
        <h2 class="font-bold mb-4">روند سفارش</h2>
        <ol class="space-y-3 text-sm">
            @foreach($histories as $history)
                <li class="flex flex-wrap gap-3 justify-between border-b pb-2 last:border-0">
                    <span>
                        <strong>{{ method_exists($history, 'toLabel') ? $history->toLabel() : ($history->to_status ?? $history->status ?? '') }}</strong>
                        @if(!empty($history->note))<span class="opacity-70">— {{ $history->note }}</span>@endif
                    </span>
                    <span class="opacity-60">
                        {{ $history->created_at ? \App\Support\Persian::digits(\Illuminate\Support\Carbon::parse($history->created_at)->format('Y/m/d H:i')) : '' }}
                    </span>
                </li>
            @endforeach
        </ol>
    </div>
@endif

@if($invoiceUrl)
    <p class="mt-6">
        <a href="{{ $invoiceUrl }}" target="_blank" rel="noopener" class="btn-outline px-6 py-3 rounded-lg inline-block font-bold">
            مشاهده و چاپ فاکتور
        </a>
    </p>
@endif
