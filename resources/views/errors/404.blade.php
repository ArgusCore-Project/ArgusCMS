@extends('layouts.site')
@section('title', __('This page does not exist'))

@section('content')
    <div class="ag-wrap ag-wrap--text ag-oops">
        <p class="ag-oops__code">404</p>
        <h1 class="ag-title">{{ __('This page does not exist') }}</h1>
        <p class="ag-lead">{{ __('The address may be mistyped, or the page was moved.') }}</p>
        <p><a class="ag-btn" href="{{ url('/') }}">{{ __('To the start page') }}</a></p>
    </div>
@endsection
