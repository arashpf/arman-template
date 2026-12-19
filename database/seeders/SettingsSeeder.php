<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'general' => [
                'site_name'    => 'نام سایت شما',
                'enamad_link'  => '',
            ],
            'contact' => [
                'phone'    => '۰۲۱-۰۰۰۰۰۰۰۰',
                'whatsapp' => '989000000000',
                'email'    => 'info@example.com',
                'address'  => 'آدرس کامل مجموعه شما',
                'map_lat'  => '35.6892',
                'map_lng'  => '51.3890',
                'map_zoom' => '15',
            ],
            'payment' => [
                'zibal_merchant' => '',
            ],
            'seo' => [
                'meta_title'       => 'عنوان سئوی سایت',
                'meta_description' => 'توضیحات متای سایت',
            ],
        ];

        foreach ($defaults as $group => $items) {
            foreach ($items as $key => $value) {
                Setting::set($key, $value, $group);
            }
        }
    }
}