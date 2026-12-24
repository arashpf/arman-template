<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Page;
use App\Models\Product;
use Illuminate\View\View;
class HomeController extends Controller
{
    public function __invoke(): View
    {
        // fix-42: a filled «کد صفحه اصلی» replaces only the homepage
        // content (whatever the active theme's home view is); the
        // layout — header and footer — stays exactly as it was.
        $homeCustomCode = \App\Support\CustomCode::homeCode();
        return view($homeCustomCode !== '' ? 'front.home' : \App\Support\Theme::view('home'), [
            'homeCustomCode' => $homeCustomCode,
            'latestArticles' => Article::published()->with(['cover','category'])->latest('published_at')->latest('id')->take(6)->get(),
            'latestProducts' => Product::published()->with(['cover','category'])->take(6)->get(),
            'homePage' => Page::published()->where('is_home', true)->first(),
        ]);
    }
}
