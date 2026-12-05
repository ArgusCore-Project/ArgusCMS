@extends('layouts.site')
@section('title', $board->name)

@section('content')
    <div class="ag-wrap">
        <p class="ag-back"><a href="{{ route('forums.index') }}">{{ __('Forums') }}</a></p>
        <div class="ag-row ag-row--apart">
            <h1 class="ag-title">{{ $board->name }}</h1>
            @auth
                @if (! $board->team_only || auth()->user()->isStaff())
                    <a class="ag-btn" href="{{ route('forums.create', $board) }}">{{ __('New topic') }}</a>
                @endif
            @else
                <a class="ag-btn ag-btn--quiet" href="{{ route('login') }}">{{ __('Sign in to write') }}</a>
            @endauth
        </div>
        @if ($board->description) <p class="ag-lead">{{ $board->description }}</p> @endif

        @if ($topics->isEmpty())
            <p class="ag-empty">{{ __('No topics yet.') }}</p>
        @else
            <div class="ag-scroll"><table class="ag-table">
                <thead><tr><th>{{ __('Topic') }}</th><th class="ag-num">{{ __('Replies') }}</th><th>{{ __('Latest') }}</th></tr></thead>
                <tbody>
                    @foreach ($topics as $topic)
                        <tr>
                            <td>@if ($topic->pinned)<span class="ag-tag ag-tag--on">{{ __('Pinned') }}</span> @endif @if ($topic->locked)<span class="ag-tag">{{ __('Locked') }}</span> @endif
                                <a href="{{ route('forums.topic', $topic) }}"><strong>{{ $topic->title }}</strong></a><br><span class="ag-dim">{{ $topic->user?->name }} · {{ $topic->created_at->isoFormat('LL') }}</span></td>
                            <td class="ag-num">{{ $topic->replies }}</td>
                            <td class="ag-dim">{{ $topic->lastUser?->name }}<br>{{ $topic->last_post_at?->diffForHumans() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            {{ $topics->links() }}
        @endif
    </div>
@endsection
