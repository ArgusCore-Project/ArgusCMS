@extends('layouts.site')
@section('title', $character->name)

@section('content')
    <div class="ag-wrap">
        <p class="ag-back"><a href="{{ route('armory.index', ['realm' => $realm->id]) }}">{{ __('Armory') }}</a> · {{ $realm->name }}</p>
        <h1 class="ag-title ag-class ag-class--{{ $character->classKey() }}">{{ $character->name }}</h1>
        <p class="ag-lead">
            {{ __('Level :level', ['level' => $character->level]) }} {{ $character->raceName() }} {{ $character->className() }}
            @if ($character->guildId) · <a href="{{ route('armory.guild', [$realm->id, $character->guildId]) }}">{{ $character->guildName }}</a> @endif
            @if ($character->online) <span class="ag-tag ag-tag--on">{{ __('In the world') }}</span> @endif
        </p>

        <dl class="ag-facts">
            <div><dt>{{ __('Faction') }}</dt><dd>{{ __(ucfirst($character->faction())) }}</dd></div>
            <div><dt>{{ __('Achievements') }}</dt><dd>{{ number_format($achievements) }}</dd></div>
            <div><dt>{{ __('Honourable kills') }}</dt><dd>{{ number_format($character->kills) }}</dd></div>
            <div><dt>{{ __('Time played') }}</dt><dd>{{ \Carbon\CarbonInterval::seconds($character->playedSeconds)->cascade()->forHumans(['parts' => 2]) }}</dd></div>
            @if ($character->lastSeen && ! $character->online)
                <div><dt>{{ __('Last seen') }}</dt><dd>{{ \Illuminate\Support\Carbon::createFromTimestamp($character->lastSeen)->diffForHumans() }}</dd></div>
            @endif
        </dl>

        @hook('armory.character', ['character' => $character, 'realm' => $realm])

        <section class="ag-block">
            <h2>{{ __('Equipment') }}</h2>
            @if (! $equipment)
                <p class="ag-empty">{{ __('Nothing is worn.') }}</p>
            @else
                <div class="ag-scroll"><table class="ag-table">
                    <thead><tr><th>{{ __('Slot') }}</th><th>{{ __('Item') }}</th></tr></thead>
                    <tbody>
                        @foreach ($equipment as $piece)
                            <tr>
                                <td class="ag-dim">{{ __(\Modules\Armory\ArmoryController::SLOTS[$piece['slot']] ?? 'Other') }}</td>
                                <td>@if ($itemUrl)<a href="{{ $itemUrl.$piece['item'] }}" rel="noopener noreferrer" target="_blank">{{ __('Item :id', ['id' => $piece['item']]) }}</a>@else{{ __('Item :id', ['id' => $piece['item']]) }}@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            @endif
        </section>

        @if ($professions)
            <section class="ag-block">
                <h2>{{ __('Professions') }}</h2>
                <dl class="ag-facts">
                    @foreach ($professions as $skill)
                        <div><dt>{{ __(\Modules\Armory\ArmoryController::PROFESSIONS[$skill['skill']]) }}</dt><dd>{{ $skill['value'] }} / {{ $skill['max'] }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif
    </div>
@endsection
