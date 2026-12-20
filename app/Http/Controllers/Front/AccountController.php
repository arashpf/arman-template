<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Installment;
use App\Models\Order;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentMethodService;
use App\Support\Commerce;
use App\Support\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
class AccountController extends Controller
{
    public function showLogin() { return view(Theme::view('account.login')); }
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required','email'], 'password' => ['required','string'],
        ]);
        if (\App\Services\LoginAttemptService::isLocked($credentials['email'], $request->ip())) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'به‌علت تلاش‌های ناموفق، ورود موقتاً قفل شده است؛ چند دقیقه بعد دوباره تلاش کنید.']);
        }
        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            \App\Services\LoginAttemptService::record($credentials['email'], $request->ip(), false, null, $request->userAgent());
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'ایمیل یا رمز عبور درست نیست.']);
        }
        \App\Services\LoginAttemptService::record($credentials['email'], $request->ip(), true, Auth::id(), $request->userAgent());
        $request->session()->regenerate();
        \App\Support\ActivityLogger::log('login', $request->user(), 'ورود کاربر');
        return redirect()->intended(route('account.orders'));
    }
    public function showRegister() { return view(Theme::view('account.register')); }
    public function register(Request $request)
    {
        abort_if(filled($request->input('website')), 422); // honeypot
        $data = $request->validate([
            'name' => ['required','string','max:120'],
            'email' => ['required','email','max:190','unique:users,email'],
            'phone' => ['nullable','string','max:30'],
            'password' => ['required','confirmed', Password::min(8)],
        ], [], ['name'=>'نام','email'=>'ایمیل','password'=>'رمز عبور']);
        $user = User::create([
            'name' => $data['name'], 'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => 'customer', 'is_admin' => false,
        ]);
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('account.orders')->with('success', 'حساب شما ساخته شد.');
    }
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }

    public function orders(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->withCount('items')->latest()->paginate(15);
        return view(Theme::view('account.orders'), [
            'orders' => $orders,
            'commerce' => Commerce::settings(),
        ]);
    }

    public function order(Request $request, string $number)
    {
        $order = Order::where('user_id', $request->user()->id)
            ->where('number', $number)
            ->with(['items.product','items.variant','payments','installments','statusHistories','shippingMethod'])
            ->firstOrFail();
        return view(Theme::view('account.order'), [
            'order' => $order,
            'invoice' => InvoiceService::data($order),
            'invoiceUrl' => InvoiceService::invoiceUrl($order),
            'downloads' => InvoiceService::downloadsFor($order),
            'installments' => $order->installments,
            'balanceDue' => $order->balanceDue(),
            'paymentInstructions' => $order->payment_method
                ? PaymentMethodService::instructions($order->payment_method) : null,
            'commerce' => Commerce::settings(),
        ]);
    }

    /** Printable invoice for one of the customer's orders. */
    public function invoice(Request $request, string $number)
    {
        $order = Order::where('user_id', $request->user()->id)
            ->where('number', $number)->firstOrFail();
        if (Route::has('invoice.show')) {
            return redirect()->route('invoice.show', [
                'number' => $order->number,
                'token' => $order->ensureInvoiceToken(),
            ]);
        }
        return view(Theme::view('shop.invoice'), InvoiceService::data($order));
    }

    /** All digital downloads from the customer's fully-paid orders. */
    public function downloads(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->whereNotNull('paid_at')
            ->with('items.product')->latest()->get();
        $downloads = $orders->flatMap(
            fn (Order $order) => InvoiceService::downloadsFor($order)
                ->map(fn (array $download) => array_merge($download, ['order' => $order]))
        )->values();
        return view(Theme::view('account.downloads'), [
            'downloads' => $downloads,
            'orders' => $orders,
        ]);
    }

    /** Put a previous order's still-buyable items back into the cart. */
    public function reorder(Request $request, string $number)
    {
        $order = Order::where('user_id', $request->user()->id)
            ->where('number', $number)->with(['items.product', 'items.variant'])
            ->firstOrFail();
        $added = 0;
        foreach ($order->items as $item) {
            $product = $item->product;
            if (!$product || !$product->canBuy($item->variant, 1, $request->user())) continue;
            $quantity = min($item->quantity, \App\Support\Cart::MAX_QUANTITY);
            if (!$product->inStock($quantity, $item->variant)) continue;
            \App\Support\Cart::add($product, $quantity, $item->variant);
            $added++;
        }
        if ($added === 0) {
            return back()->with('error', 'هیچ‌کدام از اقلام این سفارش در حال حاضر قابل خرید نیست.');
        }
        return redirect()->route('cart.index')
            ->with('success', 'اقلام سفارش قبلی به سبد خرید اضافه شد.');
    }

    /** Upcoming installments across the customer's orders. */
    public function installments(Request $request)
    {
        $installments = Schema::hasTable('installments')
            ? Installment::whereHas('order', fn ($query) => $query->where('user_id', $request->user()->id))
                ->with('order')->orderBy('due_date')->orderBy('sequence')->paginate(30)
            : collect();
        return view(Theme::view('account.installments'), [
            'installments' => $installments,
        ]);
    }
}
