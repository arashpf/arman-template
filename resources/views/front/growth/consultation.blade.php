@extends(\App\Support\Theme::layout())
@section('title', 'درخواست مشاوره | '.($settings['site_name'] ?? ''))
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-2xl">
    @if(session('error'))<p class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm mb-6">{{ session('error') }}</p>@endif
    @if($errors->any())<p class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm mb-6">{{ $errors->first() }}</p>@endif
    <h1 class="text-3xl font-bold mb-3">درخواست مشاوره</h1>
    @if($item)<p class="opacity-80 mb-6">درباره نمونه‌کار: <b>{{ $item->title }}</b></p>@else<p class="opacity-70 mb-8">فرم را پر کنید؛ کارشناسان ما تماس می‌گیرند.</p>@endif
    <form action="{{ route('consultation.store') }}" method="post" class="arman-card p-6 grid md:grid-cols-2 gap-4">
        @csrf<input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
        @if($item)<input type="hidden" name="showcase_item_id" value="{{ $item->id }}">@endif
        <label class="text-sm">نام *<input name="name" required value="{{ old('name') }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
        <label class="text-sm">شماره تماس *<input name="phone" required value="{{ old('phone') }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
        <label class="text-sm">ایمیل<input type="email" name="email" value="{{ old('email') }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
        <label class="text-sm">موضوع مشاوره<input name="topic" value="{{ old('topic', $item?->title) }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
        <label class="text-sm md:col-span-2">زمان مناسب تماس<input name="preferred_time" value="{{ old('preferred_time') }}" placeholder="مثلاً شنبه صبح" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
        <label class="text-sm md:col-span-2">توضیحات<textarea name="message" rows="4" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">{{ old('message') }}</textarea></label>
        <button class="btn-primary text-white px-6 py-3 font-bold md:col-span-2">ثبت درخواست مشاوره</button>
    </form>
</div></section>
@endsection
