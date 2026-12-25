{{-- fix83: comment form only ({{comment_form}}) --}}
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
