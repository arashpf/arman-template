@extends(\App\Support\Theme::layout())
@section('content')
@if(!empty($homePage) && !empty($homePage->blocks))
    @include('front.partials.blocks', ['blocks' => $homePage->blocks, 'heroHeadingLevel' => 'h1'])
@else
    @include('front.partials.home-default')
@endif
@endsection
