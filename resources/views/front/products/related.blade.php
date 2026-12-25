{{-- fix80: related products, shared by default page and {{related}}. --}}
<h2 class="text-2xl font-bold mt-12 mb-6">محصولات مرتبط و مکمل</h2>
<div class="grid gap-6 md:grid-cols-3">
    @php $mainProduct = $product; @endphp
    @foreach($related as $product)
        @include('front.partials.product-card')
    @endforeach
    @php $product = $mainProduct; @endphp
</div>
