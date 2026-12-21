@php
    $blockDepth = $blockDepth ?? 0;
    $heroTag = in_array($heroHeadingLevel ?? 'h2', ['h1', 'h2'], true) ? ($heroHeadingLevel ?? 'h2') : 'h2';
@endphp
@foreach((array) ($blocks ?? []) as $block)
    @php
        $type = $block['type'] ?? ''; $d = $block['data'] ?? [];
        if (!empty($d['_hidden'])) continue; // hidden in panel: keep data, skip render
        // v7 بلوک شرطی: فقط با ماژول فعال / فقط یک زبان / فقط یک دستگاه.
        // کلیدها در data بلوک: _only_module, _only_locale, _hide_locale, _device (mobile|tablet|desktop)
        if (!empty($d['_only_module']) && !\App\Support\Modules::enabled((string) $d['_only_module'])) continue;
        if (!empty($d['_only_locale']) && app()->getLocale() !== $d['_only_locale']) continue;
        if (!empty($d['_hide_locale']) && app()->getLocale() === $d['_hide_locale']) continue;
        $bg = ['none'=>'','surface'=>'bg-surface','soft'=>'bg-gray-50','primary'=>'bg-primary text-white','dark'=>'bg-secondary text-white'][$d['_bg'] ?? 'none'] ?? '';
        if (($d['_bg'] ?? 'none') === 'primary') $bg = 'text-white';
        $pad = ['none'=>'py-0','small'=>'py-8','normal'=>'section-space','large'=>'py-24'][$d['_padding'] ?? 'normal'] ?? 'section-space';
        $align = ['right'=>'text-start','center'=>'text-center','left'=>'text-end'][$d['_align'] ?? 'right'] ?? 'text-start';
        $width = ['normal'=>'','wide'=>'max-w-none','full'=>'max-w-none px-0','narrow'=>'max-w-3xl'][$d['_width'] ?? 'normal'] ?? '';
        $cols = ['2'=>'md:grid-cols-2','3'=>'md:grid-cols-3','4'=>'md:grid-cols-4'][(string) ($d['_columns'] ?? '3')] ?? 'md:grid-cols-3';
        $visibility = trim((!empty($d['_hide_mobile']) ? 'hidden md:block ' : '').(!empty($d['_hide_desktop']) ? 'md:hidden ' : '')
            .(in_array($d['_device'] ?? '', ['mobile','tablet','desktop'], true) ? 'block-device-'.$d['_device'] : ''));
        $card = 'arman-card card-'.($settings['card_style'] ?? 'shadow').' p-6';
    @endphp
    <section class="{{ $pad }} {{ $bg }} {{ $visibility }}" data-block-type="{{ $type }}" @if(!empty($d['title'])) aria-label="{{ $d['title'] }}" @endif @if(($d['_bg'] ?? '') === 'primary') style="background:var(--primary)" @endif>
    <div class="container mx-auto px-4 {{ $width }} {{ $align }}">
    @switch($type)
        @case('hero')
            @php $heroLayout = $settings['hero_layout'] ?? 'centered'; @endphp
            <div class="{{ $heroLayout === 'split' ? 'grid md:grid-cols-2 gap-10 items-center text-start' : 'text-center' }}">
                <div>
                    <{{ $heroTag }} class="text-3xl md:text-5xl font-bold mb-4">{{ $d['title'] ?? '' }}</{{ $heroTag }}>
                    @if(!empty($d['subtitle']))<p class="opacity-80 leading-8 mb-8">{{ $d['subtitle'] }}</p>@endif
                    @if(!empty($d['button_text']) && !empty($d['button_url']))
                        <a href="{{ $d['button_url'] }}" class="btn-primary btn-{{ $settings['button_style'] ?? 'rounded' }} text-white px-6 py-3 inline-block font-bold">{{ $d['button_text'] }}</a>
                    @endif
                </div>
                @if(!empty($d['image_media_id']) && ($img = \App\Models\Media::find($d['image_media_id'])))
                    <img src="{{ $img->url }}" alt="{{ $img->alt ?: ($d['title'] ?? '') }}" class="mx-auto w-full max-h-[32rem] object-cover" style="border-radius:var(--radius)" loading="lazy">
                @endif
            </div>
            @break
        @case('text')
            <div class="max-w-3xl mx-auto">
                @if(!empty($d['title']))<h2 class="text-2xl font-bold mb-4">{{ $d['title'] }}</h2>@endif
                <div class="leading-8 space-y-4">{!! \App\Support\HtmlSanitizer::clean($d['body'] ?? '') !!}</div>
            </div>
            @break
        @case('features')
        @case('services')
            @php
                $items = (array) ($d['items'] ?? []);
                if ($type === 'services' && !empty($d['from_module']) && \App\Support\Modules::enabled('portfolio')) {
                    $items = \App\Models\ShowcaseItem::published()->ofType('service')->take(12)->get()
                        ->map(fn ($i) => ['title'=>$i->title,'text'=>$i->excerpt,'url'=>route('showcase.show', ['services-list',$i->slug])])->all();
                }
            @endphp
            @if(!empty($d['title']))<h2 class="text-2xl font-bold mb-8 text-center">{{ $d['title'] }}</h2>@endif
            <div class="grid gap-6 {{ $cols }}">
                @foreach($items as $item)
                    <div class="{{ $card }}">
                        <h3 class="font-bold text-lg mb-2">{{ $item['title'] ?? '' }}</h3>
                        <p class="opacity-70 leading-7 text-sm">{{ $item['text'] ?? '' }}</p>
                        @if(!empty($item['url']))<a href="{{ $item['url'] }}" class="text-primary text-sm inline-block mt-3">بیشتر بدانید ←</a>@endif
                    </div>
                @endforeach
            </div>
            @break
        @case('portfolio')
        @case('team')
        @case('certificates')
            @php
                $map = ['portfolio'=>['portfolio','portfolio'],'team'=>['team','team'],'certificates'=>['certificate','certificates']];
                [$itemType,$section] = $map[$type];
                $items = \App\Support\Modules::enabled($section === 'certificates' ? 'certificates' : $section)
                    ? \App\Models\ShowcaseItem::published()->ofType($itemType)->with('cover')->take(max(1,min(24,(int)($d['limit'] ?? 6))))->get()
                    : collect();
            @endphp
            @if(!empty($d['title']))<h2 class="text-2xl font-bold mb-8 text-center">{{ $d['title'] }}</h2>@endif
            <div class="grid gap-6 {{ $cols }}">
                @foreach($items as $item)
                    <article class="{{ $card }} overflow-hidden !p-0">
                        @if($item->cover)<img src="{{ $item->cover->url }}" alt="{{ $item->cover->alt ?: $item->title }}" class="w-full h-48 object-cover" loading="lazy">@endif
                        <div class="p-5">
                            <h3 class="font-bold"><a href="{{ route('showcase.show', [$section,$item->slug]) }}" class="hover-primary">{{ $item->title }}</a></h3>
                            @if($item->excerpt)<p class="opacity-70 text-sm mt-2 leading-7">{{ $item->excerpt }}</p>@endif
                        </div>
                    </article>
                @endforeach
            </div>
            @break
        @case('gallery')
        @case('logos')
            @if(!empty($d['title']))<h2 class="text-2xl font-bold mb-8 text-center">{{ $d['title'] }}</h2>@endif
            <div class="grid gap-4 {{ $type === 'logos' ? 'grid-cols-3 md:grid-cols-6 items-center' : 'grid-cols-2 '.$cols }}">
                @foreach(\App\Models\Media::whereIn('id', (array) ($d['media_ids'] ?? []))->get() as $img)
                    <figure>
                        <img src="{{ $img->url }}" alt="{{ $img->alt ?: $img->caption ?: $img->title ?: 'تصویر گالری' }}" title="{{ $img->title ?? '' }}"
                             class="w-full {{ $type === 'logos' ? 'h-16 object-contain' : 'h-48 object-cover' }}" style="border-radius:var(--radius)" loading="lazy">
                        @if($img->caption)<figcaption class="text-xs opacity-80 mt-1 text-center">{{ $img->caption }}</figcaption>@endif
                    </figure>
                @endforeach
            </div>
            @break
        @case('cta')
            <div class="text-center">
                <h2 class="text-2xl font-bold mb-3">{{ $d['title'] ?? '' }}</h2>
                @if(!empty($d['text']))<p class="opacity-90 mb-6">{{ $d['text'] }}</p>@endif
                @if(!empty($d['button_text']) && !empty($d['button_url']))
                    <a href="{{ $d['button_url'] }}" class="btn-primary btn-{{ $settings['button_style'] ?? 'rounded' }} text-white px-6 py-3 inline-block font-bold">{{ $d['button_text'] }}</a>
                @endif
            </div>
            @break
        @case('testimonials')
            @if(!empty($d['title']))<h2 class="text-2xl font-bold mb-8 text-center">{{ $d['title'] }}</h2>@endif
            <div class="grid gap-6 {{ $cols }}">
                @foreach((array) ($d['items'] ?? []) as $item)
                    <blockquote class="{{ $card }}">
                        <p class="leading-8 opacity-80">«{{ $item['text'] ?? '' }}»</p>
                        <footer class="mt-4 font-bold text-sm">{{ $item['name'] ?? '' }}</footer>
                    </blockquote>
                @endforeach
            </div>
            @break
        @case('faq')
            @php
                $items = (array) ($d['items'] ?? []);
                if (!empty($d['from_module']) && \App\Support\Modules::enabled('faq')) {
                    $items = \App\Models\ShowcaseItem::published()->ofType('faq')->take(24)->get()
                        ->map(fn ($i) => ['question'=>$i->title,'answer'=>$i->excerpt ?: strip_tags($i->body ?? '')])->all();
                }
            @endphp
            <div class="max-w-3xl mx-auto">
                @if(!empty($d['title']))<h2 class="text-2xl font-bold mb-8 text-center">{{ $d['title'] }}</h2>@endif
                <div class="space-y-3">
                    @foreach($items as $item)
                        <details class="{{ $card }}">
                            <summary class="font-bold cursor-pointer">{{ $item['question'] ?? '' }}</summary>
                            <p class="opacity-80 leading-8 mt-3">{{ $item['answer'] ?? '' }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
            @break
        @case('pricing')
            @if(!empty($d['title']))<h2 class="text-2xl font-bold mb-8 text-center">{{ $d['title'] }}</h2>@endif
            <div class="grid gap-6 {{ $cols }}">
                @foreach((array) ($d['items'] ?? []) as $item)
                    <div class="{{ $card }} text-center">
                        <h3 class="font-bold text-lg mb-2">{{ $item['title'] ?? '' }}</h3>
                        <p class="text-primary text-xl font-bold mb-4">{{ $item['price'] ?? '' }}</p>
                        <p class="opacity-70 leading-7 text-sm whitespace-pre-line">{{ $item['features'] ?? '' }}</p>
                        @if(!empty($item['button_url']))<a href="{{ $item['button_url'] }}" class="btn-primary text-white px-5 py-2 inline-block mt-5">انتخاب</a>@endif
                    </div>
                @endforeach
            </div>
            @break
        @case('stats')
            <div class="grid gap-6 grid-cols-2 md:grid-cols-4 text-center">
                @foreach((array) ($d['items'] ?? []) as $item)
                    <div><div class="text-3xl font-bold text-primary">{{ $item['value'] ?? '' }}</div>
                    <div class="opacity-80 text-sm mt-1">{{ $item['label'] ?? '' }}</div></div>
                @endforeach
            </div>
            @break
        @case('process')
            @if(!empty($d['title']))<h2 class="text-2xl font-bold mb-8 text-center">{{ $d['title'] }}</h2>@endif
            <ol class="grid gap-6 {{ $cols }}">
                @foreach((array) ($d['items'] ?? []) as $i => $item)
                    <li class="{{ $card }}"><span class="btn-primary text-white rounded-full px-3 py-1 text-sm">{{ \App\Support\Persian::digits($i + 1) }}</span>
                        <h3 class="font-bold mt-3 mb-2">{{ $item['title'] ?? '' }}</h3>
                        <p class="opacity-70 text-sm leading-7">{{ $item['text'] ?? '' }}</p></li>
                @endforeach
            </ol>
            @break
        @case('spec_table')
            <div class="max-w-3xl mx-auto">
                @if(!empty($d['title']))<h2 class="text-2xl font-bold mb-6 text-center">{{ $d['title'] }}</h2>@endif
                <div class="overflow-x-auto">
                <table class="w-full {{ $card }} overflow-hidden">
                    @if(!empty($d['title']))<caption class="sr-only">{{ $d['title'] }}</caption>@endif
                    <tbody>
                    @foreach((array) ($d['items'] ?? []) as $item)
                        <tr class="border-b last:border-0"><th scope="row" class="text-start p-3 bg-gray-50">{{ $item['label'] ?? '' }}</th><td class="p-3">{{ $item['value'] ?? '' }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
            </div>
            @break
        @case('catalog_download')
            <div class="{{ $card }} max-w-2xl mx-auto text-center">
                <h2 class="text-2xl font-bold mb-3">{{ $d['title'] ?? 'دانلود کاتالوگ' }}</h2>
                @if(!empty($d['text']))<p class="opacity-80 mb-5">{{ $d['text'] }}</p>@endif
                @if(!empty($d['media_id']) && ($file = \App\Models\Media::find($d['media_id'])))
                    <a href="{{ $file->url }}" download class="btn-primary text-white px-6 py-3 inline-block font-bold">{{ $d['button_text'] ?? 'دانلود کاتالوگ' }}</a>
                @endif
            </div>
            @break
        @case('map_contact')
            @if(!empty($d['title']))<h2 class="text-2xl font-bold mb-8 text-center">{{ $d['title'] }}</h2>@endif
            <div class="grid md:grid-cols-2 gap-8">
                @if($d['show_contact'] ?? true)
                <div class="space-y-3 text-sm">
                    @if(!empty($settings['phone']))<p>تلفن: {{ \App\Support\Persian::digits($settings['phone']) }}</p>@endif
                    @if(!empty($settings['email']))<p>ایمیل: {{ $settings['email'] }}</p>@endif
                    @if(!empty($settings['address']))<p>آدرس: {{ $settings['address'] }}</p>@endif
                    <a href="{{ route('contact.create') }}" class="inline-block btn-primary text-white px-5 py-2 mt-2">ارسال پیام</a>
                </div>
                @endif
                @if($d['show_map'] ?? true)
                    @php $lat = is_numeric($settings['map_lat'] ?? null) ? (float) $settings['map_lat'] : null; $lng = is_numeric($settings['map_lng'] ?? null) ? (float) $settings['map_lng'] : null; $zoom = is_numeric($settings['map_zoom'] ?? null) ? (int) $settings['map_zoom'] : 15; @endphp
                    @if($lat !== null && $lng !== null)
                        <iframe class="w-full h-80" style="border-radius:var(--radius)" title="نقشه موقعیت" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://maps.google.com/maps?q={{ $lat }},{{ $lng }}&z={{ $zoom }}&output=embed" allowfullscreen></iframe>
                    @endif
                @endif
            </div>
            @break
        @case('countdown')
            <div class="text-center" data-arman-countdown="{{ $d['ends_at'] ?? '' }}">
                <h2 class="text-2xl font-bold mb-4">{{ $d['title'] ?? '' }}</h2>
                <p class="text-3xl font-bold text-primary" data-countdown-output role="timer" aria-label="زمان باقی‌مانده">—</p>
                @if(!empty($d['button_text']) && !empty($d['button_url']))
                    <a href="{{ $d['button_url'] }}" class="btn-primary text-white px-6 py-3 inline-block mt-6 font-bold">{{ $d['button_text'] }}</a>
                @endif
            </div>
            <script>
            (function(){var el=document.currentScript.previousElementSibling;if(!el)return;
            var end=new Date(el.getAttribute('data-arman-countdown')).getTime();var out=el.querySelector('[data-countdown-output]');
            function tick(){var diff=Math.max(0,end-Date.now());var d=Math.floor(diff/86400000),h=Math.floor(diff/3600000)%24,m=Math.floor(diff/60000)%60,s=Math.floor(diff/1000)%60;
            out.textContent=d+' روز و '+h+':'+String(m).padStart(2,'0')+':'+String(s).padStart(2,'0');}
            tick();setInterval(tick,1000);})();
            </script>
            @break
        @case('reusable')
            @if($blockDepth < 3 && !empty($d['reusable_block_id']) && ($reusable = \App\Models\ReusableBlock::where('is_active', true)->find($d['reusable_block_id'])))
                @include('front.partials.blocks', ['blocks'=>$reusable->blocks ?? [], 'blockDepth'=>$blockDepth + 1])
            @endif
            @break
        @case('raw_code')
            {!! $d['code'] ?? '' !!}
            @break
        @case('contact_form')
            <div class="max-w-2xl mx-auto">
                @if(!empty($d['title']))<h2 class="text-2xl font-bold mb-8 text-center">{{ $d['title'] }}</h2>@endif
                @if(!empty($d['form_slug']) && ($customForm = \App\Models\CustomForm::where('slug', $d['form_slug'])->where('is_active', true)->first()))
                    @include('front.partials.custom-form-fields', ['form' => $customForm])
                @else
                    @include('front.partials.contact-form-fields')
                @endif
            </div>
            @break
    @endswitch
    </div>
    </section>
@endforeach
