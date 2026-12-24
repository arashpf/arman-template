{{-- v15 professional customer-panel theme: brand color of the site, Vazirmatn, RTL. --}}
@if(request()->is('customer', 'customer/*'))
@php
    $brand = '#ea580c';
    try {
        foreach (['brand_primary_color', 'primary_color'] as $key) {
            $value = \App\Models\Setting::get($key);
            if (is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', trim($value))) { $brand = trim($value); break; }
        }
    } catch (\Throwable) {}
@endphp
<style>
    :root { --arman-brand: {{ $brand }}; }
    .fi-main { max-width: none !important; width: 100%; }
    .fi-page { max-width: none !important; }
    .fi-body { font-family: 'Vazirmatn', ui-sans-serif, system-ui, sans-serif; }
    /* Sidebar: deep navy, brand accent, clear hierarchy */
    .fi-sidebar { background: linear-gradient(180deg, #0b1220, #111c30 60%, #0f172a) !important; border-inline-end: 1px solid rgba(255,255,255,.08); }
    .fi-sidebar .fi-logo, .fi-sidebar-header { color: #fff !important; font-weight: 900; }
    .fi-sidebar-group-label { color: #93a4bd !important; font-weight: 800; letter-spacing: -.01em; }
    .fi-sidebar-item-button { border-radius: .8rem; color: #dbe4f0 !important; font-weight: 700; transition: all .18s ease; }
    .fi-sidebar-item-button:hover { background: rgba(255,255,255,.08) !important; color: #fff !important; transform: translateX(-2px); }
    .fi-sidebar-item.fi-active .fi-sidebar-item-button { background: linear-gradient(135deg, var(--arman-brand), color-mix(in srgb, var(--arman-brand) 70%, #000)) !important; color: #fff !important; box-shadow: 0 10px 22px color-mix(in srgb, var(--arman-brand) 45%, transparent); }
    .fi-sidebar-item-icon { color: inherit !important; }
    /* Topbar + cards */
    .fi-topbar { backdrop-filter: blur(10px); border-bottom: 1px solid rgba(100,116,139,.18); }
    .fi-section, .fi-ta-ctn, .fi-wi-stats-overview-stat { border-radius: 1.1rem !important; box-shadow: 0 8px 28px rgba(15,23,42,.07); }
    .fi-btn { border-radius: .85rem; font-weight: 800; }
    .fi-btn-color-primary { background: linear-gradient(135deg, var(--arman-brand), color-mix(in srgb, var(--arman-brand) 72%, #000)) !important; box-shadow: 0 10px 22px color-mix(in srgb, var(--arman-brand) 40%, transparent); }
    .fi-input-wrp { border-radius: .85rem; }
    .fi-input-wrp:focus-within { box-shadow: 0 0 0 3px color-mix(in srgb, var(--arman-brand) 28%, transparent); }
    /* Login: branded gradient backdrop + glass card */
    .fi-simple-layout { background: radial-gradient(1000px 520px at 85% -120px, color-mix(in srgb, var(--arman-brand) 55%, transparent), transparent 60%), radial-gradient(800px 460px at 5% 110%, rgba(37,99,235,.35), transparent 55%), linear-gradient(135deg, #020617, #0f172a 55%, #111827) !important; }
    .fi-simple-main { border-radius: 1.6rem !important; box-shadow: 0 30px 70px rgba(2,6,23,.5) !important; border-top: 5px solid var(--arman-brand); padding: 2.2rem !important; }
    .fi-simple-header-heading { font-weight: 900 !important; letter-spacing: -.02em; }
    .fi-simple-header-subheading { color: #64748b !important; }
    /* Dashboard pieces (dashboard/reports/customers blades) */
    .arman-hero { display:flex; align-items:center; justify-content:space-between; gap:1.5rem; flex-wrap:wrap; border-radius: 1.4rem; padding: 1.8rem 2rem; color: #fff; background: radial-gradient(900px 320px at 88% -90px, color-mix(in srgb, var(--arman-brand) 65%, transparent), transparent 60%), linear-gradient(135deg, #020617, #0f172a 58%, #16233c); box-shadow: 0 20px 44px rgba(2,6,23,.28); }
    .arman-hero h2 { margin: 0; font-size: 1.7rem; font-weight: 900; }
    .arman-hero p { margin: .45rem 0 0; color: #a8b3c7; }
    .arman-hero .domain { direction: ltr; unicode-bidi: embed; color: #fdba74; font-weight: 800; }
    .arman-stats { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 16px; margin-top: 18px; }
    .arman-stat { --accent: var(--arman-brand); position:relative; overflow:hidden; border-radius: 1.2rem; padding: 20px; background: #ffffff; color: #0f172a; border: 1px solid rgba(100,116,139,.22); box-shadow: 0 12px 30px rgba(15,23,42,.10); transition: transform .18s ease, box-shadow .18s ease; }
    .arman-stat:before { content:""; position:absolute; inset-inline:0; top:0; height:5px; background: linear-gradient(90deg, var(--accent), color-mix(in srgb, var(--accent) 55%, #fff)); }
    .arman-stat:hover { transform: translateY(-4px); box-shadow: 0 18px 38px rgba(15,23,42,.16); }
    .arman-stat .icon { width:48px; height:48px; display:grid; place-items:center; font-size: 1.45rem; border-radius: 14px; background: color-mix(in srgb, var(--accent) 14%, #fff); border:1px solid color-mix(in srgb, var(--accent) 35%, transparent); }
    .arman-stat .label { color:#475569; font-size: .9rem; font-weight: 800; margin-top: 14px; }
    .arman-stat .value { color:#0f172a; font-size: 2rem; line-height:1.15; font-weight: 900; margin-top: 4px; letter-spacing: -.02em; }
    .arman-stat .hint { color:#94a3b8; font-size:.78rem; font-weight:700; margin-top:6px; }
    .dark .arman-stat { background: linear-gradient(160deg, #16233c, #0f172a); color:#f1f5f9; border-color: rgba(148,163,184,.28); box-shadow: 0 14px 34px rgba(2,6,23,.45); }
    .dark .arman-stat .label { color:#cbd5e1; }
    .dark .arman-stat .value { color:#ffffff; }
    .dark .arman-stat .hint { color:#8fa3bd; }
    .dark .arman-stat .icon { background: color-mix(in srgb, var(--accent) 26%, #0f172a); }
    @media (max-width: 1200px) { .arman-stats { grid-template-columns: repeat(3, minmax(0,1fr)); } }
    @media (max-width: 720px) { .arman-stats { grid-template-columns: repeat(2, minmax(0,1fr)); } .arman-hero { padding:1.2rem; } }
    .arman-actions { display: flex; flex-wrap: wrap; gap: 10px; }
    .arman-action { text-decoration: none; font-weight: 900; padding: 11px 18px; border-radius: .9rem; color: #fff; background: linear-gradient(135deg, var(--arman-brand), color-mix(in srgb, var(--arman-brand) 72%, #000)); box-shadow: 0 10px 22px color-mix(in srgb, var(--arman-brand) 38%, transparent); }
    .arman-action.ghost { background: transparent; color: inherit; border: 1px solid rgba(100,116,139,.4); box-shadow: none; }
    .arman-table { width: 100%; text-align: right; border-collapse: collapse; }
    .arman-table th { font-weight: 900; opacity: .75; padding: 10px 8px; border-bottom: 2px solid color-mix(in srgb, var(--arman-brand) 45%, transparent); }
    .arman-table td { padding: 10px 8px; border-bottom: 1px solid rgba(100,116,139,.16); }
    .arman-table tbody tr:hover { background: color-mix(in srgb, var(--arman-brand) 7%, transparent); }
    @media (max-width: 640px) { .arman-hero { padding: 1.2rem; } .arman-hero h2 { font-size: 1.3rem; } }
</style>
@endif
