<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use App\Services\EmailTemplateRenderer;
use App\Services\LeadService;
use Illuminate\Support\Facades\Mail;
use Throwable;
use App\Support\CurrentSite;
use App\Support\Theme;
use Illuminate\Http\Request;
class BookingController extends Controller
{
    public function create()
    {
        return view(Theme::view('booking.create'));
    }
    public function store(Request $request)
    {
        abort_if(filled($request->input('website')), 422);
        $data = $request->validate([
            'name'=>['required','string','max:120'],'phone'=>['required','string','max:30'],
            'email'=>['nullable','email','max:190'],'service'=>['nullable','string','max:160'],
            'preferred_date'=>['nullable','date'],'preferred_time'=>['nullable','string','max:30'],
            'guests'=>['nullable','integer','min:1','max:1000'],
            'message'=>['nullable','string','max:2000'],
        ], [], ['name'=>'نام','phone'=>'شماره تماس']);
        $booking = BookingRequest::create([...$data,'site_id'=>CurrentSite::id(),'status'=>'new','ip_address'=>$request->ip()]);
        LeadService::capture(['source'=>'booking','type'=>'booking','name'=>$data['name'],'email'=>$data['email'] ?? null,
            'phone'=>$data['phone'],'subject'=>$data['service'] ?? 'درخواست رزرو','message'=>$data['message'] ?? null,
            'site_id'=>CurrentSite::id(),'source_type'=>'booking_requests','source_id'=>$booking->id,'ip_address'=>$request->ip(),
            'payload'=>['preferred_date'=>$data['preferred_date'] ?? null,'preferred_time'=>$data['preferred_time'] ?? null,'guests'=>$data['guests'] ?? null]]);
        $notify = \App\Models\Setting::get('email');
        if ($notify) {
            try {
                $mail = EmailTemplateRenderer::render('booking_received', [
                    'site_name'=>\App\Models\Setting::get('site_name','آرمان'),'customer_name'=>$data['name'],
                    'service'=>$data['service'] ?? 'رزرو','preferred_date'=>$data['preferred_date'] ?? '—',
                ], null, CurrentSite::id());
                Mail::raw($mail['body'], fn ($m) => $m->to($notify)->subject($mail['subject']));
            } catch (Throwable) {}
        }
        return back()->with('success', 'درخواست شما ثبت شد؛ برای هماهنگی نهایی تماس می‌گیریم.');
    }
}
