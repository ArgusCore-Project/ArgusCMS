@extends('layouts.site')
@section('title', __('Too many tries'))

@section('content')
    <div class="ag-wrap ag-wrap--text ag-oops">
        <p class="ag-oops__code">429</p>
        <h1 class="ag-title">{{ __('Too many tries') }}</h1>
        <p class="ag-lead">{{ __('Wait a minute, then try again.') }}</p>
        <p><a class="ag-btn" href="{{ url('/') }}">{{ __('To the start page') }}</a></p>
    </div>
@endsection
