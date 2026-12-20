<form action="{{ route('contact.store') }}" method="post" class="bg-white rounded-xl shadow-sm p-6 space-y-4">
    @csrf
    <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
    <div class="grid md:grid-cols-2 gap-4">
        <label class="block text-sm">نام *
            <input name="name" required value="{{ old('name') }}" class="mt-1 w-full border rounded-lg px-3 py-2">
        </label>
        <label class="block text-sm">ایمیل
            <input type="email" name="email" value="{{ old('email') }}" class="mt-1 w-full border rounded-lg px-3 py-2">
        </label>
        <label class="block text-sm">تلفن
            <input name="phone" value="{{ old('phone') }}" class="mt-1 w-full border rounded-lg px-3 py-2">
        </label>
        <label class="block text-sm">موضوع
            <input name="subject" value="{{ old('subject') }}" class="mt-1 w-full border rounded-lg px-3 py-2">
        </label>
    </div>
    <label class="block text-sm">پیام *
        <textarea name="message" required rows="5" class="mt-1 w-full border rounded-lg px-3 py-2">{{ old('message') }}</textarea>
    </label>
    @if($errors->any())<p class="text-red-600 text-sm">{{ $errors->first() }}</p>@endif
    <button class="btn-primary text-white px-6 py-3 rounded-lg">ارسال پیام</button>
</form>
