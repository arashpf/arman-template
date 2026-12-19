@extends('front.layouts.app')

@section('content')
    <section class="py-16">
        <div class="container mx-auto px-4">
            <h1 class="text-3xl font-bold mb-8">محصولات</h1>

            <div class="grid gap-6 md:grid-cols-3">
                @forelse($products as $product)
                    <article class="bg-white rounded-lg shadow-sm overflow-hidden">
                        @if($product->cover)
                            <a href="{{ route('products.show', $product->slug) }}">
                                <img src="{{ $product->cover->url }}"
                                     alt="{{ $product->cover->alt ?: $product->title }}"
                                     class="w-full h-48 object-cover">
                            </a>
                        @endif
                        <div class="p-4">
                            <h2 class="font-bold text-lg mb-2">
                                <a href="{{ route('products.show', $product->slug) }}"
                                   class="hover:text-blue-600">
                                    {{ $product->title }}
                                </a>
                            </h2>
                            @if($product->price)
                                <p class="text-blue-600 font-bold mb-2">
                                    {{ number_format($product->price) }} تومان
                                </p>
                            @endif
                            <p class="text-gray-500 text-sm">
                                {{ \Illuminate\Support\Str::limit($product->excerpt ?? strip_tags($product->description ?? ''), 100) }}
                            </p>
                        </div>
                    </article>
                @empty
                    <p class="text-gray-500">هنوز محصولی منتشر نشده است.</p>
                @endforelse
            </div>

            <div class="mt-8">
                {{ $products->links() }}
            </div>
        </div>
    </section>
@endsection
