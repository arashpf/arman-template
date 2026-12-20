<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\CustomForm;
use App\Services\LeadService;
use App\Support\CurrentSite;
use App\Support\Theme;
use Illuminate\Http\Request;
class CustomFormController extends Controller
{
    public function show(string $slug)
    {
        $form = CustomForm::where('slug', $slug)->where('is_active', true)->firstOrFail();
        return view(Theme::view('forms.show'), ['form' => $form]);
    }
    public function store(Request $request, string $slug)
    {
        $form = CustomForm::where('slug', $slug)->where('is_active', true)->firstOrFail();
        if (filled($request->input('website'))) {
            return back()->with('success', $form->success_message ?: 'پیام شما ثبت شد.');
        }
        $rules = []; $attributes = [];
        foreach ($form->fieldDefinitions() as $field) {
            $rule = [$field['required'] ? 'required' : 'nullable'];
            $rule[] = match ($field['type']) {
                'email' => 'email', 'number' => 'numeric',
                'checkbox' => 'boolean', default => 'string',
            };
            if ($field['type'] === 'select' && $field['options']) {
                $rule[] = 'in:'.implode(',', $field['options']);
            }
            $rule[] = 'max:5000';
            $rules[$field['name']] = $rule;
            $attributes[$field['name']] = $field['label'];
        }
        $data = $request->validate($rules, [], $attributes);
        $submission = $form->submissions()->create(['data' => $data, 'ip_address' => $request->ip()]);
        LeadService::capture(['source'=>'form','type'=>'other',
            'name'=>$data['name'] ?? $data['full_name'] ?? null,'email'=>$data['email'] ?? null,
            'phone'=>$data['phone'] ?? $data['mobile'] ?? null,'company'=>$data['company'] ?? null,
            'subject'=>$form->title ?? $form->name ?? 'فرم سایت','message'=>$data['message'] ?? null,
            'site_id'=>CurrentSite::id(),'source_type'=>'form_submissions','source_id'=>$submission->id,
            'ip_address'=>$request->ip(),'payload'=>['form_id'=>$form->id,'form_slug'=>$form->slug,'data'=>$data]]);
        \App\Support\Modules::hook('form.submitted', $form);
        return back()->with('success', $form->success_message ?: 'پیام شما با موفقیت ثبت شد.');
    }
}
