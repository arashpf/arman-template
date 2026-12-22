@extends(\App\Support\Theme::layout())
@section('content')
@if(!empty($homePage) && filled(trim((string) ($homePage->custom_code ?? ''))) && ($homePage->custom_code_mode ?? 'inject') === 'replace')
    {!! \App\Support\CustomCode::render($homePage->custom_code) !!}
@else
    @if(!empty($homePage) && !empty($homePage->blocks))
        @include('front.partials.blocks', ['blocks' => $homePage->blocks, 'heroHeadingLevel' => 'h1'])
    @else
        @include('front.partials.home-default')
    @endif
    @if(!empty($homePage) && filled(trim((string) ($homePage->custom_code ?? ''))))
        {!! \App\Support\CustomCode::render($homePage->custom_code) !!}
    @endif
@endif
@endsection
