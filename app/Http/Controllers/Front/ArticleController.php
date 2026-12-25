<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;
class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->filled('category') ? Category::activeFor('article')->where('slug',$request->string('category'))->first() : null;
        $articles = Article::published()->with(['cover','category'])
            ->when($category, fn($q)=>$q->where('category_id',$category->id))
            ->latest('published_at')->latest('id')->paginate(12)->withQueryString();
        return view(\App\Support\Theme::view('articles.index'), ['articles'=>$articles,'categories'=>Category::activeFor('article')->get(),'activeCategory'=>$category]);
    }
    public function show(string $slug): View
    {
        $article = Article::published()->with(['cover','category','comments' => fn ($q) => $q->approved()->topLevel()->with(['replies' => fn ($r) => $r->approved()])])->where('slug',$slug)->firstOrFail();
        return view(\App\Support\Theme::view('articles.show'), compact('article'));
    }
}
