@extends(\App\Support\Theme::layout())
@section('title', 'مقایسه محصولات | '.($settings['site_name'] ?? ''))
@section('meta_description', 'مقایسه ویژگی‌ها، قیمت و موجودی محصولات انتخاب‌شده.')
@section('content')
<section class="py-16"><div class="container mx-auto px-4">
    <h1 class="text-3xl font-bold mb-6">مقایسه محصولات</h1>

    @if(session('success'))
        <p class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3" role="status">{{ session('success') }}</p>
    @endif

    @if($products->isEmpty())
        <div class="text-center py-10">
            <p class="opacity-70 mb-4">هنوز محصولی برای مقایسه انتخاب نکرده‌اید (حداکثر {{ \App\Support\Persian::digits($max) }} محصول).</p>
            <a href="{{ route('products.index') }}" class="btn-primary text-white px-5 py-2 inline-block text-sm">مشاهده محصولات</a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <caption class="sr-only">جدول مقایسه {{ \App\Support\Persian::digits($products->count()) }} محصول</caption>
                <thead>
                    <tr>
                        <th scope="col" class="text-right p-3 border-b">ویژگی</th>
                        @foreach($products as $product)
                            <th scope="col" class="text-right p-3 border-b align-top">
                                @if($product->cover)
                                    <img src="{{ $product->cover->url }}" alt="{{ $product->cover->alt ?: $product->title }}"
                                         class="w-24 h-24 object-cover rounded-lg mb-2" loading="lazy">
                                @endif
                                <a href="{{ route('products.show', $product->slug) }}" class="font-bold hover-primary block">{{ $product->title }}</a>
                                <form action="{{ route('compare.remove', $product->slug) }}" method="post" class="mt-2">
                                    @csrf
                                    <button type="submit" class="text-red-600 text-xs hover:underline"
                                            aria-label="حذف {{ $product->title }} از مقایسه">حذف از مقایسه</button>
                                </form>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th scope="row" class="text-right p-3 border-b">قیمت</th>
                        @foreach($products as $product)
                            <td class="p-3 border-b">
                                @if($product->showsPrice())
                                    {{ \App\Support\Persian::price($product->effectivePrice()) }}
                                @else
                                    <span class="opacity-70">{{ $product->price_label ?: 'استعلام قیمت' }}</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row" class="text-right p-3 border-b">موجودی</th>
                        @foreach($products as $product)
                            <td class="p-3 border-b">{{ $product->inStock() ? 'موجود' : 'ناموجود' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row" class="text-right p-3 border-b">دسته‌بندی</th>
                        @foreach($products as $product)
                            <td class="p-3 border-b">{{ $product->category?->name ?: '—' }}</td>
                        @endforeach
                    </tr>
                    @foreach($specRows as $row)
                        <tr>
                            <th scope="row" class="text-right p-3 border-b">{{ $row['key'] }}</th>
                            @foreach($row['values'] as $value)
                                <td class="p-3 border-b">{{ $value ?: '—' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr>
                        <th scope="row" class="text-right p-3">دیتاشیت فنی</th>
                        @foreach($products as $product)
                            <td class="p-3">
                                @if($product->hasDatasheet() && \Illuminate\Support\Facades\Route::has('products.datasheet'))
                                    <a href="{{ route('products.datasheet', $product->slug) }}" class="hover-primary underline"
                                       aria-label="دانلود دیتاشیت فنی {{ $product->title }}">دانلود دیتاشیت</a>
                                @else
                                    —
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
        <form action="{{ route('compare.clear') }}" method="post" class="mt-6">
            @csrf
            <button type="submit" class="btn-outline px-5 py-2 text-sm">خالی‌کردن فهرست مقایسه</button>
        </form>
    @endif
</div></section>
@endsection
