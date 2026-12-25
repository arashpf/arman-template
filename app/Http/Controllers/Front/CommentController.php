<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Comment;
use App\Models\Product;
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
        // fix108: every comment waits for the customer/builder to approve it
        // in the panel before it shows in the product comments box.
        Comment::create([
            'site_id' => $model->site_id,
            'commentable_type' => $model::class, 'commentable_id' => $model->id,
            'user_id' => $request->user()?->id,
            'name' => strip_tags($data['name']), 'email' => $data['email'] ?? null,
            'body' => strip_tags($data['body']),
            'status' => 'pending',
            'ip_address' => $request->ip(),
        ]);
        return back()->with('success', 'نظر شما ثبت شد و پس از تأیید نمایش داده می‌شود.');
    }
}
