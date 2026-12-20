@if(\App\Support\Modules::enabled('comments'))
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
            </article>
        @empty
            <p class="text-gray-500 text-sm">هنوز نظری ثبت نشده است.</p>
        @endforelse
    </div>
    <form action="{{ route('comments.store', [$commentType, $commentSlug]) }}" method="post" class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        @csrf
        <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
        <div class="grid md:grid-cols-2 gap-4">
            <label class="block text-sm">نام *
                <input name="name" required value="{{ old('name', auth()->user()?->name) }}" class="mt-1 w-full border rounded-lg px-3 py-2">
            </label>
            <label class="block text-sm">ایمیل
                <input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" class="mt-1 w-full border rounded-lg px-3 py-2">
            </label>
        </div>
        <label class="block text-sm">متن نظر *
            <textarea name="body" required rows="4" class="mt-1 w-full border rounded-lg px-3 py-2">{{ old('body') }}</textarea>
        </label>
        @if($errors->any())<p class="text-red-600 text-sm">{{ $errors->first() }}</p>@endif
        <button class="btn-primary text-white px-6 py-3 rounded-lg">ثبت نظر</button>
    </form>
</section>
@endif
