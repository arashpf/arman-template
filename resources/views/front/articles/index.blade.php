@extends(\App\Support\Theme::layout())
@section('title', 'مقالات'.($activeCategory ? ' | '.$activeCategory->name : '').' | '.($settings['site_name'] ?? ''))
@section('meta_description', 'مقالات و مطالب آموزشی سایت.')
@section('canonical', route('articles.index'))
@section('content')
<section class="py-16"><div class="container mx-auto px-4">
    <h1 class="text-3xl font-bold mb-8">مقالات{{ $activeCategory ? ' — '.$activeCategory->name : '' }}</h1>
    @include('front.partials.category-filter', ['routeName'=>'articles.index'])
    <div class="grid gap-6 md:grid-cols-3">
        @forelse($articles as $article)@include('front.partials.article-card')
        @empty
            <div class="md:col-span-3">@include('industries.partials.empty-state', [
                'title' => 'هنوز مقاله‌ای منتشر نشده است',
                'text' => 'به‌زودی مطالب جدید منتشر می‌شود؛ در این فاصله محصولات و خدمات ما را ببینید.',
                'actionUrl' => route('products.index'),
                'actionLabel' => 'مشاهده محصولات',
            ])</div>
        @endforelse
    </div>
    <nav class="mt-8" aria-label="صفحه‌بندی مقالات">{{ $articles->links() }}</nav>
</div></section>
{!! \App\Support\CustomCode::render(\App\Models\Setting::get('articles_list_custom_code', '')) !!}
@endsection
