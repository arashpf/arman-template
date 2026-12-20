@if($categories->isNotEmpty())
<div class="flex flex-wrap gap-2 mb-8">
    <a href="{{ route($routeName) }}" class="px-3 py-1 rounded-full text-sm {{ !$activeCategory ? 'btn-primary text-white' : 'bg-white border' }}">همه</a>
    @foreach($categories as $category)
        <a href="{{ route($routeName, ['category'=>$category->slug]) }}" class="px-3 py-1 rounded-full text-sm {{ $activeCategory?->id === $category->id ? 'btn-primary text-white' : 'bg-white border' }}">{{ $category->name }}</a>
    @endforeach
</div>
@endif
