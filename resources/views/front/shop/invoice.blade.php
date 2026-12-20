{{-- Printable invoice. Accepts either InvoiceService::data() variables or a
     bare $order. Standalone document so printing/PDF stays clean. --}}
@php
    $invoiceOrder = $order ?? null;
    $sellerName = $seller['name'] ?? null;
    $sellerName = filled($settings['commerce_invoice_seller_name'] ?? null)
        ? $settings['commerce_invoice_seller_name']
        : ($sellerName ?: ($settings['site_name'] ?? config('app.name')));
    $sellerAddress = $seller['address'] ?? ($settings['address'] ?? null);
    $sellerPhone = $seller['phone'] ?? ($settings['phone'] ?? null);
    $sellerEmail = $seller['email'] ?? ($settings['email'] ?? null);
    $sellerEconomic = filled($settings['commerce_invoice_economic_code'] ?? null)
        ? $settings['commerce_invoice_economic_code']
        : ($seller['economic_code'] ?? null);
    $invoiceTitle = filled($settings['commerce_invoice_title'] ?? null)
        ? $settings['commerce_invoice_title'] : 'فاکتور فروش';
    $invoiceFooter = $settings['commerce_invoice_footer_text'] ?? null;
    $taxLabel = filled($settings['commerce_tax_label'] ?? null) ? $settings['commerce_tax_label'] : 'مالیات بر ارزش افزوده';
    $items = $items ?? ($invoiceOrder?->items ?? collect());
    $balanceDue = $balance_due ?? null;
    if ($balanceDue === null && $invoiceOrder) {
        try {
            $balanceDue = method_exists($invoiceOrder, 'balanceDue')
                ? $invoiceOrder->balanceDue()
                : max(0, (int) $invoiceOrder->total - (int) ($invoiceOrder->paid_amount ?? 0));
        } catch (\Throwable) {
            $balanceDue = null;
        }
    }
    $checkoutRows = $checkout_fields ?? [];
    if (!$checkoutRows && $invoiceOrder && class_exists(\App\Services\InvoiceService::class)
        && method_exists(\App\Services\InvoiceService::class, 'checkoutFieldRows')) {
        try { $checkoutRows = \App\Services\InvoiceService::checkoutFieldRows($invoiceOrder); } catch (\Throwable) {}
    }
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $invoiceTitle }} {{ $invoice_number ?? $invoiceOrder?->number }}</title>
    <style>
        :root{--brand:{{ preg_match('/^#[0-9a-fA-F]{6}$/', $settings['primary_color'] ?? '') ? $settings['primary_color'] : (config('themes.' . \App\Support\Theme::active() . '.primary') ?? '#111827') }}}
        body{font-family:Tahoma,Arial,sans-serif;color:#111827;background:#f3f4f6;margin:0;padding:24px}
        .invoice{max-width:820px;margin:0 auto;background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:32px}
        h1{font-size:22px;margin:0 0 4px} h2{font-size:15px;margin:24px 0 8px}
        .muted{color:#6b7280;font-size:13px} .row{display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap}
        table{width:100%;border-collapse:collapse;font-size:14px}
        th,td{border-bottom:1px solid #e5e7eb;padding:8px;text-align:right}
        .totals{max-width:340px;margin-right:auto;font-size:14px}
        .totals p{display:flex;justify-content:space-between;margin:6px 0}
        .grand{font-weight:bold;border-top:2px solid var(--brand,#111827);padding-top:8px}
        .invoice{border-top:6px solid var(--brand,#111827)}
        h1{color:var(--brand,#111827)} th{background:#f9fafb}
        @page{margin:14mm}
        .print-btn{background:#111827;color:#fff;border:0;border-radius:8px;padding:10px 20px;cursor:pointer;font-family:inherit}
        .print-btn:focus-visible{outline:3px solid #2563eb;outline-offset:2px}
        @media print{body{background:#fff;padding:0}.invoice{border:0;border-radius:0}.no-print{display:none}}
    </style>
</head>
<body>
<main class="invoice">
    <div class="row">
        <div>
            <h1>{{ $invoiceTitle }}</h1>
            <p class="muted">شماره سفارش: {{ $invoice_number ?? $invoiceOrder?->number }}</p>
            <p class="muted">تاریخ صدور:
                {{ \App\Support\Persian::digits(\Illuminate\Support\Carbon::parse($issued_at ?? $invoiceOrder?->created_at ?? now())->format('Y/m/d')) }}
            </p>
            <p class="muted">وضعیت: {{ $status_label ?? $invoiceOrder?->statusLabel() }}</p>
        </div>
        <div>
            <strong>{{ $sellerName }}</strong>
            @if($sellerAddress)<p class="muted">{{ $sellerAddress }}</p>@endif
            @if($sellerPhone)<p class="muted">تلفن: {{ \App\Support\Persian::digits($sellerPhone) }}</p>@endif
            @if($sellerEmail)<p class="muted">{{ $sellerEmail }}</p>@endif
            @if($sellerEconomic)<p class="muted">کد اقتصادی: {{ \App\Support\Persian::digits($sellerEconomic) }}</p>@endif
        </div>
    </div>

    <h2>خریدار</h2>
    <p class="muted">
        {{ $buyer['name'] ?? $invoiceOrder?->customer_name }}
        @if(!empty($buyer['company'] ?? $invoiceOrder?->company)) — {{ $buyer['company'] ?? $invoiceOrder->company }}@endif
        @if(!empty($buyer['economic_code'] ?? $invoiceOrder?->economic_code))
            — کد اقتصادی: {{ \App\Support\Persian::digits($buyer['economic_code'] ?? $invoiceOrder->economic_code) }}
        @endif
        <br>
        @if(!empty($buyer['city'] ?? $invoiceOrder?->city)){{ $buyer['city'] ?? $invoiceOrder->city }}، @endif
        {{ $buyer['address'] ?? $invoiceOrder?->address }}
        @if(!empty($buyer['postal_code'] ?? $invoiceOrder?->postal_code))
            — کد پستی {{ \App\Support\Persian::digits($buyer['postal_code'] ?? $invoiceOrder->postal_code) }}
        @endif
        <br>
        @if(!empty($buyer['phone'] ?? $invoiceOrder?->customer_phone))
            تلفن: {{ \App\Support\Persian::digits($buyer['phone'] ?? $invoiceOrder->customer_phone) }}
        @endif
        @if(!empty($buyer['email'] ?? $invoiceOrder?->customer_email))
            — {{ $buyer['email'] ?? $invoiceOrder->customer_email }}
        @endif
    </p>
    @foreach($checkoutRows as $row)
        <p class="muted">{{ $row['label'] }}: {{ $row['value'] }}</p>
    @endforeach

    <h2>اقلام</h2>
    <table>
        <thead><tr><th>شرح</th><th>تعداد</th><th>قیمت واحد</th><th>جمع</th></tr></thead>
        <tbody>
            @foreach($items as $item)
                <tr>
                    <td>{{ method_exists($item, 'displayTitle') ? $item->displayTitle() : $item->title }}
                        @if(!empty($item->dynamic_rule_name) && (int) ($item->dynamic_adjustment ?? 0) < 0)
                            <br><small class="muted">قیمت پایه {{ \App\Support\Persian::price($item->base_price) }} — قیمت پویا ({{ $item->dynamic_rule_name }}): {{ \App\Support\Persian::price(abs((int) $item->dynamic_adjustment)) }} تخفیف واحد</small>
                        @endif
                    </td>
                    <td>{{ \App\Support\Persian::digits($item->quantity) }}</td>
                    <td>{{ \App\Support\Persian::price($item->price) }}</td>
                    <td>{{ \App\Support\Persian::price($item->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <p><span>جمع جزء</span><span>{{ \App\Support\Persian::price($subtotal ?? $invoiceOrder?->subtotal) }}</span></p>
        @if(!empty($discount_total ?? $invoiceOrder?->discount_total))
            <p><span>تخفیف@if(!empty($coupon_code ?? $invoiceOrder?->coupon_code)) ({{ $coupon_code ?? $invoiceOrder->coupon_code }})@endif</span>
               <span>-{{ \App\Support\Persian::price($discount_total ?? $invoiceOrder->discount_total) }}</span></p>
        @endif
        @if(!empty($tax_total ?? $invoiceOrder?->tax_total))
            <p><span>{{ $taxLabel }}{{ !empty($tax_included) ? ' (داخل قیمت‌ها)' : '' }}</span>
               <span>{{ \App\Support\Persian::price($tax_total ?? $invoiceOrder->tax_total) }}</span></p>
        @endif
        <p><span>ارسال</span>
           <span>{{ ($shipping_total ?? $invoiceOrder?->shipping_total) ? \App\Support\Persian::price($shipping_total ?? $invoiceOrder->shipping_total) : 'رایگان' }}</span></p>
        <p class="grand"><span>مبلغ نهایی</span><span>{{ \App\Support\Persian::price($total ?? $invoiceOrder?->total) }}</span></p>
        @if(!empty($paid_amount ?? $invoiceOrder?->paid_amount))
            <p><span>پرداخت‌شده</span><span>{{ \App\Support\Persian::price($paid_amount ?? $invoiceOrder->paid_amount) }}</span></p>
        @endif
        @if($balanceDue)
            <p><span>مانده قابل پرداخت</span><span>{{ \App\Support\Persian::price($balanceDue) }}</span></p>
        @endif
        @if(!empty($payment_method_label ?? null))
            <p><span>روش پرداخت</span><span>{{ $payment_method_label }}</span></p>
        @endif
    </div>

    @if(!empty($installments) && count($installments))
        <h2>اقساط</h2>
        <table>
            <thead><tr><th>قسط</th><th>سررسید</th><th>مبلغ</th><th>وضعیت</th></tr></thead>
            <tbody>
                @foreach($installments as $installment)
                    <tr>
                        <td>{{ \App\Support\Persian::digits($installment->sequence ?? $loop->iteration) }}</td>
                        <td>{{ $installment->due_date ? \App\Support\Persian::digits(\Illuminate\Support\Carbon::parse($installment->due_date)->format('Y/m/d')) : '—' }}</td>
                        <td>{{ \App\Support\Persian::price($installment->amount) }}</td>
                        <td>{{ method_exists($installment, 'statusLabel') ? $installment->statusLabel() : $installment->status }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($invoiceFooter)<p class="muted" style="margin-top:24px">{{ $invoiceFooter }}</p>@endif
    <p class="no-print" style="margin-top:24px">
        <button type="button" class="print-btn" onclick="window.print()">چاپ / ذخیره PDF</button>
    </p>
</main>
</body>
</html>
