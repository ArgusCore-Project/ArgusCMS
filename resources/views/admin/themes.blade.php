<x-filament-panels::page>
    @foreach ($this->themes as $theme)
        <x-filament::section :heading="$theme->name.'  '.$theme->version" :description="$theme->description">
            <x-slot name="afterHeader">
                @if ($this->active === $theme->slug)
                    <x-filament::badge color="success">In use</x-filament::badge>
                @endif
            </x-slot>
            <p>
                @if ($theme->author) By {{ $theme->author }}. @endif
                @if ($theme->parent) Built on: {{ $theme->parent }}. @endif
                Folder: themes/{{ $theme->slug }}
            </p>
            @if ($this->active !== $theme->slug)
                <x-slot name="footer">
                    <x-filament::button wire:click="activate('{{ $theme->slug }}')">Use this theme</x-filament::button>
                </x-slot>
            @endif
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
