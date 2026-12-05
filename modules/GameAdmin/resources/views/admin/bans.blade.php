<x-filament-panels::page>
    @php($bans = $this->bans)
    @if ($this->error)
        <x-filament::section heading="The game's login database does not answer">{{ $this->error }}</x-filament::section>
    @elseif (! $bans)
        <x-filament::section heading="Nobody is banned">Bans made in the game (the ban commands) appear here too.</x-filament::section>
    @endif
    @foreach ($bans as $ban)
        <x-filament::section :heading="$ban['email']" :description="$ban['reason']">
            <p>Banned {{ \Illuminate\Support\Carbon::createFromTimestamp($ban['from'])->diffForHumans() }} by {{ $ban['by'] ?: 'the server' }} ·
                {{ $ban['until'] ? 'until '.\Illuminate\Support\Carbon::createFromTimestamp($ban['until'])->format('Y-m-d H:i') : 'until it is lifted' }}</p>
            <x-slot name="footer">
                <x-filament::button color="gray" wire:click="unban({{ $ban['account'] }})" wire:confirm="Lift the ban of {{ $ban['email'] }}?">Lift the ban</x-filament::button>
            </x-slot>
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
