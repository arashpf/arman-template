<?php
namespace Database\Seeders;
use App\Models\Setting;
use Illuminate\Database\Seeder;
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'general' => ['site_name'=>'نام سایت شما','site_tagline'=>'شعار سایت شما','primary_color'=>'#2563eb','about_text'=>'توضیحات درباره مجموعه شما در این بخش قرار می‌گیرد.','footer_text'=>'','enamad_link'=>''],
            'contact' => ['phone'=>'۰۲۱-۰۰۰۰۰۰۰۰','whatsapp'=>'989000000000','email'=>'info@example.com','address'=>'آدرس کامل مجموعه شما','map_lat'=>'35.6892','map_lng'=>'51.3890','map_zoom'=>'15','instagram'=>'','telegram'=>''],
            'theme' => ['active_theme'=>'corporate','color_palette'=>'blue','secondary_color'=>'#0f172a','font_family'=>'vazirmatn','font_scale'=>'normal','radius_scale'=>'normal','spacing_scale'=>'normal','color_mode'=>'light','button_style'=>'rounded','card_style'=>'shadow','hero_layout'=>'centered','content_width'=>'normal','logo_height'=>'40'],
            'header' => ['header_layout'=>'default','header_sticky'=>'1','header_show_search'=>'1','header_show_phone'=>'0','header_show_cart'=>'1','header_cta_text'=>'','header_cta_url'=>''],
            'footer' => ['footer_layout'=>'columns','footer_show_newsletter'=>'1','footer_show_social'=>'1','footer_show_badges'=>'1'],
            'commerce' => ['commerce_mode'=>'direct','products_label'=>'محصولات','quote_button_text'=>'درخواست استعلام قیمت'],
            'operations' => ['maintenance_enabled'=>'0','maintenance_title'=>'به‌زودی برمی‌گردیم','maintenance_message'=>'سایت در حال به‌روزرسانی است.','cookie_consent_enabled'=>'0'],
            'shop' => ['shop_enabled'=>'1','currency_label'=>'تومان','order_notification_email'=>'','comments_require_approval'=>'1'],
            'seo' => ['meta_title'=>'نام سایت شما','meta_description'=>'توضیحات متای سایت'],
        ];
        foreach ($defaults as $group => $items) foreach ($items as $key => $value) {
            // Do not overwrite settings an admin has already changed.
            if (Setting::where('key', $key)->doesntExist()) Setting::set($key, $value, $group);
        }
    }
}
