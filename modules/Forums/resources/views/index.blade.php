@extends('layouts.site')
@section('title', __('Forums'))

@section('content')
    <div class="ag-wrap">
        <h1 class="ag-title">{{ __('Forums') }}</h1>
        @if ($groups->isEmpty())
            <p class="ag-empty">{{ __('No board has been made yet.') }}@if (auth()->user()?->isAdmin()) <a href="{{ url('/admin/boards') }}">{{ __('Make the first one') }}</a>@endif</p>
        @endif
        @foreach ($groups as $group => $boards)
            <section class="ag-block">
                @if ($group !== '') <h2>{{ $group }}</h2> @endif
                <div class="ag-scroll"><table class="ag-table">
                    <thead><tr><th>{{ __('Board') }}</th><th class="ag-num">{{ __('Topics') }}</th><th>{{ __('Latest') }}</th></tr></thead>
                    <tbody>
                        @foreach ($boards as $board)
                            @php($last = $board->topics->first())
                            <tr>
                                <td><a href="{{ route('forums.board', $board) }}"><strong>{{ $board->name }}</strong></a>@if ($board->team_only) <span class="ag-tag">{{ __('Announcements') }}</span>@endif
                                    @if ($board->description)<br><span class="ag-dim">{{ $board->description }}</span>@endif</td>
                                <td class="ag-num">{{ $board->topics_count }}</td>
                                <td>@if ($last)<a href="{{ route('forums.topic', $last) }}">{{ \Illuminate\Support\Str::limit($last->title, 40) }}</a><br><span class="ag-dim">{{ $last->lastUser?->name }} · {{ $last->last_post_at?->diffForHumans() }}</span>@else<span class="ag-dim">-</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            </section>
        @endforeach
    </div>
@endsection
