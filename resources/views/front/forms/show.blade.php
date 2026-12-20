@extends(\App\Support\Theme::layout())
@section('title', $form->title.' | '.($settings['site_name'] ?? ''))
@section('content')
<section class="py-16"><div class="container mx-auto px-4 max-w-2xl">
    <h1 class="text-3xl font-bold mb-4">{{ $form->title }}</h1>
    @if($form->description)<p class="text-gray-600 leading-8 mb-8">{{ $form->description }}</p>@endif
    @include('front.partials.custom-form-fields', ['form' => $form])
</div></section>
@endsection
