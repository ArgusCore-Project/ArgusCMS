@extends('layouts.site')
@section('title', __('Armory'))

@section('content')
    <div class="ag-wrap">
        <h1 class="ag-title">{{ __('Armory') }}</h1>
        @if (! $realm)
            <p class="ag-empty">{{ __('No realm is set up yet.') }}</p>
        @else
            <p class="ag-lead">{{ trans_choice(':n character|:n characters', $total, ['n' => number_format($total)]) }} · <a href="{{ route('armory.online', $realm->id) }}">{{ trans_choice(':n in the world right now|:n in the world right now', $online, ['n' => $online]) }}</a></p>

            @if ($realms->count() > 1)
                <nav class="ag-pills" aria-label="{{ __('Realm') }}">
                    @foreach ($realms as $other)
                        <a href="{{ route('armory.index', ['realm' => $other->id]) }}" @class(['is-here' => $other->id === $realm->id])>{{ $other->name }}</a>
                    @endforeach
                </nav>
            @endif

            <form class="ag-form ag-row" method="get" action="{{ route('armory.index') }}" role="search">
                <input type="hidden" name="realm" value="{{ $realm->id }}">
                <label for="q" class="ag-skip">{{ __('Character name') }}</label>
                <input id="q" name="q" value="{{ $term }}" placeholder="{{ __('Character name') }}…" maxlength="24" class="ag-grow">
                <button class="ag-btn" type="submit">{{ __('Search') }}</button>
            </form>

            @if ($found !== null)
                <section class="ag-block">
                    <h2>{{ __('Names starting with ":term"', ['term' => $term]) }}</h2>
                    @if ($found->isEmpty())
                        <p class="ag-empty">{{ __('No character found.') }}</p>
                    @else
                        @include('armory::partials.table', ['characters' => $found, 'by' => null, 'rank' => false])
                    @endif
                </section>
            @endif

            <section class="ag-block">
                <div class="ag-head">
                    <h2>{{ __('Rankings') }}</h2>
                    <nav class="ag-pills" aria-label="{{ __('Ranked by') }}">
                        @foreach (['level' => 'Level', 'kills' => 'Honourable kills', 'played' => 'Time played'] as $key => $label)
                            <a href="{{ route('armory.index', ['realm' => $realm->id, 'by' => $key]) }}" @class(['is-here' => $by === $key])>{{ __($label) }}</a>
                        @endforeach
                    </nav>
                </div>
                @if ($top->isEmpty())
                    <p class="ag-empty">{{ __('No characters yet.') }}</p>
                @else
                    @include('armory::partials.table', ['characters' => $top, 'rank' => true])
                @endif
            </section>

            @if ($guilds->isNotEmpty())
                <section class="ag-block">
                    <h2>{{ __('Largest guilds') }}</h2>
                    <div class="ag-grid">
                        @foreach ($guilds as $guild)
                            <a class="ag-post" href="{{ route('armory.guild', [$realm->id, $guild['id']]) }}">
                                <span class="ag-post__title">{{ $guild['name'] }}</span>
                                <span class="ag-post__foot">{{ trans_choice(':n member|:n members', $guild['members'], ['n' => $guild['members']]) }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        @endif
    </div>
@endsection
