<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductQuote;
use App\Models\Setting;
use App\Support\Commerce;
use App\Support\CurrentSite;
use App\Support\Modules;
use App\Support\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;
class QuoteController extends Controller
{
    /** Quote form page (when the theme provides shop.quote). */
    public function create(string $slug)
    {
        $product = Product::published()->where('slug', $slug)
            ->with('activeVariants')->firstOrFail();
        abort_unless($product->canQuote(), 404);
        return view(Theme::view('shop.quote'), [
            'product' => $product,
            'variants' => $product->activeVariants,
            'quoteButtonText' => Commerce::quoteButtonText(),
            'canBuy' => $product->canBuy(),
            'commerce' => Commerce::settings(),
        ]);
    }

    public function store(Request $request, string $slug)
    {
        abort_if(filled($request->input('website')), 422);
        $product = Product::published()->where('slug', $slug)->firstOrFail();
        // Product-level gate: site quote capability + purchase mode. A
        // product can be buyable and quotable at the same time (both).
        abort_unless($product->canQuote(), 404);

        $data = $request->validate([
            'name'=>['required','string','max:120'],'company'=>['nullable','string','max:160'],
            'phone'=>['required','string','max:30'],'email'=>['nullable','email','max:190'],
            'quantity'=>['nullable','integer','min:1','max:1000000'],
            'message'=>['nullable','string','max:2000'],
            'variant_id'=>['nullable','integer'],
        ], [], ['name'=>'نام','phone'=>'شماره تماس']);

        $variant = null;
        if (!empty($data['variant_id'])) {
            $variant = $product->activeVariants()->find($data['variant_id']);
            if (!$variant) return back()->withInput()->with('error', 'گزینه انتخاب‌شده معتبر نیست.');
        }
        unset($data['variant_id']);
        if ($variant) {
            $data['message'] = trim('گزینه: '.$variant->label()."\n".($data['message'] ?? ''));
        }

        $quote = ProductQuote::create([
            ...$data,'product_id'=>$product->id,'site_id'=>CurrentSite::id(),
            'status'=>'new','ip_address'=>$request->ip(),
        ]);

        Modules::hook('quote.created', $quote);
        $this->captureLead($quote, $product);

        $email = Setting::get('quote_email') ?: Setting::get('email');
        if ($email) {
            try {
                Mail::raw("استعلام جدید برای «{$product->title}»\nنام: {$quote->name}\nتلفن: {$quote->phone}\nتعداد: ".($quote->quantity ?? '—')."\nپیام: ".($quote->message ?? '—'),
                    fn ($m) => $m->to($email)->subject('استعلام قیمت: '.$product->title));
            } catch (Throwable) {}
        }
        return back()->with('success', 'درخواست استعلام شما ثبت شد؛ کارشناسان فروش به‌زودی تماس می‌گیرند.');
    }

    /** Optional CRM lead capture when the Lead model exists. */
    private function captureLead(ProductQuote $quote, Product $product): void
    {
        try {
            if (!class_exists(\App\Models\Lead::class) || !Schema::hasTable('leads')) return;
            $values = [
                'site_id' => $quote->site_id,
                'source' => 'quote',
                'type' => 'quote',
                'status' => 'new',
                'name' => $quote->name,
                'email' => $quote->email,
                'phone' => $quote->phone,
                'company' => $quote->company,
                'subject' => 'استعلام قیمت: '.$product->title,
                'message' => $quote->message,
                'source_type' => ProductQuote::class,
                'source_id' => $quote->id,
                'ip_address' => $quote->ip_address,
                'payload' => ['product_id' => $product->id, 'quantity' => $quote->quantity],
            ];
            $values = array_filter(
                $values,
                fn ($value, $key) => Schema::hasColumn('leads', $key),
                ARRAY_FILTER_USE_BOTH
            );
            \App\Services\LeadService::capture($values);
        } catch (Throwable) {
            // Lead capture is optional.
        }
    }
}
