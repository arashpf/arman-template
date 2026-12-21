<?php
/*
|--------------------------------------------------------------------------
| کتابخانه قالب‌های آرمان (v7)
|--------------------------------------------------------------------------
| هر قالب: نام، توضیح، رنگ پیش‌فرض، پالت پیشنهادی و پیش‌فرض‌های شخصی‌ساز.
| انتخاب قالب در شخصی‌ساز این پیش‌فرض‌ها را اعمال می‌کند؛ مدیر می‌تواند
| همه را جداگانه تغییر دهد. ویوها در resources/views/themes/{key}/ روی
| layout مشترک شخصی‌ساز سوارند؛ تمایز از data-theme در app.css و صفحه
| اصلی اختصاصی هر قالب می‌آید.
*/
return [
    'corporate'=>['name'=>'شرکتی','description'=>'مناسب شرکت، صنعت و خدمات','primary'=>'#2563eb','secondary'=>'#0f172a','palette'=>'blue',
        'defaults'=>['header_layout'=>'default','footer_layout'=>'columns','hero_layout'=>'split','radius_scale'=>'normal','spacing_scale'=>'normal','card_style'=>'shadow'],
        'industries'=>['corporate','services']],
    'shop'=>['name'=>'فروشگاهی / کاتالوگی','description'=>'تمرکز بر محصول، کاتالوگ و استعلام','primary'=>'#059669','secondary'=>'#111827','palette'=>'emerald',
        'defaults'=>['header_layout'=>'shop','footer_layout'=>'columns','hero_layout'=>'centered','radius_scale'=>'normal','spacing_scale'=>'normal','card_style'=>'shadow'],
        'industries'=>['shop','catalog']],
    'minimal'=>['name'=>'مینیمال / وبلاگی','description'=>'ساده و خوانا برای محتوا و لندینگ','primary'=>'#111827','secondary'=>'#6b7280','palette'=>'ink',
        'defaults'=>['header_layout'=>'minimal','footer_layout'=>'minimal','hero_layout'=>'minimal','radius_scale'=>'sharp','spacing_scale'=>'airy','card_style'=>'flat'],
        'industries'=>['blog','landing']],
    // ---- قالب‌های جدید v7 ----
    'industrial'=>['name'=>'صنعتی کارخانه‌ای','description'=>'تیره و محکم برای کارخانه و تجهیزات B2B؛ نوار تماس، کاتالوگ و استعلام در مرکز','primary'=>'#ea580c','secondary'=>'#111827','palette'=>'industrial',
        'defaults'=>['header_layout'=>'industrial','footer_layout'=>'columns','hero_layout'=>'split','radius_scale'=>'sharp','spacing_scale'=>'compact','card_style'=>'bordered','header_show_phone'=>'1'],
        'industries'=>['industrial','catalog']],
    'medical'=>['name'=>'پزشکی / خدماتی','description'=>'روشن و آرام برای کلینیک و خدمات؛ نوبت، تیم درمان و اعتمادسازی','primary'=>'#0d9488','secondary'=>'#134e4a','palette'=>'teal',
        'defaults'=>['header_layout'=>'default','footer_layout'=>'columns','hero_layout'=>'split','radius_scale'=>'rounded','spacing_scale'=>'airy','card_style'=>'soft','header_show_phone'=>'1'],
        'industries'=>['medical','services','booking']],
    'modern-shop'=>['name'=>'فروشگاهی مدرن','description'=>'ویترینی و پرکنتراست برای فروشگاه آنلاین؛ محصول و سبد در مرکز توجه','primary'=>'#7c3aed','secondary'=>'#1e1b4b','palette'=>'violet',
        'defaults'=>['header_layout'=>'shop','footer_layout'=>'columns','hero_layout'=>'centered','radius_scale'=>'rounded','spacing_scale'=>'normal','card_style'=>'shadow','header_show_cart'=>'1','header_show_search'=>'1'],
        'industries'=>['shop','landing']],
    // ---- قالب‌های آماده جدید v9 (تحویل سایت مشتری) ----
    'restaurant'=>['name'=>'رستوران / کافه','description'=>'گرم و اشتهاآور برای رستوران و کافه؛ منو، رزرو میز و سفارش تماس در مرکز','primary'=>'#b45309','secondary'=>'#431407','palette'=>'warm',
        'defaults'=>['header_layout'=>'default','footer_layout'=>'columns','hero_layout'=>'centered','radius_scale'=>'rounded','spacing_scale'=>'airy','card_style'=>'soft','header_show_phone'=>'1'],
        'industries'=>['restaurant','cafe','booking']],
    'education'=>['name'=>'آموزشگاه / دوره','description'=>'بنفش و پرانرژی برای آموزشگاه و دوره آنلاین؛ دوره‌ها، مدرس و ثبت‌نام','primary'=>'#7c3aed','secondary'=>'#2e1065','palette'=>'violet',
        'defaults'=>['header_layout'=>'default','footer_layout'=>'columns','hero_layout'=>'split','radius_scale'=>'rounded','spacing_scale'=>'normal','card_style'=>'shadow','header_cta_text'=>'ثبت‌نام دوره','header_cta_url'=>'/contact'],
        'industries'=>['education','courses']],
    'real-estate'=>['name'=>'املاک','description'=>'سرمه‌ای و طلایی برای مشاور املاک؛ فایل‌ها، جستجو و تماس سریع','primary'=>'#b8860b','secondary'=>'#0b1f3a','palette'=>'estate',
        'defaults'=>['header_layout'=>'default','footer_layout'=>'columns','hero_layout'=>'full','radius_scale'=>'normal','spacing_scale'=>'normal','card_style'=>'shadow','header_show_phone'=>'1','header_show_search'=>'1'],
        'industries'=>['real-estate','catalog']],
    'portfolio'=>['name'=>'شخصی / نمونه‌کار','description'=>'تیره و مینیمال برای فریلنسر و نمونه‌کار؛ پروژه‌ها و معرفی شخصی در مرکز','primary'=>'#111827','secondary'=>'#000000','palette'=>'ink',
        'defaults'=>['header_layout'=>'minimal','footer_layout'=>'minimal','hero_layout'=>'minimal','radius_scale'=>'sharp','spacing_scale'=>'airy','card_style'=>'flat'],
        'industries'=>['portfolio','personal','blog']],
    'agency'=>['name'=>'آژانس / لندینگ','description'=>'پرکنتراست و تبلیغاتی برای آژانس و لندینگ کمپین؛ CTA و جذب سرنخ','primary'=>'#db2777','secondary'=>'#581c87','palette'=>'sunset',
        'defaults'=>['header_layout'=>'transparent','footer_layout'=>'simple','hero_layout'=>'centered','radius_scale'=>'pill','spacing_scale'=>'airy','card_style'=>'soft','button_style'=>'pill'],
        'industries'=>['agency','landing','services']],
    'beauty'=>['name'=>'سالن زیبایی','description'=>'لطیف و روشن برای سالن زیبایی و خدمات آرایشی؛ رزرو نوبت و گالری','primary'=>'#be185d','secondary'=>'#500724','palette'=>'rose',
        'defaults'=>['header_layout'=>'centered','footer_layout'=>'columns','hero_layout'=>'split','radius_scale'=>'pill','spacing_scale'=>'airy','card_style'=>'soft','header_show_phone'=>'1','button_style'=>'pill'],
        'industries'=>['beauty','salon','booking']],
    'palettes'=>[
        'blue'=>['name'=>'آبی شرکتی','primary'=>'#2563eb','secondary'=>'#0f172a','accent'=>'#38bdf8','surface'=>'#ffffff','background'=>'#f8fafc','text'=>'#1f2937'],
        'industrial'=>['name'=>'صنعتی خاکستری/نارنجی','primary'=>'#ea580c','secondary'=>'#1f2937','accent'=>'#f59e0b','surface'=>'#ffffff','background'=>'#f3f4f6','text'=>'#111827'],
        'emerald'=>['name'=>'سبز فروشگاهی','primary'=>'#059669','secondary'=>'#111827','accent'=>'#34d399','surface'=>'#ffffff','background'=>'#f0fdf4','text'=>'#1f2937'],
        'slate'=>['name'=>'خاکستری کاتالوگ','primary'=>'#334155','secondary'=>'#0f172a','accent'=>'#0ea5e9','surface'=>'#ffffff','background'=>'#f8fafc','text'=>'#1e293b'],
        'teal'=>['name'=>'فیروزه‌ای پزشکی','primary'=>'#0d9488','secondary'=>'#134e4a','accent'=>'#2dd4bf','surface'=>'#ffffff','background'=>'#f0fdfa','text'=>'#134e4a'],
        'warm'=>['name'=>'گرم رستورانی','primary'=>'#b45309','secondary'=>'#431407','accent'=>'#f59e0b','surface'=>'#fffbeb','background'=>'#fff7ed','text'=>'#431407'],
        'violet'=>['name'=>'بنفش آموزشی','primary'=>'#7c3aed','secondary'=>'#2e1065','accent'=>'#a78bfa','surface'=>'#ffffff','background'=>'#f5f3ff','text'=>'#2e1065'],
        'ink'=>['name'=>'مشکی رسانه‌ای','primary'=>'#111827','secondary'=>'#000000','accent'=>'#dc2626','surface'=>'#ffffff','background'=>'#fafafa','text'=>'#111827'],
        'sunset'=>['name'=>'غروب لندینگ','primary'=>'#db2777','secondary'=>'#581c87','accent'=>'#fb923c','surface'=>'#ffffff','background'=>'#fdf2f8','text'=>'#500724'],
        'dark'=>['name'=>'تیره مدرن','primary'=>'#38bdf8','secondary'=>'#020617','accent'=>'#818cf8','surface'=>'#111827','background'=>'#030712','text'=>'#e5e7eb'],
        'steel'=>['name'=>'فولادی صنعتی','primary'=>'#f97316','secondary'=>'#0c0a09','accent'=>'#facc15','surface'=>'#ffffff','background'=>'#f5f5f4','text'=>'#1c1917'],
        'clinic'=>['name'=>'کلینیک روشن','primary'=>'#0284c7','secondary'=>'#0c4a6e','accent'=>'#22d3ee','surface'=>'#ffffff','background'=>'#f0f9ff','text'=>'#164e63'],
        'boutique'=>['name'=>'بوتیک مدرن','primary'=>'#db2777','secondary'=>'#1f2937','accent'=>'#f59e0b','surface'=>'#ffffff','background'=>'#fff1f2','text'=>'#1f2937'],
        'estate'=>['name'=>'سرمه‌ای/طلایی املاک','primary'=>'#b8860b','secondary'=>'#0b1f3a','accent'=>'#d4af37','surface'=>'#ffffff','background'=>'#f8f7f2','text'=>'#1c2430'],
        'rose'=>['name'=>'رز سالن زیبایی','primary'=>'#be185d','secondary'=>'#500724','accent'=>'#f9a8d4','surface'=>'#ffffff','background'=>'#fff7fa','text'=>'#4a1030'],
    ],
];
