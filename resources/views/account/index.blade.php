@extends('layouts.account')
@section('title', __('My account'))

@section('account')
    <h1 class="ag-title">{{ $user->name }}</h1>
    <dl class="ag-facts">
        <div><dt>{{ __('E-mail address') }}</dt><dd>{{ $user->email }}</dd></div>
        <div><dt>{{ __('Rank') }}</dt><dd>{{ $user->rankName() }}</dd></div>
        <div><dt>{{ __('Member since') }}</dt><dd>{{ $user->created_at->isoFormat('LL') }}</dd></div>
        <div><dt>{{ __('Game account') }}</dt>
            <dd>
                @if (! $account)
                    {{ __('Not connected') }}
                @elseif ($account->banned)
                    {{ __('Banned') }}
                @else
                    {{ __('Active') }}@if ($account->lastLogin) · {{ __('last in the game :when', ['when' => $account->lastLogin->diffForHumans()]) }}@endif
                @endif
            </dd></div>
    </dl>

    @hook('account.overview', ['user' => $user, 'account' => $account])

    @foreach ($realms as $entry)
        <section class="ag-block">
            <h2>{{ __('Characters on :realm', ['realm' => $entry['realm']->name]) }}</h2>
            @if ($entry['error'])
                <p class="ag-empty">{{ __('This realm\'s characters cannot be read right now.') }}</p>
            @elseif ($entry['characters']->isEmpty())
                <p class="ag-empty">{{ __('No characters yet. Sign in to the game and create one.') }}</p>
            @else
                <ul class="ag-chars">
                    @foreach ($entry['characters'] as $character)
                        <li class="ag-char">
                            <span class="ag-char__level">{{ $character->level }}</span>
                            <span>
                                <strong class="ag-class ag-class--{{ $character->classKey() }}">{{ $character->name }}</strong>
                                <span class="ag-dim">{{ $character->raceName() }} · {{ $character->className() }}@if ($character->guildName) · {{ $character->guildName }}@endif</span>
                            </span>
                            @if ($character->online) <span class="ag-tag ag-tag--on">{{ __('In the world') }}</span> @endif
                            @hook('account.character', ['character' => $character, 'realm' => $entry['realm']])
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach
@endsection
