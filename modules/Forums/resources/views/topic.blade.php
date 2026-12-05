@extends('layouts.site')
@section('title', $topic->title)

@section('content')
    <div class="ag-wrap ag-wrap--text">
        <p class="ag-back"><a href="{{ route('forums.index') }}">{{ __('Forums') }}</a> · <a href="{{ route('forums.board', $topic->board) }}">{{ $topic->board->name }}</a></p>
        <h1 class="ag-title">{{ $topic->title }}</h1>
        <p>@if ($topic->pinned)<span class="ag-tag ag-tag--on">{{ __('Pinned') }}</span> @endif @if ($topic->locked)<span class="ag-tag">{{ __('Locked') }}</span>@endif</p>

        @if (auth()->user()?->isStaff())
            <div class="ag-row">
                @foreach (['pin' => $topic->pinned ? 'Unpin' : 'Pin', 'lock' => $topic->locked ? 'Unlock' : 'Lock', 'delete' => 'Delete topic'] as $what => $label)
                    <form method="post" action="{{ route('forums.moderate', [$topic, $what]) }}">@csrf<button class="ag-btn ag-btn--quiet" type="submit">{{ __($label) }}</button></form>
                @endforeach
            </div>
        @endif

        @foreach ($posts as $post)
            <article class="ag-comment" @if ($loop->last) id="last" @endif>
                <p class="ag-comment__who"><strong>{{ $post->user?->name }}</strong>
                    @if ($post->user?->isStaff()) <span class="ag-tag">{{ $post->user->rankName() }}</span> @endif
                    <span class="ag-dim">{{ $post->created_at->diffForHumans() }}</span></p>
                <div class="ag-prose ag-prose--small">{{ $post->html() }}</div>
                @auth
                    @if (! ($posts->onFirstPage() && $loop->first) && (auth()->id() === $post->user_id || auth()->user()->isStaff()))
                        <form method="post" action="{{ route('forums.post.remove', $post) }}">@csrf @method('delete')<button class="ag-link" type="submit">{{ auth()->id() === $post->user_id ? __('Delete') : __('Hide') }}</button></form>
                    @endif
                @endauth
            </article>
        @endforeach
        {{ $posts->links() }}

        @auth
            @if (! $topic->locked || auth()->user()->isStaff())
                <form class="ag-form" method="post" action="{{ route('forums.reply', $topic) }}">
                    @csrf
                    <label for="body">{{ __('Your reply') }}</label>
                    <textarea id="body" name="body" rows="6" maxlength="20000" required>{{ old('body') }}</textarea>
                    @error('body') <p class="ag-error">{{ $message }}</p> @enderror
                    <p><button class="ag-btn" type="submit">{{ __('Reply') }}</button></p>
                </form>
            @else
                <p class="ag-empty">{{ __('This topic is locked.') }}</p>
            @endif
        @else
            <p class="ag-dim"><a href="{{ route('login') }}">{{ __('Sign in') }}</a> {{ __('to reply.') }}</p>
        @endauth
    </div>
@endsection
