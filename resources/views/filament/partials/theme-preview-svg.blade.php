{{-- Inline SVG theme preview (v8): no external image, colours come from
     config/themes.php and are validated as hex before use. --}}
@php
    $primary = preg_match('/^#[0-9a-fA-F]{6}$/', $theme['primary'] ?? '') ? $theme['primary'] : '#2563eb';
    $secondary = preg_match('/^#[0-9a-fA-F]{6}$/', $theme['secondary'] ?? '') ? $theme['secondary'] : '#0f172a';
    $key = $themeKey ?? 'corporate';
    $darkHeader = in_array($key, ['industrial', 'shop', 'modern-shop'], true);
@endphp
<svg viewBox="0 0 320 180" class="h-auto w-full rounded-lg border" role="img"
     aria-label="پیش‌نمایش قالب {{ $theme['name'] ?? $key }}">
    <rect width="320" height="180" fill="#f8fafc"/>
    {{-- browser chrome --}}
    <rect width="320" height="18" fill="#e5e7eb"/>
    <circle cx="14" cy="9" r="4" fill="#f87171"/><circle cx="28" cy="9" r="4" fill="#fbbf24"/><circle cx="42" cy="9" r="4" fill="#34d399"/>
    <rect x="60" y="4" width="200" height="10" rx="5" fill="#ffffff"/>
    {{-- header --}}
    <rect y="18" width="320" height="30" fill="{{ $darkHeader ? $secondary : '#ffffff' }}"/>
    <circle cx="292" cy="33" r="8" fill="{{ $primary }}"/>
    <rect x="238" y="28" width="42" height="9" rx="4" fill="{{ $darkHeader ? '#ffffff' : $secondary }}" opacity=".85"/>
    <rect x="150" y="29" width="26" height="7" rx="3" fill="{{ $darkHeader ? '#ffffff' : '#9ca3af' }}" opacity=".7"/>
    <rect x="112" y="29" width="26" height="7" rx="3" fill="{{ $darkHeader ? '#ffffff' : '#9ca3af' }}" opacity=".7"/>
    <rect x="74" y="29" width="26" height="7" rx="3" fill="{{ $darkHeader ? '#ffffff' : '#9ca3af' }}" opacity=".7"/>
    <rect x="14" y="25" width="46" height="16" rx="8" fill="{{ $primary }}"/>
    @switch($key)
        @case('minimal')
            <rect x="110" y="70" width="100" height="12" rx="6" fill="{{ $secondary }}"/>
            <rect x="85" y="92" width="150" height="7" rx="3" fill="#9ca3af"/>
            <rect x="100" y="106" width="120" height="7" rx="3" fill="#d1d5db"/>
            <rect x="135" y="126" width="50" height="16" rx="2" fill="{{ $primary }}"/>
            @break
        @case('shop')
        @case('modern-shop')
            <rect x="14" y="58" width="292" height="34" rx="8" fill="{{ $primary }}"/>
            <rect x="110" y="70" width="100" height="10" rx="5" fill="#ffffff"/>
            @foreach([14, 112, 210] as $x)
                <rect x="{{ $x }}" y="102" width="96" height="62" rx="8" fill="#ffffff" stroke="#e5e7eb"/>
                <rect x="{{ $x + 8 }}" y="110" width="80" height="30" rx="6" fill="{{ $primary }}" opacity=".25"/>
                <rect x="{{ $x + 8 }}" y="146" width="56" height="7" rx="3" fill="#9ca3af"/>
                <rect x="{{ $x + 8 }}" y="156" width="34" height="7" rx="3" fill="{{ $primary }}"/>
            @endforeach
            @break
        @case('medical')
            <rect x="170" y="60" width="136" height="16" rx="8" fill="{{ $secondary }}"/>
            <rect x="190" y="84" width="116" height="7" rx="3" fill="#9ca3af"/>
            <rect x="205" y="97" width="101" height="7" rx="3" fill="#d1d5db"/>
            <rect x="236" y="114" width="70" height="20" rx="10" fill="{{ $primary }}"/>
            @foreach([60, 96, 132] as $y)
                <rect x="14" y="{{ $y }}" width="140" height="30" rx="10" fill="#ffffff" stroke="#e5e7eb"/>
                <circle cx="136" cy="{{ $y + 15 }}" r="8" fill="{{ $primary }}" opacity=".35"/>
                <rect x="26" y="{{ $y + 8 }}" width="72" height="7" rx="3" fill="#6b7280"/>
                <rect x="26" y="{{ $y + 18 }}" width="52" height="6" rx="3" fill="#d1d5db"/>
            @endforeach
            @break
        @case('industrial')
            <rect y="48" width="320" height="62" fill="{{ $secondary }}"/>
            <rect x="176" y="62" width="130" height="13" rx="6" fill="#ffffff"/>
            <rect x="206" y="82" width="100" height="7" rx="3" fill="#ffffff" opacity=".65"/>
            <rect x="242" y="94" width="64" height="14" rx="2" fill="{{ $primary }}"/>
            @foreach([14, 66] as $x)
                @foreach([58, 86] as $y)
                    <rect x="{{ $x }}" y="{{ $y }}" width="46" height="22" fill="#ffffff" opacity=".14"/>
                @endforeach
            @endforeach
            @foreach([14, 90, 166, 242] as $x)
                <rect x="{{ $x }}" y="122" width="64" height="42" fill="#ffffff" stroke="#e5e7eb"/>
                <rect x="{{ $x }}" y="122" width="64" height="4" fill="{{ $primary }}"/>
                <rect x="{{ $x + 8 }}" y="134" width="40" height="7" rx="3" fill="#6b7280"/>
                <rect x="{{ $x + 8 }}" y="146" width="48" height="6" rx="3" fill="#d1d5db"/>
            @endforeach
            @break
        @default {{-- corporate --}}
            <rect x="170" y="62" width="136" height="16" rx="8" fill="{{ $secondary }}"/>
            <rect x="190" y="86" width="116" height="7" rx="3" fill="#9ca3af"/>
            <rect x="205" y="99" width="101" height="7" rx="3" fill="#d1d5db"/>
            <rect x="242" y="116" width="64" height="18" rx="8" fill="{{ $primary }}"/>
            <rect x="14" y="58" width="140" height="76" rx="10" fill="{{ $primary }}" opacity=".22"/>
            <circle cx="84" cy="96" r="22" fill="{{ $primary }}" opacity=".55"/>
            @foreach([14, 112, 210] as $x)
                <rect x="{{ $x }}" y="146" width="96" height="24" rx="8" fill="#ffffff" stroke="#e5e7eb"/>
                <rect x="{{ $x + 10 }}" y="154" width="52" height="7" rx="3" fill="#9ca3af"/>
            @endforeach
    @endswitch
</svg>
