@foreach (['unstuck' => 'Unstuck', 'revive' => 'Revive'] as $tool => $label)
    <form method="post" action="{{ route('game-admin.tool', [$realm->id, $character->name, $tool]) }}">
        @csrf
        <button class="ag-btn ag-btn--quiet" type="submit">{{ __($label) }}</button>
    </form>
@endforeach
