@once
<style>
    /* fix56: image width percent is of the PAGE content container
       (100% = full page width, 50% = half). Inline width on the figure;
       aspect 4/3 preserved, max-height only an overflow safeguard. */
    .arman-product-top::after{content:"";display:block;clear:both}
    .arman-product-media{overflow:hidden;border-radius:1.25rem;background:linear-gradient(160deg,#f8fafc,#eef2f7);border:1px solid rgba(15,23,42,.07);box-shadow:0 24px 48px -24px rgba(15,23,42,.28),0 4px 14px -6px rgba(15,23,42,.14);display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem}
    .arman-product-media img{width:100%;height:auto;display:block}
    .arman-product-media[data-product-image-fit="cover"]{aspect-ratio:4/3}
    .arman-product-media[data-product-image-fit="cover"] img{height:100%;object-fit:cover}
    .arman-product-media--top-right{float:right;margin:0 0 1.5rem 2rem}
    .arman-product-media--top-left{float:left;margin:0 2rem 1.5rem 0}
    .arman-product-media--top-center,.arman-product-media--middle,.arman-product-media--bottom{margin-inline:auto}
    .arman-product-media--full-width{width:100%;margin-inline:0}
    /* fix58/59: explicit corners, no auto margins/centering; in contain
       mode the frame takes the image's natural aspect (inline, from media
       dimensions) and the img fills the frame width 100% with height auto
       — no side gaps. Cover mode keeps the 4/3 frame filled edge to edge.
       fix61: the corner hero is FULL-BLEED (rendered outside the centered
       max-w-6xl container, width:100% of the section) and the image is
       absolute right:1rem/left:1rem of that section, width = chosen
       percent OF THE SECTION. No viewport/container-unit math at all:
       fix60's breakout calc broke under the builder design-zoom lock
       (CSS zoom on <html> ~89%), leaving ~180px empty at the page edge.
       Percentages of the section scale with zoom, so the image stays
       1rem from the page edge at any locked percent. */
    .arman-product-top--corner{position:relative;width:100%}
    .arman-product-media.arman-product-media--corner-top-right,.arman-product-media.arman-product-media--corner-top-left,
    .arman-product-media.arman-product-media--corner-bottom-right,.arman-product-media.arman-product-media--corner-bottom-left{position:absolute;margin:0;display:block;z-index:1;width:min(calc(var(--arman-corner-percent,50) * 1%),calc(100% - 2rem))!important}
    .arman-product-media--corner-top-right{top:0;right:1rem}
    .arman-product-media--corner-top-left{top:0;left:1rem}
    .arman-product-media--corner-bottom-right{bottom:0;right:1rem}
    .arman-product-media--corner-bottom-left{bottom:0;left:1rem}
    .arman-product-media--corner-top-right img,.arman-product-media--corner-top-left img,
    .arman-product-media--corner-bottom-right img,.arman-product-media--corner-bottom-left img{width:100%;height:auto;display:block}
    .arman-product-media--corner-top-right[data-product-image-fit="cover"],.arman-product-media--corner-top-left[data-product-image-fit="cover"],
    .arman-product-media--corner-bottom-right[data-product-image-fit="cover"],.arman-product-media--corner-bottom-left[data-product-image-fit="cover"]{aspect-ratio:4/3}
    .arman-product-media--corner-top-right[data-product-image-fit="cover"] img,.arman-product-media--corner-top-left[data-product-image-fit="cover"] img,
    .arman-product-media--corner-bottom-right[data-product-image-fit="cover"] img,.arman-product-media--corner-bottom-left[data-product-image-fit="cover"] img{height:100%;object-fit:cover}
    /* fix61: floated spacer reserves the image height (padding-top % is
       relative to hero width, so percent x natural ratio = image height);
       text column takes the remaining width beside the image with the
       page-edge padding aligned to the centered content container. */
    .arman-product-top--corner::before{content:"";display:block;width:calc(var(--arman-corner-percent,50) * 1% + 1rem);padding-top:calc(var(--arman-corner-percent,50) * var(--arman-corner-ratio,.75) * 1%)}
    .arman-product-top--corner-top-right::before,.arman-product-top--corner-bottom-right::before{float:right}
    .arman-product-top--corner-top-left::before,.arman-product-top--corner-bottom-left::before{float:left}
    .arman-product-top--corner .arman-product-info{box-sizing:border-box;width:max(0px,calc(100% - var(--arman-corner-percent,50) * 1% - 3rem))}
    .arman-product-top--corner-top-right .arman-product-info,.arman-product-top--corner-bottom-right .arman-product-info{float:left;margin:0;padding-left:max(1rem,calc(50% - 36rem))}
    .arman-product-top--corner-top-left .arman-product-info,.arman-product-top--corner-bottom-left .arman-product-info{float:right;margin:0;padding-right:max(1rem,calc(50% - 36rem))}
    /* fix64: exact free placement. Full-page-width grid (ltr so left/
       right mean page left/right; info keeps rtl text), columns set
       inline as X% size% right% — image left edge exactly X% of the
       page, width exactly size%, flush with the edge when X+size=100.
       No padding, no gap, no max-width: nothing shifts the image off
       the page edge. Text in the wider side column, never over it.
       Hero height auto = max(image, text). */
    .arman-product-top--free{display:grid;direction:ltr;align-items:start;gap:0;width:100%;max-width:none;margin:0;padding:0;box-sizing:border-box}
    .arman-product-media.arman-product-media--free{position:static;grid-column:2;grid-row:1;width:100%;max-width:none;margin:0;display:block;box-sizing:border-box}
    .arman-product-media--free img{width:100%;height:auto;display:block}
    .arman-product-media--free[data-product-image-fit="cover"]{aspect-ratio:4/3}
    .arman-product-media--free[data-product-image-fit="cover"] img{height:100%;object-fit:cover}
    .arman-product-top--free .arman-product-info{direction:rtl;text-align:right;box-sizing:border-box;grid-row:1;min-width:0;margin:0;padding:1rem 1.5rem;overflow-wrap:break-word}
    .arman-product-info{padding-top:.35rem}
    .arman-product-meta{margin:0 0 .35rem;font-size:.85rem;color:#64748b}
    .arman-product-meta a{color:var(--primary,#ea580c);font-weight:700;text-decoration:none}
    .arman-product-meta a:hover{text-decoration:underline;text-underline-offset:3px}
    .arman-product-info h1{font-size:clamp(1.75rem,3.2vw,2.5rem);line-height:1.45;font-weight:800;letter-spacing:-.015em;color:#0f172a;margin:0 0 .85rem}
    .arman-product-excerpt{font-size:1.05rem;line-height:2.05;color:#475569;margin:0 0 1.4rem;max-width:38rem}
    .arman-product-cta{display:inline-block;border-radius:.9rem;box-shadow:0 14px 28px -12px rgba(234,88,12,.55);transition:transform .15s ease,box-shadow .15s ease}
    .arman-product-cta:hover{transform:translateY(-2px);box-shadow:0 20px 34px -12px rgba(234,88,12,.6)}
    .arman-product-keys{margin:0 0 1.4rem;border:1px solid rgba(15,23,42,.08);border-radius:1rem;overflow:hidden;background:#fff;box-shadow:0 10px 30px -22px rgba(15,23,42,.35)}
    .arman-product-keys div{display:flex;justify-content:space-between;gap:1rem;padding:.7rem 1.1rem;font-size:.92rem}
    .arman-product-keys div:nth-child(odd){background:#f8fafc}
    .arman-product-keys dt{font-weight:700;color:#334155}
    .arman-product-keys dd{color:#64748b;margin:0}
    @media (max-width:768px){.arman-product-media{float:none;margin-inline:auto}.arman-product-info h1{font-size:1.5rem}
        /* fix58: corners stack normally on mobile. */
        .arman-product-top--corner::before{display:none}
        .arman-product-top--corner .arman-product-info{float:none;width:auto;margin:0;padding-right:1rem;padding-left:1rem}
        .arman-product-media.arman-product-media--corner-top-right,.arman-product-media.arman-product-media--corner-top-left,
        .arman-product-media.arman-product-media--corner-bottom-right,.arman-product-media.arman-product-media--corner-bottom-left{position:static;margin:0 auto 1.5rem;right:auto;left:auto;width:calc(var(--arman-corner-percent,50) * 1%)!important}
        /* fix64: free placement stacks normally on mobile. */
        .arman-product-top--free{grid-template-columns:100%!important;padding-inline:1rem}
        .arman-product-top--free .arman-product-info{grid-column:1!important;grid-row:2;width:auto;margin:0;padding-inline:0}
        .arman-product-media.arman-product-media--free{grid-column:1;grid-row:1;width:100%;max-width:100%;margin:0 auto 1.5rem!important}}
</style>
@endonce
