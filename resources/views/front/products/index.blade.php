@extends(\App\Support\Theme::layout())
@section('title', \App\Support\Commerce::productsLabel().($activeCategory ? ' | '.$activeCategory->name : '').' | '.($settings['site_name'] ?? ''))
@section('meta_description', 'فهرست محصولات با فیلتر دسته، قیمت و مشخصات فنی.')
@section('canonical', route('products.index'))
@section('content')
<section class="py-16"><div class="container mx-auto px-4">
    <h1 class="text-3xl font-bold mb-2">{{ \App\Support\Commerce::productsLabel() }}{{ $activeCategory ? ' — '.$activeCategory->name : '' }}</h1>
    @if(method_exists($products, 'total') && $products->total())
        <p class="opacity-70 text-sm mb-6">{{ \App\Support\Persian::digits($products->total()) }} مورد</p>
    @endif
    @include('front.partials.category-filter', ['routeName' => 'products.index'])
    <form method="get" action="{{ route('products.index') }}" class="arman-card p-4 mb-8 grid md:grid-cols-4 gap-3 text-sm" data-product-filters>
        <label>جستجو
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" list="search-suggestions" autocomplete="off" data-suggest class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
            <datalist id="search-suggestions"></datalist>
        </label>
        <label>دسته‌بندی
            <select name="category" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                <option value="">همه دسته‌ها</option>
                @foreach(($facets['categories'] ?? $categories) as $cat)
                    <option value="{{ $cat->slug }}" @selected(($filters['category'] ?? '') === $cat->slug)>{{ $cat->name }}@isset($cat->products_count) ({{ $cat->products_count }})@endisset</option>
                @endforeach
            </select>
        </label>
        <label>حداقل قیمت (تومان)
            <input type="number" name="min_price" min="0" value="{{ $filters['min_price'] ?? '' }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
        </label>
        <label>حداکثر قیمت (تومان)
            <input type="number" name="max_price" min="0" value="{{ $filters['max_price'] ?? '' }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
        </label>
        @if(!empty($facets['specs']))
            <label>مشخصه فنی
                <select name="spec_label" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                    <option value="">—</option>
                    @foreach(array_keys($facets['specs']) as $label)
                        <option value="{{ $label }}" @selected(($filters['spec_label'] ?? '') === $label)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>مقدار مشخصه
                <input type="text" name="spec_value" value="{{ $filters['spec_value'] ?? '' }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
            </label>
        @endif
        <label>مرتب‌سازی
            <select name="sort" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                @foreach(($facets['sorts'] ?? []) as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['sort'] ?? 'default') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex items-center gap-2 pt-6">
            <input type="checkbox" name="in_stock" value="1" @checked($filters['in_stock'] ?? false)> فقط موجودها
        </label>
        <div class="md:col-span-4 flex gap-3">
            <button class="btn-primary text-white px-5 py-2 font-bold">اعمال فیلتر</button>
            <a href="{{ route('products.index') }}" class="btn-outline px-5 py-2">حذف فیلترها</a>
        </div>
    </form>
    {{-- suggest script is included once by the layout (v8) --}}
    <div class="grid gap-6 md:grid-cols-3">
        @forelse($products as $product)
            @include('front.partials.product-card')
        @empty
            <div class="md:col-span-3 text-center py-10">
                <p class="text-gray-500 mb-4">هنوز موردی در این بخش منتشر نشده است.</p>
                @if(\App\Support\Commerce::canQuote())
                    <p class="text-sm opacity-70">برای محصول موردنظرتان می‌توانید از صفحه تماس استعلام بگیرید.</p>
                @endif
                <a href="{{ route('contact.create') }}" class="btn-outline px-5 py-2 inline-block mt-4 text-sm">تماس با ما</a>
            </div>
        @endforelse
    </div>
    <div class="mt-8">{{ $products->links() }}</div>
</div></section>
{!! \App\Support\CustomCode::render(\App\Models\Setting::get('products_list_custom_code', '')) !!}
@endsection
