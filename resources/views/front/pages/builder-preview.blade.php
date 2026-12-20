{{-- Visual page-builder preview (v5). Rendered only for admins with
     ?preview=1 (gate in PageBuilderController). Vanilla HTML5 drag & drop;
     the new order is POSTed as JSON with the CSRF header. --}}
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>پیش‌نمایش صفحه‌ساز — {{ $page->title }}</title>
<style>
 body{font-family:Tahoma,sans-serif;background:#f3f4f6;margin:0;padding:24px;color:#111827}
 .bar{max-width:900px;margin:0 auto 16px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
 .block{max-width:900px;margin:0 auto 12px;background:#fff;border:2px solid #e5e7eb;border-radius:12px;padding:16px;cursor:grab}
 .block.dragging{opacity:.45;border-color:#2563eb}
 .block.hidden-block{opacity:.55;border-style:dashed}
 .head{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
 .type{font-weight:bold;background:#eff6ff;color:#1d4ed8;border-radius:8px;padding:2px 10px}
 button{border:1px solid #d1d5db;background:#fff;border-radius:8px;padding:5px 12px;cursor:pointer;font-family:inherit}
 button:hover{background:#f9fafb}
 .fields{margin-top:12px;display:grid;gap:8px}
 .fields label{font-size:13px;color:#4b5563;display:grid;gap:4px}
 .fields input,.fields textarea{border:1px solid #d1d5db;border-radius:8px;padding:8px;font-family:inherit}
 #status{font-size:14px;color:#047857}
 .device-bar{display:flex;gap:6px;align-items:center}
 .device-bar button[aria-pressed="true"]{background:#2563eb;color:#fff;border-color:#2563eb}
 #blocks{transition:max-width .25s ease;margin:0 auto}
 #blocks.device-mobile{max-width:390px}#blocks.device-tablet{max-width:768px}#blocks.device-desktop{max-width:100%}
 .cond{font-size:12px;background:#fef3c7;color:#92400e;border-radius:8px;padding:2px 8px}
</style>
</head>
<body>
<div class="bar">
    <div><strong>صفحه‌ساز بصری:</strong> {{ $page->title }} <small>(بلوک‌ها را بکشید و رها کنید)</small></div>
    <div class="device-bar" role="group" aria-label="پیش‌نمایش دستگاه">
        <button type="button" data-device="mobile" aria-pressed="false">موبایل</button>
        <button type="button" data-device="tablet" aria-pressed="false">تبلت</button>
        <button type="button" data-device="desktop" aria-pressed="true">دسکتاپ</button>
        <span id="status"></span> <a href="{{ route('pages.show', $page->slug) }}">مشاهده صفحه</a>
    </div>
</div>

<div id="blocks">
@foreach($blocks as $i => $block)
    @php $d = $block['data'] ?? []; $blockStyle = array_intersect_key($d, array_flip(['_bg','_padding','_align','_width','_columns','_device','_only_module','_only_locale','_hide_locale','_hide_mobile','_hide_desktop'])); @endphp
    <section class="block {{ !empty($d['_hidden']) ? 'hidden-block' : '' }}" draggable="true"
             data-index="{{ $i }}" data-fingerprint="{{ $fingerprints[$i] ?? '' }}"
             data-style="{{ json_encode($blockStyle, JSON_UNESCAPED_UNICODE) }}">
        <div class="head">
            <span class="type">{{ $block['type'] }}</span>
            <span>{{ $d['title'] ?? $d['heading'] ?? '' }}
                @if(!empty($d['_only_module']))<span class="cond">فقط ماژول {{ $d['_only_module'] }}</span>@endif
                @if(!empty($d['_only_locale']))<span class="cond">فقط زبان {{ $d['_only_locale'] }}</span>@endif
                @if(!empty($d['_device']))<span class="cond">فقط {{ $d['_device'] }}</span>@endif
            </span>
            <span>
                <button type="button" data-action="duplicate">کپی</button>
                <button type="button" data-action="copy-style">کپی استایل</button>
                <button type="button" data-action="paste-style">چسباندن استایل</button>
                <button type="button" data-action="toggle">{{ !empty($d['_hidden']) ? 'نمایش' : 'مخفی' }}</button>
                <button type="button" data-action="delete">حذف</button>
            </span>
        </div>
        @php $editable = array_intersect_key($d, array_flip(['title','heading','button_text','text'])); @endphp
        @if($editable)
        <div class="fields">
            @foreach($editable as $field => $value)
                <label>{{ $field }}
                    @if($field === 'text')
                        <textarea data-field="{{ $field }}" rows="3">{{ is_scalar($value) ? $value : '' }}</textarea>
                    @else
                        <input type="text" data-field="{{ $field }}" value="{{ is_scalar($value) ? $value : '' }}">
                    @endif
                </label>
            @endforeach
            <div><button type="button" data-action="save-text">ذخیره متن‌ها</button></div>
        </div>
        @endif
    </section>
@endforeach
</div>

<script>
(function () {
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    var status = document.getElementById('status');
    var container = document.getElementById('blocks');
    var base = @json(url('/builder/pages/'.$page->slug));
    var dragged = null;

    function post(path, body) {
        status.textContent = 'در حال ذخیره…';
        return fetch(base + path, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
            body: JSON.stringify(body)
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (data) {
                if (!r.ok) throw new Error((data.errors && Object.values(data.errors)[0][0]) || data.message || 'خطا در ذخیره');
                return data;
            });
        });
    }
    function done() { status.textContent = 'ذخیره شد ✓'; setTimeout(function () { location.reload(); }, 400); }
    function fail(e) { status.textContent = e.message; }

    container.querySelectorAll('.block').forEach(function (el) {
        el.addEventListener('dragstart', function () { dragged = el; el.classList.add('dragging'); });
        el.addEventListener('dragend', function () { el.classList.remove('dragging'); });
        el.addEventListener('dragover', function (e) {
            e.preventDefault();
            if (!dragged || dragged === el) return;
            var rect = el.getBoundingClientRect();
            var after = (e.clientY - rect.top) > rect.height / 2;
            container.insertBefore(dragged, after ? el.nextSibling : el);
        });
        el.addEventListener('drop', function (e) {
            e.preventDefault();
            var items = Array.prototype.slice.call(container.querySelectorAll('.block'));
            post('/reorder', {
                order: items.map(function (b) { return parseInt(b.dataset.index, 10); }),
                fingerprints: items.map(function (b) { return b.dataset.fingerprint; })
            }).then(done).catch(fail);
        });
    });

    document.querySelectorAll('[data-device]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            container.className = 'device-' + btn.dataset.device;
            document.querySelectorAll('[data-device]').forEach(function (b) {
                b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
            });
        });
    });

    container.addEventListener('click', function (e) {
        var btn = e.target.closest('button[data-action]');
        if (!btn) return;
        var block = btn.closest('.block');
        var index = parseInt(block.dataset.index, 10);
        var action = btn.dataset.action;
        if (action === 'delete' && !confirm('این بلوک حذف شود؟')) return;
        if (action === 'copy-style') {
            try { localStorage.setItem('arman_block_style', block.dataset.style || '{}'); } catch (err) {}
            status.textContent = 'استایل بلوک کپی شد؛ روی بلوک مقصد «چسباندن استایل» را بزنید.';
            return;
        }
        if (action === 'paste-style') {
            var style = {};
            try { style = JSON.parse(localStorage.getItem('arman_block_style') || '{}'); } catch (err) {}
            if (!Object.keys(style).length) { status.textContent = 'اول استایل یک بلوک را کپی کنید.'; return; }
            // نیاز بک‌اند: POST /builder/pages/{slug}/update-style {index, style, fingerprint}
            post('/update-style', {index: index, style: style, fingerprint: block.dataset.fingerprint})
                .then(done)
                .catch(function () { status.textContent = 'چسباندن استایل هنوز در سرور فعال نیست (update-style).'; });
            return;
        }
        if (action === 'save-text') {
            var fields = {};
            block.querySelectorAll('[data-field]').forEach(function (input) { fields[input.dataset.field] = input.value; });
            post('/update-text', {index: index, fields: fields}).then(done).catch(fail);
        } else {
            post('/' + (action === 'toggle' ? 'toggle-hidden' : action), {index: index}).then(done).catch(fail);
        }
    });
})();
</script>
</body>
</html>
