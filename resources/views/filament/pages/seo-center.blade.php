<x-filament-panels::page>
<style>
.seo-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}
.seo-tabs button{padding:9px 16px;border-radius:999px;border:1px solid rgba(127,127,127,.35);background:transparent;color:inherit;font-weight:800;cursor:pointer;font-family:inherit}
.seo-tabs button.on{background:#ea580c;color:#fff;border-color:#ea580c}
.seo-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px}
.seo-card{border:1px solid rgba(127,127,127,.25);border-radius:18px;padding:18px}
.seo-card b{font-size:30px;display:block}
.seo-table{width:100%;border-collapse:collapse}.seo-table td,.seo-table th{padding:9px;border-bottom:1px solid rgba(127,127,127,.2);text-align:right}
.seo-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;margin:14px 0}
.seo-form input,.seo-form select{padding:10px 12px;border-radius:10px;border:1px solid rgba(127,127,127,.4);background:transparent;color:inherit;font-family:inherit;width:100%}
.seo-btn{background:#ea580c;color:#fff;border:0;padding:11px 18px;border-radius:10px;font-weight:900;cursor:pointer;font-family:inherit}
.seo-err{color:#dc2626;font-weight:800}.seo-warn{color:#d97706;font-weight:800}
</style>
<div class="seo-tabs">
@foreach(['dashboard'=>'داشبورد','keywords'=>'کلمات کلیدی','backlinks'=>'بک‌لینک‌ها','internal'=>'لینک‌سازی داخلی','issues'=>'خطاهای سئو','redirects'=>'ریدایرکت‌ها','checklist'=>'چک‌لیست و اتصال‌ها'] as $key=>$label)
<button type="button" class="{{ $tab===$key?'on':'' }}" wire:click="setTab('{{ $key }}')">{{ $label }}</button>
@endforeach
</div>

@if($tab==='dashboard')
<div class="seo-grid">
<div class="seo-card"><span>امتیاز سئو سایت</span><b>{{ $score['score'] }}٪</b><small>بر اساس متا، خطاها و چک‌لیست</small></div>
<div class="seo-card"><span>محتوای منتشرشده</span><b>{{ $score['content'] }}</b><small>{{ $score['meta_ok'] }} مورد متای کامل</small></div>
<div class="seo-card"><span>خطای سئو</span><b>{{ $score['errors'] }}</b><small>{{ $score['warnings'] }} هشدار</small></div>
<div class="seo-card"><span>چک‌لیست سئو</span><b>{{ $score['checklist']['percent'] }}٪</b><small>{{ $score['checklist']['done'] }} از {{ $score['checklist']['total'] }}</small></div>
<div class="seo-card"><span>کلمات کلیدی</span><b>{{ $keywords->count() }}</b><small>در حال ردیابی</small></div>
<div class="seo-card"><span>بک‌لینک فعال</span><b>{{ $backlinks->where('status','active')->count() }}</b><small>از {{ $backlinks->count() }} بک‌لینک ثبت‌شده</small></div>
</div>
<p style="margin-top:16px">سایت‌مپ: <a href="/sitemap.xml" target="_blank" dir="ltr">/sitemap.xml</a> | robots: <a href="/robots.txt" target="_blank" dir="ltr">/robots.txt</a></p>
@endif

@if($tab==='keywords')
<div class="seo-form">
<input wire:model="kw_keyword" placeholder="کلمه کلیدی هدف">
<input wire:model="kw_target" placeholder="صفحه هدف، مثلاً /products">
<input wire:model="kw_volume" type="number" placeholder="حجم جستجوی ماهانه">
<input wire:model="kw_position" type="number" placeholder="رتبه فعلی گوگل">
<button class="seo-btn" wire:click="addKeyword">ثبت کلمه کلیدی</button>
</div>
<table class="seo-table"><tr><th>کلمه</th><th>صفحه هدف</th><th>حجم جستجو</th><th>رتبه</th><th></th></tr>
@foreach($keywords as $k)<tr><td>{{ $k->keyword }}</td><td dir="ltr">{{ $k->target_url }}</td><td>{{ $k->search_volume }}</td><td>{{ $k->current_position }}</td>
<td><button wire:click="deleteKeyword({{ $k->id }})">حذف</button></td></tr>@endforeach</table>
@endif

@if($tab==='backlinks')
<div class="seo-form">
<input wire:model="bl_source" placeholder="آدرس صفحه‌ای که لینک داده" dir="ltr">
<input wire:model="bl_target" placeholder="صفحه مقصد سایت شما" dir="ltr">
<input wire:model="bl_anchor" placeholder="انکرتکست">
<select wire:model="bl_rel"><option value="dofollow">dofollow</option><option value="nofollow">nofollow</option><option value="sponsored">sponsored</option><option value="ugc">ugc</option></select>
<select wire:model="bl_status"><option value="active">فعال</option><option value="pending">در انتظار</option><option value="lost">از دست رفته</option></select>
<button class="seo-btn" wire:click="addBacklink">ثبت بک‌لینک</button>
</div>
<table class="seo-table"><tr><th>منبع</th><th>مقصد</th><th>انکر</th><th>نوع</th><th>وضعیت</th><th>تاریخ</th><th></th></tr>
@foreach($backlinks as $b)<tr><td dir="ltr">{{ $b->source_url }}</td><td dir="ltr">{{ $b->target_url }}</td><td>{{ $b->anchor_text }}</td><td>{{ $b->rel }}</td><td>{{ $b->status }}</td><td>{{ $b->acquired_at }}</td>
<td><button wire:click="deleteBacklink({{ $b->id }})">حذف</button></td></tr>@endforeach</table>
@endif

@if($tab==='internal')
<p>پیشنهاد لینک داخلی بر اساس اشتراک موضوعی عنوان‌ها:</p>
<table class="seo-table"><tr><th>از صفحه</th><th>به صفحه</th><th>انکر پیشنهادی</th></tr>
@foreach($suggestions as $s)<tr><td>{{ $s['from'] }}</td><td>{{ $s['to'] }} <span dir="ltr">({{ $s['to_url'] }})</span></td><td>{{ $s['anchor'] }}</td></tr>@endforeach</table>
@if(!$suggestions)<p>پیشنهادی نیست؛ عنوان‌ها را موضوعی‌تر کنید یا لینک‌ها کامل‌اند.</p>@endif
@endif

@if($tab==='issues')
<table class="seo-table"><tr><th>سطح</th><th>مشکل</th><th>جزئیات</th></tr>
@foreach($issues as $i)<tr><td class="{{ $i['level']==='error'?'seo-err':'seo-warn' }}">{{ $i['level']==='error'?'خطا':'هشدار' }}</td><td>{{ $i['title'] }}</td><td>{{ $i['detail'] }}</td></tr>@endforeach</table>
@if(!$issues)<p>🎉 خطای سئویی پیدا نشد.</p>@endif
@endif

@if($tab==='redirects')
<div class="seo-form">
<input wire:model="rd_source" placeholder="آدرس قدیمی، مثلاً /old-page" dir="ltr">
<input wire:model="rd_destination" placeholder="آدرس جدید" dir="ltr">
<button class="seo-btn" wire:click="addRedirect">ثبت ریدایرکت ۳۰۱</button>
</div>
<table class="seo-table"><tr><th>از</th><th>به</th><th>کد</th><th>بازدید</th></tr>
@foreach($redirects as $r)<tr><td dir="ltr">{{ $r->source }}</td><td dir="ltr">{{ $r->destination }}</td><td>{{ $r->status_code }}</td><td>{{ $r->hits }}</td></tr>@endforeach</table>
@endif

@if($tab==='checklist')
@foreach($checklist as $key=>$label)
<p><button class="seo-btn" wire:click="toggleChecklist('{{ $key }}')">{{ in_array($key,$checklist_done,true)?'✅':'⬜' }}</button> {{ $label }}</p>
@endforeach
<h3 style="margin-top:20px">اتصال سرچ کنسول و آنالیتیکس</h3>
<div class="seo-form">
<input wire:model="analytics_id" placeholder="شناسه Google Analytics، مثل G-XXXXXXX" dir="ltr">
<input wire:model="search_console_id" placeholder="کد تأیید Search Console" dir="ltr">
<button class="seo-btn" wire:click="saveConnections">ذخیره اتصال‌ها</button>
</div>
<p>سایت‌مپ را در سرچ کنسول ثبت کنید: <span dir="ltr">/sitemap.xml</span></p>
@endif
</x-filament-panels::page>
