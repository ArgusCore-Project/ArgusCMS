<div>
    @foreach ($this->history as $entry)
        <x-filament::section :heading="$entry['command']" compact>
            <pre style="white-space: pre-wrap; margin: 0">{{ $entry['answer'] }}</pre>
        </x-filament::section>
        <br>
    @endforeach
</div>
