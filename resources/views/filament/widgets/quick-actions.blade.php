<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">دستور سریع</x-slot>
        <label class="mb-3 block text-sm">
            <span class="sr-only">جستجوی دستور</span>
            <input type="search" placeholder="جستجو: محصول، قالب، سفارش…" data-arman-quick-search="#arman-quick-actions"
                   class="w-full rounded-lg border px-3 py-2 dark:bg-gray-800" autocomplete="off">
        </label>
        <ul id="arman-quick-actions" class="flex flex-wrap gap-2">
            @foreach($actions as $action)
                <li data-search-text="{{ $action['label'] }} {{ $action['keywords'] }}">
                    <x-filament::button size="sm" color="gray" tag="a" href="{{ $action['url'] }}">{{ $action['label'] }}</x-filament::button>
                </li>
            @endforeach
        </ul>

        <details class="mt-4 text-sm">
            <summary class="cursor-pointer font-semibold">تنظیم نمایش ویجت‌های داشبورد</summary>
            <p class="mt-2 text-xs opacity-60">انتخاب شما در همین مرورگر ذخیره می‌شود و با بارگذاری بعدی داشبورد اعمال می‌شود.</p>
            <div class="mt-3 grid gap-2 sm:grid-cols-2" id="arman-widget-prefs">
                @foreach($widgets as $class => $label)
                    <label class="flex items-center gap-2">
                        <input type="checkbox" value="{{ $class }}" data-widget-pref checked>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            <x-filament::button size="sm" class="mt-3" id="arman-widget-prefs-save">ذخیره و اعمال</x-filament::button>
        </details>
    </x-filament::section>
    <script>
    (function () {
        // فیلتر دستور سریع (مستقل از باندل فرانت، چون پنل آن را لود نمی‌کند)
        var input = document.querySelector('[data-arman-quick-search]');
        var list = document.getElementById('arman-quick-actions');
        if (input && list) input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            list.querySelectorAll('[data-search-text]').forEach(function (item) {
                item.hidden = q !== '' && item.getAttribute('data-search-text').toLowerCase().indexOf(q) === -1;
            });
        });
        // ترجیح ویجت‌ها در کوکی arman_hidden_widgets
        function readHidden() {
            var m = document.cookie.match(/(?:^|;\s*)arman_hidden_widgets=([^;]*)/);
            try { return m ? JSON.parse(decodeURIComponent(m[1])) : []; } catch (e) { return []; }
        }
        var hidden = readHidden();
        document.querySelectorAll('[data-widget-pref]').forEach(function (box) {
            box.checked = hidden.indexOf(box.value) === -1;
        });
        var save = document.getElementById('arman-widget-prefs-save');
        if (save) save.addEventListener('click', function () {
            var next = [];
            document.querySelectorAll('[data-widget-pref]').forEach(function (box) {
                if (!box.checked) next.push(box.value);
            });
            document.cookie = 'arman_hidden_widgets=' + encodeURIComponent(JSON.stringify(next))
                + '; path=/; max-age=' + (60 * 60 * 24 * 365) + '; SameSite=Lax';
            location.reload();
        });
    })();
    </script>
</x-filament-widgets::widget>
