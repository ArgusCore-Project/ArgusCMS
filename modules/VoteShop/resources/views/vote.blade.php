@extends('layouts.site')
@section('title', __('Vote'))

@section('content')
    @error('vote') <p class="ag-error" role="alert">{{ $message }}</p> @enderror
    <div class="ag-wrap">
        <h1 class="ag-title">{{ __('Vote for :site', ['site' => setting('site.name')]) }}</h1>
        <p class="ag-lead">{{ __('Every vote on a toplist helps new players find the server, and gives you points for the shop.') }}
            @if ($balance !== null) {{ __('You have :n points.', ['n' => number_format($balance)]) }} @endif</p>

        @if ($sites->isEmpty())
            <p class="ag-empty">{{ __('No toplist has been added yet.') }}</p>
        @else
            <div class="ag-grid">
                @foreach ($sites as $entry)
                    <div class="ag-panel">
                        <h2>{{ $entry['site']->name }}</h2>
                        <p class="ag-dim">{{ trans_choice(':n point|:n points', $entry['site']->points, ['n' => $entry['site']->points]) }} · {{ trans_choice('every hour|every :n hours', $entry['site']->hours, ['n' => $entry['site']->hours]) }}</p>
                        @guest
                            <a class="ag-btn ag-btn--quiet" href="{{ route('login') }}">{{ __('Sign in to vote') }}</a>
                        @else
                            @if ($entry['again'])
                                <span class="ag-btn ag-btn--quiet" aria-disabled="true">{{ __('Again :when', ['when' => $entry['again']->diffForHumans()]) }}</span>
                            @else
                                <form method="post" action="{{ route('vote.go', $entry['site']) }}">@csrf<button class="ag-btn" type="submit">{{ __('Vote') }}</button></form>
                            @endif
                        @endguest
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
