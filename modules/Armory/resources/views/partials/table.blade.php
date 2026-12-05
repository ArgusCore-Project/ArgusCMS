{{-- A list of characters. $characters, $realm; $rank: number the rows --}}
<div class="ag-scroll">
    <table class="ag-table">
        <thead><tr>
            @if (! empty($rank)) <th class="ag-num">#</th> @endif
            <th>{{ __('Name') }}</th><th>{{ __('Race and class') }}</th><th>{{ __('Guild') }}</th><th class="ag-num">{{ __('Level') }}</th>
            @if (($by ?? '') === 'kills') <th class="ag-num">{{ __('Honourable kills') }}</th> @endif
            @if (($by ?? '') === 'played') <th class="ag-num">{{ __('Played') }}</th> @endif
        </tr></thead>
        <tbody>
            @foreach ($characters as $n => $character)
                <tr>
                    @if (! empty($rank)) <td class="ag-num ag-dim">{{ $n + 1 }}</td> @endif
                    <td><a class="ag-class ag-class--{{ $character->classKey() }}" href="{{ route('armory.character', [$realm->id, $character->name]) }}"><strong>{{ $character->name }}</strong></a>
                        @if ($character->online) <span class="ag-tag ag-tag--on">{{ __('In the world') }}</span> @endif</td>
                    <td class="ag-dim">{{ $character->raceName() }} · {{ $character->className() }}</td>
                    <td>@if ($character->guildId)<a href="{{ route('armory.guild', [$realm->id, $character->guildId]) }}">{{ $character->guildName }}</a>@endif</td>
                    <td class="ag-num">{{ $character->level }}</td>
                    @if (($by ?? '') === 'kills') <td class="ag-num">{{ number_format($character->kills) }}</td> @endif
                    @if (($by ?? '') === 'played') <td class="ag-num">{{ \Carbon\CarbonInterval::seconds($character->playedSeconds)->cascade()->forHumans(['parts' => 2, 'short' => true]) }}</td> @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
