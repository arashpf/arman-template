<?php

return [
    'general' => [
        'site_name'    => ['label' => 'نام سایت', 'type' => 'text'],
        'site_logo'    => ['label' => 'لوگو', 'type' => 'media'],
        'site_favicon' => ['label' => 'فاوآیکون', 'type' => 'media'],
        'enamad_link'  => ['label' => 'لینک اینماد', 'type' => 'text'],
    ],
    'contact' => [
        'phone'    => ['label' => 'شماره تماس', 'type' => 'text'],
        'whatsapp' => ['label' => 'شماره واتساپ', 'type' => 'text'],
        'email'    => ['label' => 'ایمیل', 'type' => 'text'],
        'address'  => ['label' => 'آدرس', 'type' => 'textarea'],
        'map_lat'  => ['label' => 'عرض جغرافیایی (Lat)', 'type' => 'text'],
        'map_lng'  => ['label' => 'طول جغرافیایی (Lng)', 'type' => 'text'],
        'map_zoom' => ['label' => 'زوم نقشه', 'type' => 'text'],
    ],
    'payment' => [
        'zibal_merchant' => ['label' => 'مرچنت کد زیبال', 'type' => 'text'],
    ],
    'seo' => [
        'meta_title'       => ['label' => 'عنوان سئو', 'type' => 'text'],
        'meta_description' => ['label' => 'توضیحات متا', 'type' => 'textarea'],
    ],
];