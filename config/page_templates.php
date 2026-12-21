<?php
return [
    'corporate-home'=>['name'=>'صفحه اصلی شرکتی','template'=>'default','is_home'=>true,'blocks'=>[
        ['type'=>'hero','data'=>['title'=>'عنوان اصلی شرکت','subtitle'=>'مزیت رقابتی شما','button_text'=>'تماس با ما','button_url'=>'/contact']],
        ['type'=>'services','data'=>['title'=>'خدمات ما','items'=>[['title'=>'خدمت اول','text'=>'توضیح خدمت'],['title'=>'خدمت دوم','text'=>'توضیح خدمت'],['title'=>'خدمت سوم','text'=>'توضیح خدمت']]]],
        ['type'=>'portfolio','data'=>['title'=>'نمونه‌کارها']],
        ['type'=>'cta','data'=>['title'=>'پروژه‌ای دارید؟','button_text'=>'درخواست مشاوره','button_url'=>'/contact']],
    ]],
    'industrial-product'=>['name'=>'معرفی محصول صنعتی','template'=>'default','blocks'=>[
        ['type'=>'hero','data'=>['title'=>'نام محصول صنعتی','subtitle'=>'کاربرد و ظرفیت محصول']],
        ['type'=>'spec_table','data'=>['title'=>'مشخصات فنی','items'=>[['label'=>'مدل','value'=>'—'],['label'=>'توان','value'=>'—'],['label'=>'گارانتی','value'=>'—']]]],
        ['type'=>'process','data'=>['title'=>'مراحل سفارش','items'=>[['title'=>'استعلام','text'=>'ارسال مشخصات'],['title'=>'پیش‌فاکتور','text'=>'قیمت و زمان تحویل'],['title'=>'تولید','text'=>'ساخت و کنترل کیفیت']]]],
        ['type'=>'catalog_download','data'=>['title'=>'دانلود کاتالوگ فنی']],
    ]],
    'landing'=>['name'=>'لندینگ فروش','template'=>'landing','blocks'=>[
        ['type'=>'hero','data'=>['title'=>'پیشنهاد اصلی','subtitle'=>'دلیل اقدام همین حالا','button_text'=>'شروع کنید','button_url'=>'/contact']],
        ['type'=>'features','data'=>['title'=>'مزیت‌ها','items'=>[['title'=>'مزیت اول','text'=>'توضیح'],['title'=>'مزیت دوم','text'=>'توضیح'],['title'=>'مزیت سوم','text'=>'توضیح']]]],
        ['type'=>'testimonials','data'=>['title'=>'نظر مشتریان','items'=>[['name'=>'مشتری نمونه','text'=>'تجربه همکاری عالی بود.']]]],
        ['type'=>'faq','data'=>['title'=>'پرسش‌ها','items'=>[['question'=>'سؤال نمونه؟','answer'=>'پاسخ نمونه.']]]],
        ['type'=>'cta','data'=>['title'=>'همین حالا اقدام کنید','button_text'=>'تماس','button_url'=>'/contact']],
    ]],
    'about-team'=>['name'=>'درباره ما و تیم','template'=>'default','blocks'=>[
        ['type'=>'hero','data'=>['title'=>'درباره ما','subtitle'=>'داستان و مأموریت مجموعه']],
        ['type'=>'stats','data'=>['items'=>[['value'=>'+۱۰','label'=>'سال تجربه'],['value'=>'+۱۰۰','label'=>'مشتری']]]],
        ['type'=>'team','data'=>['title'=>'تیم ما']],
        ['type'=>'certificates','data'=>['title'=>'گواهی‌ها و مجوزها']],
    ]],

    // ---- الگوهای صنعتی v7 (فقط از نوع بلوک‌های موجود استفاده می‌کنند) ----
    'industrial-home'=>['name'=>'صفحه اصلی صنعتی','template'=>'default','is_home'=>true,'industry'=>'industrial','theme'=>'industrial','blocks'=>[
        ['type'=>'hero','data'=>['title'=>'تولیدکننده تجهیزات صنعتی','subtitle'=>'کیفیت، ظرفیت و تحویل به‌موقع','button_text'=>'مشاهده کاتالوگ','button_url'=>'/products']],
        ['type'=>'stats','data'=>['items'=>[['value'=>'+۱۵','label'=>'سال تجربه'],['value'=>'+۳۰۰','label'=>'مشتری صنعتی'],['value'=>'۲۴','label'=>'ماه گارانتی']]]],
        ['type'=>'services','data'=>['title'=>'توانمندی‌ها','items'=>[['title'=>'تولید سفارشی','text'=>'ساخت بر اساس نقشه و مشخصات شما'],['title'=>'کنترل کیفیت','text'=>'بازرسی مرحله‌ای و تست نهایی'],['title'=>'پشتیبانی فنی','text'=>'نصب، راه‌اندازی و قطعات یدکی']]]],
        ['type'=>'process','data'=>['title'=>'مراحل سفارش','items'=>[['title'=>'استعلام','text'=>'ارسال مشخصات'],['title'=>'پیش‌فاکتور','text'=>'قیمت و زمان تحویل'],['title'=>'تولید','text'=>'ساخت و کنترل کیفیت'],['title'=>'تحویل','text'=>'ارسال و پشتیبانی']]]],
        ['type'=>'catalog_download','data'=>['title'=>'دانلود کاتالوگ فنی','text'=>'مشخصات کامل محصولات در یک فایل']],
        ['type'=>'cta','data'=>['title'=>'برای استعلام قیمت آماده‌ایم','button_text'=>'درخواست استعلام','button_url'=>'/contact']],
    ]],
    'medical-home'=>['name'=>'صفحه اصلی کلینیک / پزشکی','template'=>'default','is_home'=>true,'industry'=>'medical','theme'=>'medical','blocks'=>[
        ['type'=>'hero','data'=>['title'=>'مرکز تخصصی درمان','subtitle'=>'نوبت سریع، تیم مجرب و پیگیری تا بهبود','button_text'=>'درخواست نوبت','button_url'=>'/contact']],
        ['type'=>'services','data'=>['title'=>'خدمات درمانی','items'=>[['title'=>'ویزیت تخصصی','text'=>'تشخیص دقیق و برنامه درمان'],['title'=>'مشاوره آنلاین','text'=>'بدون مراجعه حضوری'],['title'=>'پیگیری درمان','text'=>'همراهی تا بهبود کامل']]]],
        ['type'=>'team','data'=>['title'=>'پزشکان و تیم درمان']],
        ['type'=>'testimonials','data'=>['title'=>'تجربه مراجعان','items'=>[['name'=>'مراجع نمونه','text'=>'پذیرش سریع و برخورد حرفه‌ای بود.']]]],
        ['type'=>'faq','data'=>['title'=>'پرسش‌های متداول','items'=>[['question'=>'چطور نوبت بگیرم؟','answer'=>'از فرم تماس درخواست ثبت کنید؛ پذیرش تماس می‌گیرد.'],['question'=>'بیمه قبول می‌کنید؟','answer'=>'پوشش بیمه را از پذیرش بپرسید.']]]],
        ['type'=>'map_contact','data'=>['title'=>'آدرس و تماس']],
    ]],
    'modern-shop-home'=>['name'=>'صفحه اصلی فروشگاه مدرن','template'=>'default','is_home'=>true,'industry'=>'shop','theme'=>'modern-shop','blocks'=>[
        ['type'=>'hero','data'=>['title'=>'پیشنهادهای این هفته','subtitle'=>'خرید آنلاین با ارسال سریع و ضمانت اصالت','button_text'=>'مشاهده محصولات','button_url'=>'/products']],
        ['type'=>'features','data'=>['title'=>'چرا از ما بخرید؟','items'=>[['title'=>'ضمانت اصالت','text'=>'کالای اصل با گارانتی'],['title'=>'ارسال سریع','text'=>'تحویل در کوتاه‌ترین زمان'],['title'=>'پرداخت امن','text'=>'درگاه رسمی و رسید فوری']]]],
        ['type'=>'pricing','data'=>['title'=>'بسته‌های پیشنهادی','items'=>[['title'=>'پایه','price'=>'—','features'=>'مناسب شروع'],['title'=>'پیشنهاد ویژه','price'=>'—','features'=>'پرفروش‌ترین انتخاب']]]],
        ['type'=>'testimonials','data'=>['title'=>'نظر خریداران','items'=>[['name'=>'خریدار نمونه','text'=>'کیفیت و ارسال عالی بود.']]]],
        ['type'=>'countdown','data'=>['title'=>'پایان جشنواره فروش','ends_at'=>'','button_text'=>'خرید کنید','button_url'=>'/products']],
        ['type'=>'cta','data'=>['title'=>'همین حالا خرید کنید','button_text'=>'رفتن به فروشگاه','button_url'=>'/products']],
    ]],
    'restaurant-home'=>['name'=>'صفحه اصلی رستوران','template'=>'default','is_home'=>true,'industry'=>'restaurant','theme'=>'restaurant','blocks'=>[
        ['type'=>'hero','data'=>['title'=>'طعم اصیل، فضای دلنشین','subtitle'=>'رزرو میز و سفارش آنلاین','button_text'=>'مشاهده منو','button_url'=>'/products']],
        ['type'=>'features','data'=>['title'=>'چرا ما؟','items'=>[['title'=>'مواد تازه','text'=>'خرید روزانه'],['title'=>'سرآشپز مجرب','text'=>'دستورهای اصیل'],['title'=>'ارسال سریع','text'=>'گرم و به‌موقع']]]],
        ['type'=>'gallery','data'=>['title'=>'فضای رستوران','media_ids'=>[]]],
        ['type'=>'testimonials','data'=>['title'=>'نظر مهمانان','items'=>[['name'=>'مهمان نمونه','text'=>'کیفیت غذا فوق‌العاده بود.']]]],
        ['type'=>'map_contact','data'=>['title'=>'آدرس و رزرو']],
    ]],
    'education-course'=>['name'=>'معرفی دوره آموزشی','template'=>'default','industry'=>'education','theme'=>'education','blocks'=>[
        ['type'=>'hero','data'=>['title'=>'نام دوره آموزشی','subtitle'=>'در پایان دوره چه مهارتی کسب می‌کنید؟','button_text'=>'ثبت‌نام دوره','button_url'=>'/contact']],
        ['type'=>'features','data'=>['title'=>'سرفصل‌ها','items'=>[['title'=>'فصل اول','text'=>'مبانی'],['title'=>'فصل دوم','text'=>'کار عملی'],['title'=>'پروژه نهایی','text'=>'نمونه‌کار واقعی']]]],
        ['type'=>'process','data'=>['title'=>'مسیر یادگیری','items'=>[['title'=>'ثبت‌نام','text'=>'انتخاب دوره'],['title'=>'آموزش','text'=>'جلسات و تمرین'],['title'=>'مدرک','text'=>'گواهی پایان دوره']]]],
        ['type'=>'pricing','data'=>['title'=>'شهریه','items'=>[['title'=>'ثبت‌نام عادی','price'=>'—','features'=>'دسترسی کامل به دوره']]]],
        ['type'=>'faq','data'=>['title'=>'پرسش‌ها','items'=>[['question'=>'دوره آنلاین است؟','answer'=>'بله، با دسترسی همیشگی.']]]],
    ]],
    'services-booking'=>['name'=>'خدمات و رزرو نوبت','template'=>'default','industry'=>'services','blocks'=>[
        ['type'=>'hero','data'=>['title'=>'خدمات تخصصی ما','subtitle'=>'رزرو آنلاین در چند دقیقه','button_text'=>'رزرو نوبت','button_url'=>'/contact']],
        ['type'=>'services','data'=>['title'=>'خدمات','items'=>[['title'=>'خدمت اول','text'=>'توضیح و مدت انجام'],['title'=>'خدمت دوم','text'=>'توضیح و مدت انجام'],['title'=>'خدمت سوم','text'=>'توضیح و مدت انجام']]]],
        ['type'=>'pricing','data'=>['title'=>'تعرفه‌ها','items'=>[['title'=>'پایه','price'=>'—','features'=>'خدمات اصلی'],['title'=>'کامل','price'=>'—','features'=>'همه خدمات + پشتیبانی']]]],
        ['type'=>'contact_form','data'=>['title'=>'فرم درخواست نوبت']],
    ]],
    'faq-contact'=>['name'=>'پرسش‌ها و تماس','template'=>'default','industry'=>'general','blocks'=>[
        ['type'=>'hero','data'=>['title'=>'پاسخ پرسش‌های شما','subtitle'=>'اگر پاسخ را نیافتید، پیام بفرستید']],
        ['type'=>'faq','data'=>['title'=>'پرسش‌های متداول','items'=>[['question'=>'سؤال نمونه؟','answer'=>'پاسخ نمونه.']]]],
        ['type'=>'map_contact','data'=>['title'=>'راه‌های تماس']],
        ['type'=>'contact_form','data'=>['title'=>'ارسال پیام']],
    ]],
    // ---- قالب برگه‌های v9 ----
    'real-estate-home'=>['name'=>'صفحه اصلی املاک','template'=>'default','is_home'=>true,'industry'=>'real-estate','theme'=>'real-estate','blocks'=>[
        ['type'=>'hero','data'=>['title'=>'خانه بعدی‌تان اینجاست','subtitle'=>'خرید، فروش و اجاره با مشاوره کارشناسی','button_text'=>'مشاوره رایگان','button_url'=>'/contact']],
        ['type'=>'features','data'=>['title'=>'چرا ما؟','items'=>[['title'=>'فایل به‌روز','text'=>'گزینه‌های واقعی بازار'],['title'=>'قیمت کارشناسی','text'=>'برآورد دقیق روز'],['title'=>'همراهی تا سند','text'=>'از بازدید تا قرارداد']]]],
        ['type'=>'testimonials','data'=>['title'=>'نظر مشتریان','items'=>[['name'=>'مشتری نمونه','text'=>'در کمتر از یک ماه خانه‌مان را پیدا کردیم.']]]],
        ['type'=>'map_contact','data'=>['title'=>'دفتر ما']],
    ]],
    'beauty-home'=>['name'=>'صفحه اصلی سالن زیبایی','template'=>'default','is_home'=>true,'industry'=>'beauty','theme'=>'beauty','blocks'=>[
        ['type'=>'hero','data'=>['title'=>'زیبایی شما، تخصص ما','subtitle'=>'خدمات تخصصی مو و پوست','button_text'=>'رزرو نوبت','button_url'=>'/contact']],
        ['type'=>'services','data'=>['title'=>'خدمات','items'=>[['title'=>'رنگ و مش','text'=>'با مواد اورجینال'],['title'=>'پاکسازی پوست','text'=>'فیشیال تخصصی'],['title'=>'میکاپ','text'=>'برای مجالس و عروس']]]],
        ['type'=>'gallery','data'=>['title'=>'نمونه‌کارها','media_ids'=>[]]],
        ['type'=>'contact_form','data'=>['title'=>'رزرو نوبت']],
    ]],
    'agency-landing'=>['name'=>'لندینگ آژانس / کمپین','template'=>'landing','is_home'=>true,'industry'=>'agency','theme'=>'agency','blocks'=>[
        ['type'=>'hero','data'=>['title'=>'برندتان را بزرگ‌تر می‌کنیم','subtitle'=>'استراتژی، کمپین و رشد دیجیتال','button_text'=>'مشاوره رایگان','button_url'=>'/contact']],
        ['type'=>'features','data'=>['title'=>'خدمات','items'=>[['title'=>'برندینگ','text'=>'هویت ماندگار'],['title'=>'تبلیغات','text'=>'کمپین فروش‌ساز'],['title'=>'رشد دیجیتال','text'=>'سئو و محتوا']]]],
        ['type'=>'testimonials','data'=>['title'=>'مشتریان ما','items'=>[['name'=>'برند نمونه','text'=>'فروشمان دو برابر شد.']]]],
        ['type'=>'contact_form','data'=>['title'=>'درخواست مشاوره']],
    ]],
    'portfolio-home'=>['name'=>'صفحه اصلی شخصی / نمونه‌کار','template'=>'default','is_home'=>true,'industry'=>'portfolio','theme'=>'portfolio','blocks'=>[
        ['type'=>'hero','data'=>['title'=>'سلام، من اینجا کارهایم را نشان می‌دهم','subtitle'=>'طراحی و اجرای پروژه‌های واقعی','button_text'=>'شروع همکاری','button_url'=>'/contact']],
        ['type'=>'portfolio','data'=>['title'=>'نمونه‌کارها']],
        ['type'=>'testimonials','data'=>['title'=>'نظر همکاران','items'=>[['name'=>'مشتری نمونه','text'=>'حرفه‌ای و خوش‌قول.']]]],
        ['type'=>'contact_form','data'=>['title'=>'پیام بفرستید']],
    ]],
];
