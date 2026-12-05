@extends('layouts.site')
@section('title', __('Armory'))

@section('content')
    <div class="ag-wrap ag-wrap--text">
        <h1 class="ag-title">{{ __('Armory') }}</h1>
        <p class="ag-empty">{{ __('The realm\'s characters cannot be read right now. Please try again in a moment.') }}</p>
    </div>
@endsection
