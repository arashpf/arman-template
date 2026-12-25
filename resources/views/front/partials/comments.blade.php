@if(\App\Support\Modules::enabled('comments'))
    @php
        $commentsCode = \App\Support\CommentsSectionSettings::codeFor($commentRecord ?? null);
    @endphp
    @if($commentsCode)
        {!! \App\Support\CommentsSectionSettings::render($commentsCode, [
            'title' => $commentTitle ?? '',
            'comments' => view('front.partials.comments-inner', [
                'comments' => $comments, 'commentType' => $commentType, 'commentSlug' => $commentSlug,
            ])->render(),
            'comments_list' => view('front.partials.comments-list', ['comments' => $comments])->render(),
            'comment_form' => view('front.partials.comment-form', [
                'commentType' => $commentType, 'commentSlug' => $commentSlug,
            ])->render(),
        ]) !!}
    @else
        @include('front.partials.comments-inner')
    @endif
@endif
