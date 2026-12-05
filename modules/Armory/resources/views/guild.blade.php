@extends('layouts.site')
@section('title', $guild['name'])

@section('content')
    <div class="ag-wrap">
        <p class="ag-back"><a href="{{ route('armory.index', ['realm' => $realm->id]) }}">{{ __('Armory') }}</a> · {{ $realm->name }}</p>
        <h1 class="ag-title">{{ $guild['name'] }}</h1>
        <p class="ag-lead">{{ trans_choice(':n member|:n members', $guild['members']->count(), ['n' => $guild['members']->count()]) }}@if ($guild['created']) · {{ __('founded :date', ['date' => \Illuminate\Support\Carbon::createFromTimestamp($guild['created'])->isoFormat('LL')]) }}@endif</p>
        @include('armory::partials.table', ['characters' => $guild['members'], 'by' => null, 'rank' => false])
    </div>
@endsection
