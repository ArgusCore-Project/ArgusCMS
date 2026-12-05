@extends('layouts.site')
@section('title', __('In the world'))

@section('content')
    <div class="ag-wrap">
        <p class="ag-back"><a href="{{ route('armory.index', ['realm' => $realm->id]) }}">{{ __('Armory') }}</a> · {{ $realm->name }}</p>
        <h1 class="ag-title">{{ __('In the world right now') }}</h1>
        @if ($characters->isEmpty())
            <p class="ag-empty">{{ __('Nobody is in the world at the moment.') }}</p>
        @else
            @include('armory::partials.table', ['characters' => $characters, 'by' => null, 'rank' => false])
        @endif
    </div>
@endsection
