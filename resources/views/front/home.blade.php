@extends(\App\Support\Theme::layout())
@section('content')
@if(filled(trim((string) ($homeCustomCode ?? ''))))
    {{-- fix-42: admin homepage code replaces homepage content only; header/footer stay. PHP tags stripped, never executed. --}}
    {!! \App\Support\CustomCode::render($homeCustomCode) !!}
@elseif(!empty($homePage) && filled(trim((string) ($homePage->custom_code ?? ''))) && ($homePage->custom_code_mode ?? 'inject') === 'replace')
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
