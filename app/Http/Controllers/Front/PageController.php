<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\View\View;
class PageController extends Controller
{
    public function show(string $slug): View
    {
        $page = Page::published()->with('cover')->where('slug',$slug)->firstOrFail();
        return view(\App\Support\Theme::view('pages.show'), compact('page'));
    }
}
