{{-- v17 professional builder panel: clean navy/indigo theme, Vazirmatn,
     RTL layout with the scrollbar on the right (normal side). --}}
<style>
    :root {
        --arman-indigo: #6366f1;
        --arman-indigo-dark: #4338ca;
        --arman-navy: #0b1220;
        --arman-radius: 1rem;
    }

    /* ---- Scrollbar side fix (v17) ----
       In a fully RTL document Chrome puts the page scrollbar on the left.
       Keep the root scroller LTR so the scrollbar sits on the right like
       normal sites, while the whole UI inside stays RTL. Same trick for
       the sidebar and main column scroll areas. */
    html { direction: ltr; }
    body { direction: rtl; text-align: right; }
    /* Only the inner nav scroller flips; flipping .fi-sidebar itself would
       move it to the left (inset-inline-start), which we must not do. */
    .fi-sidebar-nav { direction: ltr; }
    .fi-sidebar-nav > * { direction: rtl; }

    /* Thin, branded scrollbars */
    * { scrollbar-width: thin; scrollbar-color: rgba(99, 102, 241, .45) transparent; }
    *::-webkit-scrollbar { width: 9px; height: 9px; }
    *::-webkit-scrollbar-track { background: transparent; }
    *::-webkit-scrollbar-thumb {
        background: linear-gradient(180deg, rgba(99, 102, 241, .65), rgba(67, 56, 202, .65));
        border-radius: 99px; border: 2px solid transparent; background-clip: padding-box;
    }
    *::-webkit-scrollbar-thumb:hover { background: var(--arman-indigo); background-clip: padding-box; }

    /* ---- Base ---- */
    .fi-body { font-family: 'Vazirmatn', ui-sans-serif, system-ui, sans-serif; }
    .fi-main { padding-block: 1.6rem 2.6rem; }
    .fi-header-heading { font-weight: 900; letter-spacing: -.02em; }
    .fi-header-subheading { opacity: .72; font-weight: 600; }

    /* ---- Sidebar: deep navy, clear hierarchy ---- */
    .fi-sidebar {
        background: linear-gradient(180deg, #0b1220 0%, #111c30 55%, #0f172a 100%) !important;
        border-inline-end: 1px solid rgba(255, 255, 255, .08);
        box-shadow: -18px 0 44px rgba(2, 6, 23, .28);
    }
    .fi-sidebar-header { border-bottom: 1px solid rgba(255, 255, 255, .08); }
    .fi-sidebar .fi-logo { color: #fff !important; font-weight: 900; letter-spacing: -.01em; }
    .fi-sidebar-group { margin-top: .35rem; }
    .fi-sidebar-group-label {
        color: #8fa3bd !important; font-weight: 800; font-size: .78rem;
        letter-spacing: .02em; text-transform: none;
    }
    .fi-sidebar-group-collapse-btn { color: #8fa3bd !important; }
    .fi-sidebar-item-button {
        border-radius: .8rem; color: #dbe4f0 !important; font-weight: 700;
        padding-block: .55rem; transition: all .18s ease;
    }
    .fi-sidebar-item-button:hover {
        background: rgba(255, 255, 255, .08) !important; color: #fff !important;
        transform: translateX(-3px);
    }
    .fi-sidebar-item.fi-active .fi-sidebar-item-button {
        background: linear-gradient(135deg, var(--arman-indigo), var(--arman-indigo-dark)) !important;
        color: #fff !important;
        box-shadow: 0 10px 24px rgba(99, 102, 241, .45);
    }
    .fi-sidebar-item-icon { color: inherit !important; opacity: .9; }
    .fi-sidebar-item-badge-ctn .fi-badge { border-radius: 99px; font-weight: 800; }
    .fi-sidebar-footer { border-top: 1px solid rgba(255, 255, 255, .08); color: #cbd5e1; }

    /* ---- Topbar ---- */
    .fi-topbar {
        backdrop-filter: blur(12px);
        border-bottom: 1px solid rgba(100, 116, 139, .18);
        box-shadow: 0 6px 24px rgba(15, 23, 42, .05);
    }
    .fi-global-search-field .fi-input-wrp { border-radius: 99px; }

    /* ---- Cards, sections, tables ---- */
    .fi-section, .fi-ta-ctn, .fi-wi-stats-overview-stat, .fi-fo-component-ctn .fi-section {
        border-radius: var(--arman-radius) !important;
        border: 1px solid rgba(100, 116, 139, .16);
        box-shadow: 0 10px 30px rgba(15, 23, 42, .07);
    }
    .dark .fi-section, .dark .fi-ta-ctn, .dark .fi-wi-stats-overview-stat {
        border-color: rgba(148, 163, 184, .16);
        box-shadow: 0 14px 36px rgba(2, 6, 23, .42);
    }
    .fi-section-header-heading { font-weight: 900; letter-spacing: -.01em; }
    .fi-section-header-description { opacity: .72; font-weight: 600; }
    .fi-wi-stats-overview-stat { position: relative; overflow: hidden; transition: transform .18s ease, box-shadow .18s ease; }
    .fi-wi-stats-overview-stat:before {
        content: ""; position: absolute; inset-inline: 0; top: 0; height: 4px;
        background: linear-gradient(90deg, var(--arman-indigo), #a5b4fc);
    }
    .fi-wi-stats-overview-stat:hover { transform: translateY(-3px); box-shadow: 0 18px 40px rgba(15, 23, 42, .14); }
    .fi-wi-stats-overview-stat-value { font-weight: 900; letter-spacing: -.02em; }
    .fi-ta-header-cell { font-weight: 900; }
    .fi-ta-row { transition: background .15s ease; }
    .fi-ta-row:hover { background: rgba(99, 102, 241, .055); }
    .dark .fi-ta-row:hover { background: rgba(99, 102, 241, .12); }
    .fi-badge { border-radius: 99px; font-weight: 800; }

    /* ---- Buttons & forms ---- */
    .fi-btn { border-radius: .85rem; font-weight: 800; transition: all .18s ease; }
    .fi-btn:hover { transform: translateY(-1px); }
    .fi-btn-color-primary {
        background: linear-gradient(135deg, var(--arman-indigo), var(--arman-indigo-dark)) !important;
        box-shadow: 0 10px 24px rgba(99, 102, 241, .38);
        border: none;
    }
    .fi-btn-color-primary:hover { box-shadow: 0 14px 30px rgba(99, 102, 241, .48); }
    .fi-input-wrp { border-radius: .85rem; transition: box-shadow .18s ease, border-color .18s ease; }
    .fi-input-wrp:focus-within {
        border-color: var(--arman-indigo) !important;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, .25);
    }
    .fi-fo-field-label, .fi-fo-field-wrp-label { font-weight: 800; }
    .fi-tabs-item { border-radius: .8rem; font-weight: 800; }
    .fi-modal-window { border-radius: 1.25rem !important; box-shadow: 0 30px 70px rgba(2, 6, 23, .4); }
    .fi-no-notification { border-radius: var(--arman-radius) !important; box-shadow: 0 18px 44px rgba(2, 6, 23, .28); }

    /* ---- Login / simple layout ---- */
    .fi-simple-layout {
        background:
            radial-gradient(1000px 520px at 85% -120px, rgba(99, 102, 241, .5), transparent 60%),
            radial-gradient(800px 460px at 5% 110%, rgba(14, 165, 233, .3), transparent 55%),
            linear-gradient(135deg, #020617, #0f172a 55%, #111827) !important;
    }
    .fi-simple-main {
        border-radius: 1.6rem !important; border-top: 5px solid var(--arman-indigo);
        box-shadow: 0 30px 70px rgba(2, 6, 23, .5) !important; padding: 2.2rem !important;
    }
    .fi-simple-header-heading { font-weight: 900 !important; letter-spacing: -.02em; }

    .arman-home article { will-change: transform; }

    @media (prefers-reduced-motion: reduce) {
        .fi-sidebar-item-button, .fi-btn, .fi-wi-stats-overview-stat { transition: none; }
        .fi-sidebar-item-button:hover, .fi-btn:hover, .fi-wi-stats-overview-stat:hover { transform: none; }
    }
</style>
