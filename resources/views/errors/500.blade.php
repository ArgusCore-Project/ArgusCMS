@extends('layouts.site')
@section('title', __('Something went wrong on the server'))

@section('content')
    <div class="ag-wrap ag-wrap--text ag-oops">
        <p class="ag-oops__code">500</p>
        <h1 class="ag-title">{{ __('Something went wrong on the server') }}</h1>
        <p class="ag-lead">{{ __('It has been written to the log. Please try again in a moment.') }}</p>
        <p><a class="ag-btn" href="{{ url('/') }}">{{ __('To the start page') }}</a></p>
    </div>
@endsection
