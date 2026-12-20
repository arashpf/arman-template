<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Services\LeadService;
use App\Support\CurrentSite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;
class NewsletterController extends Controller
{
    public function subscribe(Request $request)
    {
        abort_if(filled($request->input('website')), 422); // honeypot
        $data = $request->validate([
            'email' => ['required','email','max:190'],
            'name' => ['nullable','string','max:120'],
        ]);
        $subscriber = NewsletterSubscriber::firstOrNew(['email' => strtolower($data['email'])]);
        $subscriber->name = $data['name'] ?? $subscriber->name;
        $subscriber->token = $subscriber->token ?: Str::random(48);
        $subscriber->unsubscribed_at = null;
        $subscriber->save();
        LeadService::capture(['source'=>'newsletter','type'=>'subscriber','name'=>$subscriber->name,
            'email'=>$subscriber->email,'site_id'=>CurrentSite::id(),
            'source_type'=>'newsletter_subscribers','source_id'=>$subscriber->id,'ip_address'=>$request->ip()]);
        if (!$subscriber->confirmed_at) {
            try {
                $link = route('newsletter.confirm', $subscriber->token);
                Mail::raw("برای تأیید اشتراک خبرنامه روی لینک زیر کلیک کنید:\n{$link}",
                    fn ($m) => $m->to($subscriber->email)->subject('تأیید اشتراک خبرنامه'));
            } catch (Throwable) {}
            return back()->with('success', 'لینک تأیید اشتراک به ایمیل شما ارسال شد.');
        }
        return back()->with('success', 'شما قبلاً عضو خبرنامه هستید.');
    }
    public function confirm(string $token)
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();
        $subscriber->update(['confirmed_at' => $subscriber->confirmed_at ?? now(), 'unsubscribed_at' => null]);
        return redirect()->route('home')->with('success', 'اشتراک خبرنامه شما تأیید شد.');
    }
    public function unsubscribe(string $token)
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();
        $subscriber->update(['unsubscribed_at' => now()]);
        return redirect()->route('home')->with('success', 'اشتراک خبرنامه شما لغو شد.');
    }
}
