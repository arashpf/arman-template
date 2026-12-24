{{-- fix36: reliable copy. navigator.clipboard silently fails on plain
     http / unfocused documents and the old code still showed a success
     message. This helper copies synchronously with execCommand first,
     verifies the result, and only then reports success. On failure it
     shows the text selected in a box so the user can copy manually. --}}
<script>
window.armanCopy = function (text, el) {
    function done(ok) {
        if (el && el.dataset) {
            if (!el.dataset.armanLabel) el.dataset.armanLabel = el.innerHTML;
            el.innerHTML = ok ? '✅ کپی شد' : '⚠️ دستی کپی کنید';
            setTimeout(function () { el.innerHTML = el.dataset.armanLabel; }, 2200);
        }
        var toast = document.createElement('div');
        toast.textContent = ok ? '✅ لینک مستقیم کپی شد' : 'کپی خودکار نشد؛ لینک انتخاب شده، Ctrl+C بزنید';
        toast.style.cssText = 'position:fixed;bottom:24px;inset-inline-start:50%;transform:translateX(50%);z-index:99999;background:' + (ok ? '#059669' : '#d97706') + ';color:#fff;padding:12px 22px;border-radius:14px;font-weight:700;box-shadow:0 12px 32px rgba(0,0,0,.35)';
        document.body.appendChild(toast);
        setTimeout(function () { toast.remove(); }, 2600);
        if (!ok) {
            var box = document.createElement('input');
            box.value = text; box.dir = 'ltr'; box.readOnly = true;
            box.style.cssText = 'position:fixed;bottom:76px;inset-inline-start:50%;transform:translateX(50%);z-index:99999;width:min(560px,90vw);padding:12px;border-radius:12px;border:2px solid #d97706;background:#111827;color:#fff';
            document.body.appendChild(box); box.focus(); box.select();
            box.addEventListener('blur', function () { setTimeout(function () { box.remove(); }, 400); });
        }
        return ok;
    }
    // 1) Synchronous legacy copy — works on http://127.0.0.1 too.
    try {
        var t = document.createElement('textarea');
        t.value = text;
        t.style.cssText = 'position:fixed;top:0;inset-inline-start:0;opacity:0';
        document.body.appendChild(t);
        t.focus(); t.select(); t.setSelectionRange(0, text.length);
        var ok = document.execCommand('copy');
        t.remove();
        if (ok) return done(true);
    } catch (e) { /* fall through */ }
    // 2) Async clipboard API, verified by its promise.
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () { done(true); }, function () { done(false); });
        return false;
    }
    return done(false);
};
</script>
