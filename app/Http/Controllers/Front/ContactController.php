<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\LeadService;
use App\Support\CurrentSite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
class ContactController extends Controller
{
    public function create(): View { return view(\App\Support\Theme::view('contact.create')); }
    public function store(Request $request): RedirectResponse
    {
        // Honeypot: bots fill the hidden "website" field; humans never see it.
        if (filled($request->input('website'))) return back()->with('success','پیام شما ثبت شد.');
        $data = $request->validate([
            'name'=>['required','string','max:120'],
            'email'=>['nullable','email','max:190'],
            'phone'=>['nullable','string','max:30'],
            'subject'=>['nullable','string','max:190'],
            'message'=>['required','string','min:5','max:5000'],
        ], [], ['name'=>'نام','email'=>'ایمیل','phone'=>'تلفن','subject'=>'موضوع','message'=>'متن پیام']);
        $message = ContactMessage::create([...$data,'ip_address'=>$request->ip()]);
        LeadService::capture([...$data,'source'=>'contact','type'=>'contact','site_id'=>CurrentSite::id(),
            'source_type'=>'contact_messages','source_id'=>$message->id,'ip_address'=>$request->ip()]);
        return back()->with('success','پیام شما با موفقیت ثبت شد. به‌زودی پاسخ می‌دهیم.');
    }
}
