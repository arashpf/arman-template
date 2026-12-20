@extends(\App\Support\Theme::layout())
@php $ft = \App\Services\Industries\FrontText::class; @endphp
@section('title', $ft::t('نوبت‌های من', 'My appointments').' | '.($settings['site_name'] ?? ''))
@section('robots', 'noindex, nofollow')
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-3xl">
    <h1 class="text-3xl font-bold mb-8">{{ $ft::t('نوبت‌های من', 'My appointments') }}</h1>
    @if($appointments->isEmpty())
        @include('industries.partials.empty-state', [
            'title' => $ft::t('نوبتی ثبت نکرده‌اید', 'You have no appointments yet'),
            'text' => $ft::t('از صفحه پزشکان می‌توانید نوبت بگیرید.', 'You can book one from the doctors page.'),
            'actionUrl' => url($ft::prefix().'/clinic/doctors'),
            'actionLabel' => $ft::t('دریافت نوبت', 'Book appointment'),
        ])
    @else
        <ul class="grid gap-4">
            @foreach($appointments as $appointment)
                <li class="arman-card p-5 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="font-bold">{{ $appointment->doctor?->name ?? '—' }}</p>
                        <p class="text-sm opacity-80">{{ $ft::date($appointment->starts_at) }} · {{ $appointment->statusLabel() }}</p>
                    </div>
                    @if(!in_array($appointment->status, ['cancelled', 'done', 'no_show'], true))
                        <form method="post" action="{{ route('v7.clinic.my.cancel', $appointment->id) }}"
                              onsubmit="return confirm('{{ $ft::t('نوبت لغو شود؟', 'Cancel this appointment?') }}')">
                            @csrf
                            <button type="submit" class="btn-outline px-4 py-2 text-sm font-bold">{{ $ft::t('لغو نوبت', 'Cancel') }}</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
        <nav class="mt-8" aria-label="{{ $ft::t('صفحه‌بندی', 'Pagination') }}">{{ $appointments->links() }}</nav>
    @endif
</div></section>
@endsection
