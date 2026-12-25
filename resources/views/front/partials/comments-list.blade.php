{{-- fix83: approved comments list only ({{comments_list}}) --}}
<section class="mt-14">
    <h2 class="text-xl font-bold mb-6">نظرات ({{ \App\Support\Persian::digits($comments->count()) }})</h2>
    <div class="space-y-4 mb-10">
        @forelse($comments as $comment)
            <article class="bg-white rounded-lg shadow-sm p-5">
                <div class="flex items-center justify-between text-sm mb-2">
                    <strong>{{ $comment->name }}</strong>
                    <span class="text-gray-600">{{ \App\Support\Persian::digits($comment->created_at->format('Y/m/d')) }}</span>
                </div>
                <p class="text-gray-600 leading-8">{{ $comment->body }}</p>
                @foreach($comment->replies ?? [] as $reply)
                    <div class="mt-4 mr-6 border-r-4 border-orange-500 bg-orange-50 rounded-lg p-4">
                        <strong class="text-sm">{{ $reply->name }}</strong>
                        <span class="text-xs text-orange-700">پاسخ فروشگاه</span>
                        <p class="text-gray-700 leading-8 mt-1">{{ $reply->body }}</p>
                    </div>
                @endforeach
            </article>
        @empty
            <p class="text-gray-500 text-sm">هنوز نظری ثبت نشده است.</p>
        @endforelse
    </div>
</section>
