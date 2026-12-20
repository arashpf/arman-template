<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Comment;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;
class CommentController extends Controller
{
    public function store(Request $request, string $type, string $slug)
    {
        abort_if(filled($request->input('website')), 422); // honeypot
        $model = match ($type) {
            'article' => Article::published()->where('slug', $slug)->firstOrFail(),
            'product' => Product::published()->where('slug', $slug)->firstOrFail(),
            default => abort(404),
        };
        $data = $request->validate([
            'name' => ['required','string','max:120'],
            'email' => ['nullable','email','max:190'],
            'body' => ['required','string','min:3','max:2000'],
        ], [], ['name'=>'نام','body'=>'متن نظر']);
        // Basic anti-spam: too many links means it waits for moderation anyway.
        $needsApproval = filter_var(Setting::get('comments_require_approval', '1'), FILTER_VALIDATE_BOOLEAN)
            || substr_count($data['body'], 'http') > 2;
        Comment::create([
            'commentable_type' => $model::class, 'commentable_id' => $model->id,
            'user_id' => $request->user()?->id,
            'name' => strip_tags($data['name']), 'email' => $data['email'] ?? null,
            'body' => strip_tags($data['body']),
            'status' => $needsApproval ? 'pending' : 'approved',
            'ip_address' => $request->ip(),
        ]);
        return back()->with('success', $needsApproval
            ? 'نظر شما ثبت شد و پس از تأیید مدیر نمایش داده می‌شود.'
            : 'نظر شما منتشر شد.');
    }
}
