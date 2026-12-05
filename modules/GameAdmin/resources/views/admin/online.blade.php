<x-filament-panels::page>
    @foreach ($this->realms as $entry)
        <x-filament::section :heading="$entry['realm']->name" :description="$entry['error'] ? 'Its characters database does not answer.' : $entry['characters']->count().' in the world'">
            @if ($entry['error'])
                {{ $entry['error'] }}
            @elseif ($entry['characters']->isEmpty())
                Nobody is in the world.
            @else
                @foreach ($entry['characters'] as $character)
                    <p><strong>{{ $character->name }}</strong> · level {{ $character->level }} {{ $character->raceName() }} {{ $character->className() }}@if ($character->guildName) · {{ $character->guildName }}@endif · account {{ $character->accountId }}</p>
                @endforeach
            @endif
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
