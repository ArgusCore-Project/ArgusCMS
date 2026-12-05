@extends('layouts.site')
@section('title', $post->title)
@section('description', $post->summary(150))

@section('content')
    <article class="ag-wrap ag-wrap--text">
        <p class="ag-back"><a href="{{ route('news.index') }}">{{ __('All news') }}</a></p>
        <h1 class="ag-title">{{ $post->title }}</h1>
        <p class="ag-dim">
            {{ $post->published_at ? $post->published_at->isoFormat('LL') : __('Draft: only the team sees this') }} · {{ $post->author?->name ?? setting('site.name') }}
        </p>
        @if ($post->coverUrl())
            <img class="ag-cover" src="{{ $post->coverUrl() }}" alt="">
        @endif
        <div class="ag-prose">{{ $post->html() }}</div>

        @hook('news.after', ['post' => $post])

        @if ($open)
            <section id="comments" class="ag-comments" aria-labelledby="comments-title">
                <h2 id="comments-title">{{ trans_choice(':n comment|:n comments', $comments->count(), ['n' => $comments->count()]) }}</h2>

                @foreach ($comments as $comment)
                    <div class="ag-comment">
                        <p class="ag-comment__who"><strong>{{ $comment->user->name }}</strong>
                            @if ($comment->user->isStaff()) <span class="ag-tag">{{ $comment->user->rankName() }}</span> @endif
                            <span class="ag-dim">{{ $comment->created_at->diffForHumans() }}</span></p>
                        <div class="ag-prose ag-prose--small">{{ $comment->html() }}</div>
                        @auth
                            @if (auth()->id() === $comment->user_id || auth()->user()->isStaff())
                                <form method="post" action="{{ route('comments.remove', $comment) }}">@csrf @method('delete')
                                    <button class="ag-link" type="submit">{{ auth()->id() === $comment->user_id ? __('Delete') : __('Hide') }}</button>
                                </form>
                            @endif
                        @endauth
                    </div>
                @endforeach

                @auth
                    <form class="ag-form" method="post" action="{{ route('news.comment', $post) }}">
                        @csrf
                        <label for="body">{{ __('Your comment') }}</label>
                        <textarea id="body" name="body" rows="4" maxlength="2000" required>{{ old('body') }}</textarea>
                        @error('body') <p class="ag-error">{{ $message }}</p> @enderror
                        <p><button class="ag-btn" type="submit">{{ __('Post comment') }}</button></p>
                    </form>
                @else
                    <p class="ag-dim"><a href="{{ route('login') }}">{{ __('Sign in') }}</a> {{ __('to write a comment.') }}</p>
                @endauth
            </section>
        @endif
    </article>
@endsection
