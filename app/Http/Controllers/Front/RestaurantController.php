<?php
namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\RestaurantMenuItem;
use App\Models\RestaurantTable;
use App\Models\TableOrder;
use App\Services\TableOrderService;
use App\Support\Theme;
use Illuminate\Http\Request;
use RuntimeException;

class RestaurantController extends Controller
{
    public function menu()
    {
        return view(Theme::view('growth.restaurant-menu'), [
            'grouped' => $this->groupedMenu(), 'table' => null,
        ]);
    }

    /** Table landing from the printed QR/link: /restaurant/table/{code} */
    public function table(string $code)
    {
        $table = RestaurantTable::where('code', $code)->where('is_active', true)->firstOrFail();
        return view(Theme::view('growth.restaurant-menu'), [
            'grouped' => $this->groupedMenu($table), 'table' => $table,
        ]);
    }

    public function order(Request $request)
    {
        abort_if(filled($request->input('website')), 422); // honeypot
        $data = $request->validate([
            'table_code' => ['nullable', 'string', 'max:32'],
            'name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:500'],
            'qty' => ['required', 'array'],
            'qty.*' => ['nullable', 'integer', 'min:0', 'max:50'],
            'payment_method' => ['nullable', 'in:cash,zibal,offline'],
        ]);
        $table = !empty($data['table_code'])
            ? RestaurantTable::where('code', $data['table_code'])->where('is_active', true)->first()
            : null;
        if (!empty($data['table_code']) && !$table) {
            return back()->with('error', 'کد میز معتبر نیست.')->withInput();
        }
        try {
            $order = TableOrderService::place($table, $data['qty'], $data);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
        session(['table_order_token_'.$order->number => $order->access_token]);
        $method = $data['payment_method'] ?? 'cash';
        if ($method !== 'cash' && $order->total > 0) {
            return $this->startPayment($order, $method);
        }
        return redirect()->route('restaurant.order.show', $order->number)
            ->with('success', 'سفارش شما ثبت شد و به آشپزخانه رفت.');
    }

    public function showOrder(Request $request, string $number)
    {
        $order = TableOrder::where('number', $number)->with(['items', 'table'])->firstOrFail();
        $canPay = $this->ownsOrder($request, $order);
        return view(Theme::view('growth.restaurant-order'), ['order' => $order, 'canPay' => $canPay]);
    }

    /** Pay an existing table order online / offline (token-guarded). */
    public function pay(Request $request, string $number)
    {
        $order = TableOrder::where('number', $number)->with('table')->firstOrFail();
        abort_unless($this->ownsOrder($request, $order), 403);
        $data = $request->validate(['payment_method' => ['required', 'in:zibal,offline']]);
        if ($order->isPaid()) {
            return redirect()->route('restaurant.order.show', $order->number)
                ->with('success', 'این سفارش پرداخت‌شده است.');
        }
        return $this->startPayment($order, $data['payment_method']);
    }

    /** Upload an offline receipt for the linked payment order. */
    public function uploadReceipt(Request $request, string $number)
    {
        $order = TableOrder::where('number', $number)->firstOrFail();
        abort_unless($this->ownsOrder($request, $order), 403);
        $request->validate(['receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120']]);
        try {
            $linked = TableOrderService::paymentOrder($order, 'offline');
            \App\Services\OrderService::attachOfflineReceipt($linked, $request->file('receipt'), $linked->balanceDue());
            $order->forceFill(['payment_status' => 'pending_review'])->saveQuietly();
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return redirect()->route('restaurant.order.show', $order->number)
            ->with('success', 'رسید پرداخت برای بررسی ارسال شد.');
    }

    /** Printable QR SVG for a table (admin only; generated locally). */
    public function tableQr(Request $request, string $code)
    {
        abort_unless($request->user() && $request->user()->hasRole('admin', 'shop_manager', 'editor'), 403);
        $table = RestaurantTable::where('code', $code)->firstOrFail();
        return response($table->qrSvg(420), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="table-'.$table->code.'-qr.svg"',
        ]);
    }

    private function startPayment(TableOrder $order, string $method)
    {
        try {
            $linked = TableOrderService::paymentOrder($order, $method);
        } catch (RuntimeException $e) {
            return redirect()->route('restaurant.order.show', $order->number)->with('error', $e->getMessage());
        }
        session(['last_order_number' => $linked->number]);
        if ($method === 'offline') {
            return redirect()->route('restaurant.order.show', $order->number)
                ->with('success', 'سفارش ثبت شد. مبلغ را واریز و رسید را از همین صفحه ارسال کنید.');
        }
        $gateway = app(\App\Services\ZibalGateway::class);
        if (!$gateway->isConfigured()) {
            return redirect()->route('restaurant.order.show', $order->number)
                ->with('error', 'درگاه پرداخت هنوز تنظیم نشده است؛ پرداخت سر میز انجام دهید.');
        }
        try {
            return redirect()->away($gateway->request($linked, route('payment.callback'), $linked->balanceDue()));
        } catch (RuntimeException $e) {
            return redirect()->route('restaurant.order.show', $order->number)->with('error', $e->getMessage());
        }
    }

    private function ownsOrder(Request $request, TableOrder $order): bool
    {
        $token = (string) ($request->input('token') ?? session('table_order_token_'.$order->number, ''));
        return $token !== '' && !empty($order->access_token) && hash_equals((string) $order->access_token, $token);
    }

    private function groupedMenu(?RestaurantTable $table = null)
    {
        return RestaurantMenuItem::available()
            ->when($table?->site_id, fn ($q) => $q->where(fn ($w) => $w->where('site_id', $table->site_id)->orWhereNull('site_id')))
            ->get()->groupBy('category');
    }
}
