<?php
// Ready-made business profiles. Applying one only changes settings/modules and
// creates missing pages/menus/demo rows; it never deletes existing content.
// A profile only *suggests* commerce defaults ('capabilities' + commerce
// settings below); it never locks them. Cart, quote, booking, price display
// and payment methods stay independent switches the admin can change any
// time from the «تجارت و سبد خرید» panel page — e.g. an industrial site can
// turn the cart on later without changing profile.
$baseModules = [
    'blog'=>true,'portfolio'=>false,'team'=>false,'faq'=>true,'certificates'=>false,
    'booking'=>false,'quotes'=>false,'custom_content'=>true,'forms'=>true,
    'newsletter'=>false,'comments'=>false,'api'=>true,'multisite'=>true,'shop'=>false,
];
return [
    'industrial' => [
        'name'=>'صنعتی / کارخانه','description'=>'کاتالوگ فنی، استعلام قیمت، گواهی‌ها و نمونه پروژه؛ سبد خرید به‌صورت پیش‌فرض خاموش است، اما هر زمان از صفحه «تجارت و سبد خرید» قابل فعال‌سازی است و پروفایل آن را قفل نمی‌کند',
        'theme'=>'industrial','commerce_mode'=>'quote','palette'=>'industrial',
        'modules'=>array_merge($baseModules,['portfolio'=>true,'team'=>true,'certificates'=>true,'quotes'=>true,'blog'=>true]),
        'capabilities'=>['commerce_cart_enabled'=>false,'commerce_quote_enabled'=>true,'commerce_booking_enabled'=>false,'commerce_show_prices'=>false,'commerce_online_payment_enabled'=>false],
        'settings'=>['header_layout'=>'industrial','footer_layout'=>'columns','hero_layout'=>'split','button_style'=>'sharp','card_style'=>'bordered','header_cta_text'=>'درخواست استعلام','header_cta_url'=>'/products','commerce_buy_button_text'=>'افزودن به سبد خرید','commerce_quote_button_text'=>'درخواست استعلام قیمت','commerce_payment_methods'=>'["offline","deposit"]','commerce_default_payment_method'=>'offline','commerce_deposit_percent'=>'30','commerce_guest_checkout'=>'0','commerce_mini_cart_enabled'=>'1'],
        'pages'=>[
            ['title'=>'درباره کارخانه','slug'=>'about','excerpt'=>'معرفی مجموعه صنعتی','blocks'=>[['type'=>'hero','data'=>['title'=>'توان تولید و مهندسی ما','subtitle'=>'کیفیت، ظرفیت و تحویل قابل اتکا']],['type'=>'stats','data'=>['items'=>[['value'=>'+۲۰','label'=>'سال تجربه'],['value'=>'+۵۰۰','label'=>'پروژه صنعتی'],['value'=>'۲۴/۷','label'=>'پشتیبانی فنی']]]],['type'=>'certificates','data'=>['title'=>'گواهی‌ها و مجوزها']]]],
            ['title'=>'توانمندی‌ها','slug'=>'capabilities','excerpt'=>'خطوط تولید و خدمات فنی','blocks'=>[['type'=>'services','data'=>['title'=>'توانمندی‌های تولید','items'=>[['title'=>'طراحی و مهندسی','text'=>'طراحی بر اساس نیاز پروژه'],['title'=>'تولید','text'=>'کنترل کیفیت در تمام مراحل'],['title'=>'نصب و راه‌اندازی','text'=>'اجرا و آموزش بهره‌برداری']]]],['type'=>'process','data'=>['title'=>'فرایند همکاری','items'=>[['title'=>'استعلام','text'=>'ثبت مشخصات فنی'],['title'=>'پیش‌فاکتور','text'=>'بررسی و قیمت‌گذاری'],['title'=>'تولید','text'=>'ساخت و کنترل کیفیت'],['title'=>'تحویل','text'=>'ارسال و راه‌اندازی']]]]]],
            ['title'=>'پروژه‌ها','slug'=>'projects','excerpt'=>'نمونه پروژه‌های اجراشده','blocks'=>[['type'=>'portfolio','data'=>['title'=>'پروژه‌های منتخب']]]],
        ],
        'menu'=>[['title'=>'خانه','url'=>'/'],['title'=>'محصولات صنعتی','url'=>'/products'],['title'=>'توانمندی‌ها','url'=>'/page/capabilities'],['title'=>'پروژه‌ها','url'=>'/portfolio'],['title'=>'درباره ما','url'=>'/page/about'],['title'=>'تماس','url'=>'/contact']],
        'categories'=>[['name'=>'تجهیزات صنعتی','slug'=>'industrial-equipment','type'=>'product']],
        'products'=>[['title'=>'دستگاه نمونه صنعتی','slug'=>'industrial-machine-demo','excerpt'=>'برای دریافت مشخصات فنی و پیش‌فاکتور استعلام بگیرید.','description'=>'<p>مشخصات این محصول نمونه را از پنل ویرایش کنید.</p>','specs'=>[['label'=>'توان','value'=>'بر اساس سفارش'],['label'=>'گارانتی','value'=>'۱۲ ماه']]]],
        'showcase'=>[
            ['type'=>'portfolio','title'=>'پروژه نمونه صنعتی','slug'=>'industrial-project-demo','excerpt'=>'اجرای پروژه برای یک مجموعه تولیدی'],
            ['type'=>'certificate','title'=>'گواهی کیفیت نمونه','slug'=>'quality-certificate-demo','excerpt'=>'گواهی‌ها و مجوزهای خود را اینجا ثبت کنید.'],
        ],
    ],
    'corporate' => [
        'name'=>'شرکتی / خدماتی','description'=>'خدمات، تیم، نمونه‌کار و جذب سرنخ','theme'=>'corporate','commerce_mode'=>'catalog','palette'=>'blue',
        'modules'=>array_merge($baseModules,['portfolio'=>true,'team'=>true,'newsletter'=>true]),
        'capabilities'=>['commerce_cart_enabled'=>false,'commerce_quote_enabled'=>false,'commerce_booking_enabled'=>false,'commerce_show_prices'=>false,'commerce_online_payment_enabled'=>false],
        'settings'=>['header_layout'=>'default','hero_layout'=>'centered','button_style'=>'rounded','card_style'=>'shadow','header_cta_text'=>'مشاوره رایگان','header_cta_url'=>'/contact'],
        'pages'=>[
            ['title'=>'درباره ما','slug'=>'about','blocks'=>[['type'=>'hero','data'=>['title'=>'درباره مجموعه ما','subtitle'=>'تیم ما در کنار شماست']],['type'=>'team','data'=>['title'=>'تیم ما']]]],
            ['title'=>'خدمات','slug'=>'services','blocks'=>[['type'=>'services','data'=>['title'=>'خدمات ما','items'=>[['title'=>'مشاوره','text'=>'تحلیل نیاز و مسیر اجرا'],['title'=>'اجرا','text'=>'تحویل مرحله‌ای و شفاف'],['title'=>'پشتیبانی','text'=>'همراهی پس از تحویل']]]]]],
        ],
        'menu'=>[['title'=>'خانه','url'=>'/'],['title'=>'خدمات','url'=>'/page/services'],['title'=>'نمونه‌کارها','url'=>'/portfolio'],['title'=>'مقالات','url'=>'/articles'],['title'=>'درباره ما','url'=>'/page/about'],['title'=>'تماس','url'=>'/contact']],
        'categories'=>[['name'=>'خدمات','slug'=>'services','type'=>'both']],
        'showcase'=>[['type'=>'portfolio','title'=>'نمونه‌کار نمونه','slug'=>'corporate-work-demo','excerpt'=>'شرح نتیجه پروژه را اینجا بنویسید.'],['type'=>'team','title'=>'عضو تیم نمونه','slug'=>'team-member-demo','excerpt'=>'مدیر پروژه']],
    ],
    'shop' => [
        'name'=>'فروشگاهی','description'=>'سبد، پرداخت، موجودی، تخفیف و حساب مشتری؛ استعلام و رزرو هم در صورت نیاز کنار سبد قابل فعال‌سازی‌اند','theme'=>'modern-shop','commerce_mode'=>'direct','palette'=>'emerald',
        'modules'=>array_merge($baseModules,['shop'=>true,'newsletter'=>true,'comments'=>true]),
        'capabilities'=>['commerce_cart_enabled'=>true,'commerce_quote_enabled'=>false,'commerce_booking_enabled'=>false,'commerce_show_prices'=>true,'commerce_online_payment_enabled'=>true],
        'settings'=>['header_layout'=>'shop','hero_layout'=>'split','button_style'=>'pill','card_style'=>'shadow','header_cta_text'=>'مشاهده محصولات','header_cta_url'=>'/products','commerce_buy_button_text'=>'افزودن به سبد خرید','commerce_after_add_to_cart'=>'stay','commerce_mini_cart_enabled'=>'1','commerce_guest_checkout'=>'1','commerce_payment_methods'=>'["zibal","offline","cod"]','commerce_default_payment_method'=>'zibal','cart_title'=>'سبد خرید','checkout_title'=>'تسویه حساب'],
        'pages'=>[['title'=>'درباره فروشگاه','slug'=>'about','blocks'=>[['type'=>'hero','data'=>['title'=>'خرید مطمئن و ارسال سریع','subtitle'=>'محصول باکیفیت، پشتیبانی واقعی']]]],['title'=>'شرایط ارسال و بازگشت','slug'=>'shipping-returns','blocks'=>[['type'=>'faq','data'=>['title'=>'پرسش‌های خرید','items'=>[['question'=>'زمان ارسال چقدر است؟','answer'=>'پس از پرداخت، سفارش آماده‌سازی و ارسال می‌شود.'],['question'=>'بازگشت کالا چگونه است؟','answer'=>'شرایط بازگشت را اینجا دقیق بنویسید.']]]]]]],
        'menu'=>[['title'=>'خانه','url'=>'/'],['title'=>'محصولات','url'=>'/products'],['title'=>'سبد خرید','url'=>'/cart'],['title'=>'درباره ما','url'=>'/page/about'],['title'=>'تماس','url'=>'/contact']],
        'categories'=>[['name'=>'محصولات نمونه','slug'=>'demo-products','type'=>'product']],
        'products'=>[['title'=>'محصول نمونه فروشگاهی','slug'=>'shop-product-demo','price'=>450000,'sale_price'=>390000,'stock'=>20,'manage_stock'=>true,'excerpt'=>'محصول نمونه برای شروع فروشگاه']],
    ],
    'catalog' => [
        'name'=>'کاتالوگ و استعلام قیمت','description'=>'نمایش محصول و استعلام قیمت؛ سبد خرید پیش‌فرض خاموش است و بعداً قابل فعال‌سازی است','theme'=>'shop','commerce_mode'=>'quote','palette'=>'slate',
        'modules'=>array_merge($baseModules,['quotes'=>true,'portfolio'=>true]),
        'capabilities'=>['commerce_cart_enabled'=>false,'commerce_quote_enabled'=>true,'commerce_booking_enabled'=>false,'commerce_show_prices'=>false,'commerce_online_payment_enabled'=>false],
        'settings'=>['header_layout'=>'default','hero_layout'=>'split','button_style'=>'rounded','card_style'=>'bordered','header_cta_text'=>'استعلام قیمت','header_cta_url'=>'/products','commerce_quote_button_text'=>'درخواست استعلام قیمت','commerce_buy_button_text'=>'افزودن به سبد خرید','commerce_mini_cart_enabled'=>'1','commerce_payment_methods'=>'["offline"]','commerce_default_payment_method'=>'offline'],
        'pages'=>[['title'=>'درباره ما','slug'=>'about','blocks'=>[['type'=>'hero','data'=>['title'=>'کاتالوگ محصولات ما','subtitle'=>'برای قیمت و موجودی استعلام بگیرید']]]]],
        'menu'=>[['title'=>'خانه','url'=>'/'],['title'=>'کاتالوگ','url'=>'/products'],['title'=>'درباره ما','url'=>'/page/about'],['title'=>'تماس','url'=>'/contact']],
        'categories'=>[['name'=>'دسته نمونه','slug'=>'catalog-demo','type'=>'product']],
        'products'=>[['title'=>'محصول کاتالوگی نمونه','slug'=>'catalog-product-demo','excerpt'=>'قیمت پس از استعلام اعلام می‌شود.']],
    ],
    'medical' => [
        'name'=>'پزشکی / کلینیک','description'=>'خدمات درمانی، پزشکان و درخواست نوبت','theme'=>'medical','commerce_mode'=>'catalog','palette'=>'teal',
        'modules'=>array_merge($baseModules,['team'=>true,'booking'=>true,'certificates'=>true]),
        'capabilities'=>['commerce_cart_enabled'=>false,'commerce_quote_enabled'=>false,'commerce_booking_enabled'=>true,'commerce_show_prices'=>false,'commerce_online_payment_enabled'=>false],
        'settings'=>['header_layout'=>'default','hero_layout'=>'split','button_style'=>'pill','card_style'=>'soft','header_cta_text'=>'درخواست نوبت','header_cta_url'=>'/booking','commerce_booking_button_text'=>'درخواست نوبت','commerce_payment_methods'=>'["zibal","offline"]','commerce_default_payment_method'=>'zibal'],
        'pages'=>[['title'=>'خدمات درمانی','slug'=>'services','blocks'=>[['type'=>'services','data'=>['title'=>'خدمات کلینیک','items'=>[['title'=>'ویزیت تخصصی','text'=>'ارزیابی و برنامه درمان'],['title'=>'پیگیری درمان','text'=>'همراهی در تمام مسیر']]]]]],['title'=>'درباره کلینیک','slug'=>'about','blocks'=>[['type'=>'team','data'=>['title'=>'پزشکان و تیم درمان']],['type'=>'certificates','data'=>['title'=>'مجوزها و گواهی‌ها']]]]],
        'menu'=>[['title'=>'خانه','url'=>'/'],['title'=>'خدمات','url'=>'/page/services'],['title'=>'پزشکان','url'=>'/team'],['title'=>'درخواست نوبت','url'=>'/booking'],['title'=>'تماس','url'=>'/contact']],
        'showcase'=>[['type'=>'team','title'=>'پزشک نمونه','slug'=>'doctor-demo','excerpt'=>'متخصص نمونه']],
    ],
    'restaurant' => [
        'name'=>'رستوران / کافه','description'=>'منو، گالری، رزرو میز و سفارش تماس','theme'=>'restaurant','commerce_mode'=>'showcase_price','palette'=>'warm',
        'modules'=>array_merge($baseModules,['booking'=>true,'portfolio'=>true,'newsletter'=>true]),
        'capabilities'=>['commerce_cart_enabled'=>false,'commerce_quote_enabled'=>false,'commerce_booking_enabled'=>true,'commerce_show_prices'=>true,'commerce_online_payment_enabled'=>false],
        'settings'=>['header_layout'=>'centered','hero_layout'=>'full','button_style'=>'pill','card_style'=>'soft','header_cta_text'=>'رزرو میز','header_cta_url'=>'/booking','commerce_booking_button_text'=>'رزرو میز','commerce_buy_button_text'=>'افزودن به سفارش','commerce_payment_methods'=>'["cod","zibal"]','commerce_default_payment_method'=>'cod'],
        'pages'=>[['title'=>'درباره رستوران','slug'=>'about','blocks'=>[['type'=>'hero','data'=>['title'=>'طعم تازه، فضای گرم','subtitle'=>'هر روز با مواد تازه']],['type'=>'gallery','data'=>['title'=>'فضای رستوران']]]]],
        'menu'=>[['title'=>'خانه','url'=>'/'],['title'=>'منو','url'=>'/products'],['title'=>'رزرو میز','url'=>'/booking'],['title'=>'درباره ما','url'=>'/page/about'],['title'=>'تماس','url'=>'/contact']],
        'categories'=>[['name'=>'غذای اصلی','slug'=>'main-dishes','type'=>'product']],
        'products'=>[['title'=>'غذای نمونه','slug'=>'restaurant-dish-demo','price'=>350000,'excerpt'=>'توضیح کوتاه غذا']],
    ],
    'education' => [
        'name'=>'آموزشی','description'=>'دوره‌ها، مدرس‌ها و پرسش‌ها؛ پیش‌فرض استعلام است، اما فروش آنلاین دوره با سبد هم قابل فعال‌سازی است','theme'=>'education','commerce_mode'=>'quote','palette'=>'violet',
        'modules'=>array_merge($baseModules,['team'=>true,'quotes'=>true,'newsletter'=>true,'comments'=>true]),
        'capabilities'=>['commerce_cart_enabled'=>false,'commerce_quote_enabled'=>true,'commerce_booking_enabled'=>false,'commerce_show_prices'=>false,'commerce_online_payment_enabled'=>false],
        'settings'=>['header_layout'=>'default','hero_layout'=>'centered','button_style'=>'rounded','card_style'=>'shadow','header_cta_text'=>'مشاهده دوره‌ها','header_cta_url'=>'/products','commerce_quote_button_text'=>'استعلام شهریه','commerce_buy_button_text'=>'ثبت‌نام در دوره','commerce_payment_methods'=>'["zibal","installments"]','commerce_default_payment_method'=>'zibal','commerce_installment_count'=>'3'],
        'pages'=>[['title'=>'درباره آموزشگاه','slug'=>'about','blocks'=>[['type'=>'stats','data'=>['items'=>[['value'=>'+۱۰۰۰','label'=>'دانشجو'],['value'=>'+۵۰','label'=>'دوره']]]],['type'=>'team','data'=>['title'=>'مدرس‌ها']]]]],
        'menu'=>[['title'=>'خانه','url'=>'/'],['title'=>'دوره‌ها','url'=>'/products'],['title'=>'مدرس‌ها','url'=>'/team'],['title'=>'مقالات','url'=>'/articles'],['title'=>'تماس','url'=>'/contact']],
        'categories'=>[['name'=>'دوره‌ها','slug'=>'courses','type'=>'product']],
        'products'=>[['title'=>'دوره نمونه','slug'=>'course-demo','excerpt'=>'برای شهریه و زمان‌بندی استعلام بگیرید.']],
        'showcase'=>[['type'=>'team','title'=>'مدرس نمونه','slug'=>'teacher-demo','excerpt'=>'مدرس دوره‌های تخصصی']],
    ],
    'blog' => [
        'name'=>'وبلاگ / رسانه','description'=>'مقاله، خبرنامه و نظرات','theme'=>'minimal','commerce_mode'=>'catalog','palette'=>'ink',
        'modules'=>array_merge($baseModules,['newsletter'=>true,'comments'=>true]),
        'capabilities'=>['commerce_cart_enabled'=>false,'commerce_quote_enabled'=>false,'commerce_booking_enabled'=>false,'commerce_show_prices'=>false,'commerce_online_payment_enabled'=>false],
        'settings'=>['header_layout'=>'minimal','hero_layout'=>'minimal','button_style'=>'rounded','card_style'=>'flat','header_cta_text'=>'آخرین مقالات','header_cta_url'=>'/articles'],
        'pages'=>[['title'=>'درباره رسانه','slug'=>'about','blocks'=>[['type'=>'text','data'=>['title'=>'درباره ما','body'=>'<p>رسانه‌ای برای محتوای تخصصی.</p>']]]]],
        'menu'=>[['title'=>'خانه','url'=>'/'],['title'=>'مقالات','url'=>'/articles'],['title'=>'درباره ما','url'=>'/page/about'],['title'=>'تماس','url'=>'/contact']],
        'categories'=>[['name'=>'عمومی','slug'=>'general','type'=>'article']],
        'articles'=>[['title'=>'مقاله نمونه','slug'=>'blog-post-demo','body'=>'<p>متن مقاله نمونه را از پنل ویرایش کنید.</p>']],
    ],
    'landing' => [
        'name'=>'لندینگ تک‌صفحه‌ای','description'=>'کمپین، معرفی محصول و جذب سرنخ','theme'=>'agency','commerce_mode'=>'catalog','palette'=>'sunset',
        'modules'=>array_merge($baseModules,['blog'=>false,'faq'=>true]),
        'capabilities'=>['commerce_cart_enabled'=>false,'commerce_quote_enabled'=>false,'commerce_booking_enabled'=>false,'commerce_show_prices'=>false,'commerce_online_payment_enabled'=>false],
        'settings'=>['header_layout'=>'minimal','footer_layout'=>'simple','hero_layout'=>'full','button_style'=>'pill','card_style'=>'soft','header_cta_text'=>'شروع کنید','header_cta_url'=>'/contact'],
        'pages'=>[['title'=>'لندینگ کمپین','slug'=>'landing','is_home'=>true,'template'=>'landing','blocks'=>[['type'=>'hero','data'=>['title'=>'پیشنهاد ویژه شما','subtitle'=>'مزیت اصلی را در یک جمله بگویید','button_text'=>'درخواست مشاوره','button_url'=>'/contact']],['type'=>'features','data'=>['title'=>'چرا ما؟','items'=>[['title'=>'سریع','text'=>'شروع در چند دقیقه'],['title'=>'مطمئن','text'=>'پشتیبانی واقعی'],['title'=>'شفاف','text'=>'بدون هزینه پنهان']]]],['type'=>'faq','data'=>['title'=>'پرسش‌های متداول','items'=>[['question'=>'چطور شروع کنم؟','answer'=>'فرم تماس را پر کنید.']]]],['type'=>'cta','data'=>['title'=>'همین حالا شروع کنید','button_text'=>'تماس با ما','button_url'=>'/contact']]]]],
        'menu'=>[['title'=>'خانه','url'=>'/'],['title'=>'تماس','url'=>'/contact']],
    ],
];
