{{-- fix115 WebForge panel graphics: exact v2 preview palette/layout (panel-design-preview-v2.html).
     Appearance only — no functionality. Deep navy #070b16, orange #f97316/#ea580c,
     violet #7c3aed, pink #f43f5e, sky #0ea5e9, glass rgba(13,18,36,.78), Vazirmatn RTL. --}}
<style>
:root{--wf-bg:#070b16;--wf-glass:rgba(13,18,36,.78);--wf-orange:#f97316;--wf-orange2:#ea580c;
--wf-violet:#7c3aed;--wf-pink:#f43f5e;--wf-sky:#0ea5e9;--wf-line:rgba(255,255,255,.1);
--wf-text:#eef2ff;--wf-muted:#94a3c8;--wf-radius:20px}
html{direction:ltr}body{direction:rtl;text-align:right}
.fi-sidebar-nav{direction:ltr}.fi-sidebar-nav>*{direction:rtl}
*{scrollbar-width:thin;scrollbar-color:rgba(249,115,22,.55) transparent}
*::-webkit-scrollbar{width:9px;height:9px}*::-webkit-scrollbar-track{background:transparent}
*::-webkit-scrollbar-thumb{background:linear-gradient(180deg,var(--wf-orange),var(--wf-violet));border-radius:99px;border:2px solid transparent;background-clip:padding-box}

/* v2 body: layered radial glows + grid lines fading from top */
.fi-body{font-family:'Vazirmatn',Tahoma,sans-serif;color:var(--wf-text);
background:
 linear-gradient(rgba(255,255,255,.035) 1px,transparent 1px),
 linear-gradient(90deg,rgba(255,255,255,.035) 1px,transparent 1px),
 radial-gradient(900px 500px at 85% -10%,rgba(234,88,12,.28),transparent 60%),
 radial-gradient(800px 600px at 0% 20%,rgba(124,58,237,.25),transparent 60%),
 radial-gradient(700px 500px at 50% 110%,rgba(14,165,233,.18),transparent 60%),
 linear-gradient(180deg,#0a0f1f,#070b16) !important;
background-size:44px 44px,44px 44px,auto,auto,auto,auto;background-attachment:fixed}
.fi-main{padding-block:1.7rem 2.8rem}
.fi-header-heading{font-weight:900;letter-spacing:-.02em;font-size:1.7rem;
background:linear-gradient(90deg,#fff,#fdba74);-webkit-background-clip:text;background-clip:text;color:transparent}
.fi-header-subheading{color:var(--wf-muted);font-weight:600}
.fi-breadcrumbs-item-label{font-weight:700;color:var(--wf-muted)}

/* v2 topbar: glass bar, blur, deep shadow */
.fi-topbar{background:rgba(13,18,36,.72) !important;backdrop-filter:blur(18px);
border-bottom:1px solid var(--wf-line);box-shadow:0 24px 60px rgba(0,0,0,.45)}
.fi-global-search-field .fi-input-wrp{border-radius:14px;background:rgba(255,255,255,.05);
border:1px solid rgba(255,255,255,.1)}
.fi-topbar .fi-icon-btn{border-radius:14px}.fi-topbar .fi-icon-btn:hover{background:rgba(255,255,255,.07)}
.fi-user-avatar,.fi-avatar{box-shadow:0 10px 24px rgba(124,58,237,.4)}

/* v2 sidebar: glass panel, grouped nav, solid orange active pill */
.fi-sidebar{background:var(--wf-glass) !important;backdrop-filter:blur(18px);
border-inline-end:1px solid var(--wf-line);box-shadow:0 30px 70px rgba(0,0,0,.45)}
.fi-sidebar-header{border-bottom:1px solid var(--wf-line);padding-block:1rem}
.fi-sidebar-group{margin-top:.4rem}
.fi-sidebar-group-label{color:#64748f !important;font-weight:800;font-size:.72rem;letter-spacing:.04em}
.fi-sidebar-group-collapse-btn{color:#64748f !important}
.fi-sidebar-item-button{border-radius:14px;color:#c3cdea !important;font-weight:600;font-size:.92rem;
padding-block:.62rem;border:1px solid transparent;transition:all .2s ease}
.fi-sidebar-item-button:hover{background:rgba(255,255,255,.06) !important;color:#fff !important}
.fi-sidebar-item.fi-active .fi-sidebar-item-button{
background:linear-gradient(90deg,rgba(249,115,22,.95),rgba(234,88,12,.75)) !important;
border-color:rgba(253,186,116,.45);color:#fff !important;font-weight:800;
box-shadow:0 14px 30px rgba(234,88,12,.4)}
.fi-sidebar-item-icon{color:inherit !important;opacity:.95}
.fi-sidebar-item-badge-ctn .fi-badge{border-radius:999px;font-weight:800;
background:rgba(244,63,94,.9);color:#fff;padding:2px 9px}
.fi-sidebar-footer{border-top:1px solid var(--wf-line);color:#c3cdea}

/* fix115: user WF logo (transparent PNG) lockup — sidebar + login */
.wf-brand-lockup{display:inline-flex;align-items:center;gap:.7rem;font-weight:900;font-size:1.3rem;
letter-spacing:-.5px;color:#fff;line-height:1.15}
.wf-brand-lockup img{height:2.9rem;width:auto;max-width:7.5rem;object-fit:contain;
filter:drop-shadow(0 10px 22px rgba(124,58,237,.55))}
.wf-brand-lockup small{display:block;color:var(--wf-muted);font-size:.68rem;font-weight:500;letter-spacing:0}
.fi-simple-layout .wf-brand-lockup{font-size:1.8rem;flex-direction:column;gap:.5rem;text-align:center}
.fi-simple-layout .wf-brand-lockup img{height:6.5rem;max-width:14rem}
.fi-simple-layout .wf-brand-lockup small{font-size:.8rem}

/* v2 panels/cards: glass, radius 28 sections, deep shadow */
.fi-section,.fi-ta-ctn{background:var(--wf-glass) !important;backdrop-filter:blur(14px);
border:1px solid var(--wf-line) !important;border-radius:28px !important;
box-shadow:0 30px 70px rgba(0,0,0,.45) !important;color:var(--wf-text)}
.fi-section-header-heading{font-weight:900;letter-spacing:-.01em;font-size:1.15rem}
.fi-section-header-description{color:var(--wf-muted);font-weight:600}

/* v2 KPI cards: exact k1..k4 gradients */
.fi-wi-stats-overview-stat{position:relative;overflow:hidden;border:1px solid var(--wf-line) !important;
border-radius:22px !important;color:#fff;transition:transform .2s,box-shadow .2s}
.fi-wi-stats-overview-stat:after{content:"";position:absolute;inset:auto -30px -50px auto;width:120px;height:120px;
border-radius:50%;background:rgba(255,255,255,.14);filter:blur(6px)}
.fi-wi-stats-overview-stat:nth-child(4n+1){background:linear-gradient(135deg,#ea580c,#f43f5e) !important;box-shadow:0 20px 44px rgba(234,88,12,.35) !important}
.fi-wi-stats-overview-stat:nth-child(4n+2){background:linear-gradient(135deg,#7c3aed,#4f46e5) !important;box-shadow:0 20px 44px rgba(124,58,237,.35) !important}
.fi-wi-stats-overview-stat:nth-child(4n+3){background:linear-gradient(135deg,#059669,#0d9488) !important;box-shadow:0 20px 44px rgba(5,150,105,.32) !important}
.fi-wi-stats-overview-stat:nth-child(4n+4){background:linear-gradient(135deg,#0284c7,#2563eb) !important;box-shadow:0 20px 44px rgba(2,132,199,.32) !important}
.fi-wi-stats-overview-stat:hover{transform:translateY(-4px)}
.fi-wi-stats-overview-stat-value{font-weight:900;letter-spacing:-.02em;color:#fff !important}
.fi-wi-stats-overview-stat-label,.fi-wi-stats-overview-stat-description{color:rgba(255,255,255,.88) !important;font-weight:700}

/* v2 table: muted header, orange row hover, pill badges */
.fi-ta-header{background:rgba(255,255,255,.03)}
.fi-ta-header-cell{font-weight:800;color:var(--wf-muted);font-size:.8rem;
border-bottom:1px solid var(--wf-line)}
.fi-ta-row{transition:background .2s}.fi-ta-row:hover{background:rgba(249,115,22,.06)}
.fi-ta-cell{font-weight:600}
.fi-badge{border-radius:999px;font-weight:800;padding:3px 12px}
.fi-pagination-item-btn{border-radius:12px;font-weight:800}

/* v2 buttons: orange gradient, radius 16, lift on hover */
.fi-btn{border-radius:16px;font-weight:800;transition:all .25s ease}
.fi-btn:hover{transform:translateY(-2px)}
.fi-btn-color-primary{background:linear-gradient(135deg,#f97316,#ea580c) !important;border:none;color:#fff !important;
box-shadow:0 18px 40px rgba(234,88,12,.45),inset 0 1px 0 rgba(255,255,255,.45)}
.fi-btn-color-primary:hover{box-shadow:0 26px 50px rgba(234,88,12,.55)}
.fi-btn-color-danger{box-shadow:0 14px 32px rgba(244,63,94,.35)}

/* forms */
.fi-input-wrp{border-radius:14px;background:rgba(255,255,255,.05);
border:1px solid rgba(255,255,255,.1);transition:box-shadow .18s,border-color .18s}
.fi-input-wrp:focus-within{border-color:rgba(249,115,22,.65) !important;
box-shadow:0 0 0 3px rgba(249,115,22,.22)}
.fi-fo-field-label,.fi-fo-field-wrp-label{font-weight:800}
.fi-tabs-item{border-radius:14px;font-weight:800}
.fi-tabs-item.fi-active{background:linear-gradient(90deg,rgba(249,115,22,.9),rgba(234,88,12,.65));color:#fff;
box-shadow:0 14px 30px rgba(234,88,12,.4)}
.fi-modal-window{border-radius:28px !important;background:rgba(13,18,36,.94) !important;
border:1px solid var(--wf-line);box-shadow:0 40px 90px rgba(0,0,0,.6);backdrop-filter:blur(18px)}
.fi-no-notification{border-radius:var(--wf-radius) !important;box-shadow:0 24px 60px rgba(0,0,0,.5)}
.fi-dropdown-panel{border-radius:18px !important;background:rgba(13,18,36,.96) !important;
border:1px solid var(--wf-line);backdrop-filter:blur(18px)}

/* v2 login */
.fi-simple-layout{background:
 radial-gradient(900px 500px at 85% -10%,rgba(234,88,12,.3),transparent 60%),
 radial-gradient(800px 600px at 0% 20%,rgba(124,58,237,.28),transparent 60%),
 radial-gradient(700px 500px at 50% 110%,rgba(14,165,233,.2),transparent 60%),
 linear-gradient(180deg,#0a0f1f,#070b16) !important}
.fi-simple-main{border-radius:32px !important;border:1px solid var(--wf-line);
background:rgba(13,18,36,.82) !important;backdrop-filter:blur(18px);
box-shadow:0 40px 90px rgba(0,0,0,.55) !important;padding:2.4rem !important}
.fi-simple-header-heading{font-weight:900 !important;letter-spacing:-.02em}
.fi-simple-header-subheading{color:var(--wf-muted)}
@media (prefers-reduced-motion:reduce){.fi-sidebar-item-button,.fi-btn,.fi-wi-stats-overview-stat{transition:none}
.fi-btn:hover,.fi-wi-stats-overview-stat:hover{transform:none}}
</style>
