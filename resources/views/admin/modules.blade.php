<x-filament-panels::page>
    @forelse ($this->modules as $module)
        <x-filament::section :heading="$module->name.'  '.$module->version" :description="$module->description">
            <x-slot name="afterHeader">
                <x-filament::badge :color="$module->enabled ? 'success' : 'gray'">{{ $module->enabled ? 'On' : 'Off' }}</x-filament::badge>
            </x-slot>
            <p>
                @if ($module->author) By {{ $module->author }}. @endif
                @if ($module->requires) Needs: {{ implode(', ', $module->requires) }}. @endif
                Folder: modules/{{ basename($module->dir) }}
            </p>
            <x-slot name="footer">
                @if ($module->enabled)
                    <x-filament::button color="gray" wire:click="disable('{{ $module->slug }}')" wire:confirm="Switch {{ $module->name }} off? Its pages disappear; its data is kept.">Switch off</x-filament::button>
                @else
                    <x-filament::button wire:click="enable('{{ $module->slug }}')">Switch on</x-filament::button>
                @endif
            </x-slot>
        </x-filament::section>
    @empty
        <x-filament::section heading="No modules">There is no module in the folder modules/.</x-filament::section>
    @endforelse
</x-filament-panels::page>
