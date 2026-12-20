{{--
    Accessibility head partial (v5). Include inside <head> of the front
    layout, AFTER the main stylesheet so focus styles win:

        @include('front.partials.a11y-head')

    Provides: visible focus ring, skip-link styling, screen-reader-only
    utility, reduced-motion respect, submenu open state used by
    a11y-scripts, and forced-colors (Windows High Contrast) support.
    No external assets; colours inherit the theme CSS variables.
--}}
<style>
    /* Visible keyboard focus everywhere (WCAG 2.4.7). */
    :focus-visible{outline:3px solid var(--primary,#b45309);outline-offset:2px;border-radius:2px}
    /* Skip link: hidden until focused, then pinned to the top corner. */
    .skip-link{position:absolute;inset-inline-start:-9999px;top:auto;width:1px;height:1px;overflow:hidden;white-space:nowrap}
    .skip-link:focus{inset-inline-start:1rem;top:1rem;width:auto;height:auto;padding:.6rem 1.1rem;
        background:var(--surface,#fff);color:var(--text,#111);z-index:200;border-radius:var(--radius,.5rem);
        box-shadow:0 10px 30px rgb(0 0 0/.25);font-weight:700}
    /* Screen-reader-only text (labels, live-region announcements). */
    .sr-only{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;
        clip:rect(0,0,0,0);white-space:nowrap;border:0}
    /* Submenu opened by keyboard (a11y-scripts toggles .a11y-open). */
    [data-a11y-submenu].a11y-open{display:flex!important;flex-direction:column}
    /* Dialog/modal backdrop + panel helpers for the cart modal. */
    [data-a11y-dialog][hidden]{display:none!important}
    /* Respect users who prefer reduced motion. */
    @media (prefers-reduced-motion:reduce){
        *,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;
            transition-duration:.01ms!important;scroll-behavior:auto!important}
    }
    /* Windows High Contrast / forced colours: keep focus + borders visible. */
    @media (forced-colors:active){
        :focus-visible{outline:3px solid Highlight}
        .skip-link:focus{border:2px solid ButtonText}
        [data-a11y-submenu]{border:1px solid CanvasText}
    }
    /* Minimum touch target for nav/menu interactive elements. */
    nav a,nav button{min-height:2.25rem}
</style>
