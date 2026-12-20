@extends(\App\Support\Theme::layout())
@php
    $ft = \App\Services\Industries\FrontText::class;
    $canonical = url($ft::prefix().'/clinic/doctors');
    $crumbs = [
        ['name' => $ft::t('خانه', 'Home'), 'url' => url($ft::prefix().'/')],
        ['name' => $ft::t('پزشکان و نوبت', 'Doctors & appointments')],
    ];
    $dayLabels = ['sat' => 'شنبه', 'sun' => 'یکشنبه', 'mon' => 'دوشنبه', 'tue' => 'سه‌شنبه', 'wed' => 'چهارشنبه', 'thu' => 'پنجشنبه', 'fri' => 'جمعه'];
@endphp
@section('title', $ft::t('پزشکان و دریافت نوبت', 'Doctors & appointments').' | '.($settings['site_name'] ?? ''))
@section('meta_description', $ft::t('معرفی پزشکان کلینیک، تخصص و هزینه ویزیت؛ نوبت آنلاین ثبت کنید.', 'Meet our doctors, specialties and visit fees, and book an appointment online.'))
@section('canonical', $canonical)
@section('json_ld')
{!! \App\Support\SchemaMarkup::scripts(
    ['@context' => 'https://schema.org', '@type' => 'MedicalClinic',
     'name' => $settings['site_name'] ?? config('app.name'), 'url' => $canonical,
     'medicalSpecialty' => $specialties->all()],
    \App\Support\SchemaMarkup::breadcrumb($crumbs),
) !!}
@endsection
@section('content')
<section class="section-space"><div class="container mx-auto px-4">
    @include('industries.partials.breadcrumbs', ['crumbs' => $crumbs])
    <h1 class="text-3xl font-bold mb-2">{{ $ft::t('پزشکان و دریافت نوبت', 'Doctors & appointments') }}</h1>
    <p class="opacity-80 mb-8">{{ $ft::t('پزشک را انتخاب کنید و زمان نوبت را ثبت کنید؛ پذیرش برای تأیید با شما تماس می‌گیرد.', 'Choose a doctor and request a time; reception will call to confirm.') }}</p>

    @if(session('clinic_cancel_token'))
        <div class="bg-green-50 border border-green-300 text-green-900 rounded-lg px-4 py-3 text-sm mb-8" role="status">
            {{ $ft::t('نوبت شما ثبت شد. برای لغو نوبت مهمان، این کد را نگه دارید:', 'Your appointment is booked. Keep this code to cancel as a guest:') }}
            <code dir="ltr" class="font-bold">{{ session('clinic_cancel_token') }}</code>
        </div>
    @endif

    @if($doctors->isEmpty())
        @include('industries.partials.empty-state', [
            'title' => $ft::t('هنوز پزشکی معرفی نشده است', 'No doctors listed yet'),
            'text' => $ft::t('برای هماهنگی نوبت با پذیرش تماس بگیرید.', 'Please contact reception to arrange an appointment.'),
            'actionUrl' => url($ft::prefix().'/contact'),
            'actionLabel' => $ft::t('تماس با ما', 'Contact us'),
        ])
    @else
    <div class="grid gap-10 lg:grid-cols-3">
        <div class="lg:col-span-2 grid gap-6 sm:grid-cols-2">
            @foreach($doctors as $doctor)
                <article class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-5" id="doctor-{{ $doctor->slug }}">
                    <h2 class="font-bold text-lg">{{ $doctor->name }}</h2>
                    @if($doctor->specialty)<p class="text-primary text-sm font-bold mt-1">{{ $doctor->specialty }}</p>@endif
                    @if($doctor->bio)<p class="text-sm opacity-80 leading-7 mt-2">{{ $doctor->bio }}</p>@endif
                    @if($doctor->visit_fee)<p class="text-sm mt-3">{{ $ft::t('هزینه ویزیت', 'Visit fee') }}: <b>{{ $ft::money($doctor->visit_fee) }}</b></p>@endif
                    @if(!empty($doctor->schedule))
                        <ul class="text-sm opacity-80 mt-3 space-y-1" aria-label="{{ $ft::t('برنامه حضور', 'Schedule') }}">
                            @foreach((array) $doctor->schedule as $day => $hours)
                                <li>{{ $ft::en() ? ucfirst($day) : ($dayLabels[$day] ?? $day) }}:
                                    <span dir="ltr">{{ is_array($hours) ? implode(' – ', $hours) : $hours }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                    <a href="{{ $canonical }}?doctor={{ $doctor->slug }}#appointment"
                       class="btn-outline px-4 py-2 inline-block mt-4 text-sm font-bold"
                       aria-label="{{ $ft::t('دریافت نوبت از', 'Book with') }} {{ $doctor->name }}">
                        {{ $ft::t('دریافت نوبت', 'Book appointment') }}
                    </a>
                </article>
            @endforeach
        </div>

        <aside class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-6 h-fit lg:sticky lg:top-24" id="appointment" aria-labelledby="appointment-title">
            <h2 id="appointment-title" class="font-bold text-lg mb-3">{{ $ft::t('ثبت نوبت', 'Book an appointment') }}</h2>
            @include('industries.partials.form-errors')
            <form method="post" action="{{ route('v7.clinic.appointments.store') }}" class="grid gap-3 text-sm">
                @csrf
                @include('industries.partials.honeypot')
                <label>{{ $ft::t('پزشک', 'Doctor') }} *
                    <select name="doctor_id" required class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"
                            aria-invalid="{{ $errors->has('doctor_id') ? 'true' : 'false' }}">
                        <option value="">{{ $ft::t('انتخاب کنید', 'Select') }}</option>
                        @foreach($doctors as $doctor)
                            <option value="{{ $doctor->id }}"
                                @selected((int) old('doctor_id', $selectedDoctor?->id ?? 0) === $doctor->id)>
                                {{ $doctor->name }}@if($doctor->specialty) — {{ $doctor->specialty }}@endif
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>{{ $ft::t('نام بیمار', 'Patient name') }} *
                    <input name="patient_name" required maxlength="190" value="{{ old('patient_name') }}" autocomplete="name"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                </label>
                <label>{{ $ft::t('شماره تماس', 'Phone') }} *
                    <input name="patient_phone" required maxlength="40" value="{{ old('patient_phone') }}" autocomplete="tel" inputmode="tel" dir="ltr"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800 text-left">
                </label>
                <label>{{ $ft::t('ایمیل (اختیاری)', 'Email (optional)') }}
                    <input type="email" name="patient_email" maxlength="190" value="{{ old('patient_email') }}" autocomplete="email" dir="ltr"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800 text-left">
                </label>
                <label>{{ $ft::t('زمان نوبت', 'Appointment time') }} *
                    <input type="datetime-local" name="starts_at" required value="{{ old('starts_at') }}"
                           min="{{ now()->format('Y-m-d\TH:i') }}"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                </label>
                <label>{{ $ft::t('علت مراجعه (اختیاری)', 'Reason (optional)') }}
                    <textarea name="reason" rows="2" maxlength="500" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">{{ old('reason') }}</textarea>
                </label>
                <button type="submit" class="btn-primary text-white px-5 py-3 font-bold">{{ $ft::t('ثبت نوبت', 'Book appointment') }}</button>
                <p class="text-xs opacity-80">{{ $ft::t('نوبت پس از تأیید پذیرش قطعی می‌شود.', 'The appointment is final after reception confirms it.') }}</p>
            </form>
        </aside>
    </div>
    @endif
</div></section>
@endsection
