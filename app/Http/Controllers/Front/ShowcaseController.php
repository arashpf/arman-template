<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\ShowcaseItem;
use App\Support\Theme;
use Illuminate\Http\Request;
class ShowcaseController extends Controller
{
    public const ROUTES = [
        'portfolio'=>['type'=>'portfolio','module'=>'portfolio','title'=>'نمونه‌کارها و پروژه‌ها'],
        'team'=>['type'=>'team','module'=>'team','title'=>'تیم ما'],
        'faq'=>['type'=>'faq','module'=>'faq','title'=>'پرسش‌های متداول'],
        'certificates'=>['type'=>'certificate','module'=>'certificates','title'=>'گواهی‌ها و مجوزها'],
        'services-list'=>['type'=>'service','module'=>'portfolio','title'=>'خدمات'],
    ];
    public function index(Request $request, string $section)
    {
        $config = self::ROUTES[$section] ?? abort(404);
        abort_unless(\App\Support\Modules::enabled($config['module']), 404);
        $items = ShowcaseItem::published()->ofType($config['type'])->with('cover')->paginate(12)->withQueryString();
        return view(Theme::view('showcase.index'), ['items'=>$items,'section'=>$section,'sectionTitle'=>$config['title']]);
    }
    public function show(string $section, string $slug)
    {
        $config = self::ROUTES[$section] ?? abort(404);
        abort_unless(\App\Support\Modules::enabled($config['module']), 404);
        $item = ShowcaseItem::published()->ofType($config['type'])->with('cover')->where('slug', $slug)->firstOrFail();
        return view(Theme::view('showcase.show'), ['item'=>$item,'section'=>$section,'sectionTitle'=>$config['title']]);
    }
}
