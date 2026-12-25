{{-- fix73: professional industrial-light breadcrumb — cream pill,
     primary-color home accent, muted links, bold current item,
     fix74: left-pointing inline SVG chevron separator (explicit path,
     no bidi/font influence; never flip text/separator with transforms).
     fix71: Vazirmatn, flush with content edge by default.
     Default sits flush with the content-container edge (RTL start);
     free place X is the RIGHT-edge anchor: X=100 flush with the page
     right edge (product page renders the free strip full-bleed),
     X>=95 snaps to the edge so a drag to the corner truly reaches it.
     Per-page position/font/size customization (fix66-70) unchanged. --}}
@php
    $r = \App\Support\BreadcrumbSettings::resolve($breadcrumbRecord ?? null);
    $slot = $breadcrumbSlot ?? 'top';
    $inSlot = $r['free'] ? $slot === 'top'
        : (($r['position'] === 'under-title') === ($slot === 'under-title'));
    $basePx = ['small' => 13, 'medium' => 14, 'large' => 16][$r['font_size']] ?? 14;
    $fontPx = $r['font_percent'] !== null ? round($basePx * $r['font_percent'] / 100, 1) : $basePx;
    $fontStack = $r['font_family'] ? \App\Support\BreadcrumbSettings::FONT_STACKS[$r['font_family']] : "'Vazirmatn', Tahoma, sans-serif";
    $style = 'font-size:' . $fontPx . 'px;font-family:' . $fontStack;
    $stripPx = max(48, (int) ceil($fontPx * 2.8));
    if ($r['free']) {
        $xPct = $r['x_percent'] ?? 100;
        if ($xPct >= 95) $xPct = 100; // fix71: corner snap — drag to corner = page edge
        $yPct = $r['y_percent'] ?? 0;
        $style .= ';position:absolute;left:' . $xPct . '%;top:calc((100% - 1.9em) * ' . $yPct . ' / 100);transform:translateX(-100%);white-space:nowrap;width:max-content;max-width:' . max(10, $xPct) . '%';
    }
@endphp
@if($r['enabled'] && $inSlot && !empty($crumbs))
@once
<style>
    .arman-breadcrumb{margin:0;padding:.45rem 1.05rem;background:#fff7ed;background:color-mix(in srgb,var(--primary,#ea580c) 7%,#fffaf5);border:1px solid #fed7aa;border-color:color-mix(in srgb,var(--primary,#ea580c) 28%,#fff7ed);border-radius:999px;box-shadow:0 6px 18px rgba(28,25,23,.08);line-height:1.9;font-weight:500;letter-spacing:-.01em;color:#78716c;white-space:nowrap;width:max-content;max-width:100%;overflow:hidden;text-overflow:ellipsis;box-sizing:border-box;text-rendering:optimizeLegibility;-webkit-font-smoothing:antialiased}
    .arman-breadcrumb-wrap{position:relative;margin:0;overflow:hidden}
    .arman-breadcrumb-wrap--preset{display:flex;align-items:center;padding:.35rem 0 .55rem}
    .arman-breadcrumb-wrap--preset .arman-breadcrumb{flex:0 1 auto;min-width:0}
    .arman-breadcrumb--pos-top-left{margin-inline-start:auto}
    .arman-breadcrumb--pos-top-center{margin-inline:auto}
    .arman-breadcrumb ol{display:flex;flex-wrap:nowrap;align-items:center;gap:.35rem .5rem;margin:0;padding:0;list-style:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
    .arman-breadcrumb--pos-top-right ol{justify-content:flex-start}
    .arman-breadcrumb--pos-top-left ol{justify-content:flex-end}
    .arman-breadcrumb--pos-top-center ol{justify-content:center}
    .arman-breadcrumb--pos-under-title{margin:.1rem 0 .9rem}
    .arman-breadcrumb li{display:flex;align-items:center;gap:.5rem;flex:0 0 auto;white-space:nowrap;min-width:0}
    .arman-breadcrumb li:last-child{flex:0 1 auto;overflow:hidden}
    .arman-breadcrumb a,.arman-breadcrumb [aria-current="page"]{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
    .arman-breadcrumb a{color:#78716c;text-decoration:none;transition:color .15s ease;transform:none}
    .arman-breadcrumb a:hover{color:var(--primary,#ea580c)}
    .arman-breadcrumb li:first-child a::before{content:"⌂";color:var(--primary,#ea580c);font-size:1.05em;line-height:1;margin-inline-end:.4rem}
    .arman-breadcrumb-sep{color:var(--primary,#ea580c);opacity:.55;display:inline-flex;align-items:center;user-select:none;flex:0 0 auto;transform:none}
    .arman-breadcrumb-sep svg{display:block;width:.8em;height:.8em}
    .arman-breadcrumb [aria-current="page"]{color:#1c1917;font-weight:800;transform:none}
</style>
@endonce
@php $fontUrl = \App\Support\BreadcrumbSettings::fontUrl($r['font_family']); @endphp
@if($fontUrl)<link rel="stylesheet" href="{{ $fontUrl }}">@endif
@if(!empty($r['custom_code']))
{!! \App\Support\BreadcrumbSettings::renderCustomCode($r['custom_code'], $crumbs) !!}
@else
@if($slot === 'top')<div class="arman-breadcrumb-wrap arman-breadcrumb-wrap--{{ $r['free'] ? 'free' : 'preset' }}"@if($r['free']) style="height:{{ $stripPx }}px;min-height:{{ $stripPx }}px"@endif>@endif
<nav aria-label="{{ $breadcrumbLabel ?? 'مسیر صفحه' }}"
     class="arman-breadcrumb arman-breadcrumb--{{ $r['font_size'] }} arman-breadcrumb--pos-{{ $r['free'] ? 'free' : $r['position'] }}{{ $r['free'] ? ' arman-breadcrumb--free' : '' }}"
     style="{{ $style }}">
    <ol>
        @foreach($crumbs as $crumb)
            <li>
                @if(!$loop->last && !empty($crumb['url']))
                    <a href="{{ $crumb['url'] }}">{{ $crumb['name'] }}</a>
                    {!! \App\Support\BreadcrumbSettings::separatorHtml() !!}
                @else
                    <span aria-current="page">{{ $crumb['name'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
@if($slot === 'top')</div>@endif
@endif
@endif
