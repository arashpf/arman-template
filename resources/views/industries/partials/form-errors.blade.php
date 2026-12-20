{{-- Accessible validation summary: announced, focusable, linked fields. --}}
@if($errors->any())
    <div class="bg-red-50 border border-red-300 text-red-900 rounded-lg px-4 py-3 text-sm mb-6" role="alert" tabindex="-1" data-form-errors>
        <p class="font-bold mb-1">{{ \App\Services\Industries\FrontText::t('لطفاً خطاهای زیر را اصلاح کنید:', 'Please fix the following:') }}</p>
        <ul class="list-disc ps-5 space-y-1">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
