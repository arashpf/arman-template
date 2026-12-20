<?php
namespace Database\Seeders;
use App\Models\Menu;
use App\Models\Page;
use Illuminate\Database\Seeder;
class CmsSeeder extends Seeder
{
    public function run(): void
    {
        Page::firstOrCreate(['slug'=>'about'], [
            'title'=>'درباره ما','body'=>'<p>توضیحات درباره مجموعه شما در این برگه قرار می‌گیرد.</p>',
            'is_published'=>true,'sort_order'=>1,
            'meta_title'=>'درباره ما','meta_description'=>'درباره مجموعه ما',
        ]);
        $items = [
            ['title'=>'خانه','url'=>'/'],['title'=>'مقالات','url'=>'/articles'],
            ['title'=>'محصولات','url'=>'/products'],['title'=>'درباره ما','url'=>'/page/about'],
            ['title'=>'تماس با ما','url'=>'/contact'],
        ];
        foreach (['header'=>'منوی اصلی','footer'=>'منوی فوتر'] as $location => $name) {
            $menu = Menu::firstOrCreate(['location'=>$location], ['name'=>$name,'is_active'=>true]);
            if ($menu->items()->doesntExist()) {
                foreach ($items as $i => $item) $menu->items()->create([...$item,'sort_order'=>$i,'is_active'=>true]);
            }
        }
    }
}
