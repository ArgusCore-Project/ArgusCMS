@extends('layouts.site')
@section('title', __('This page is not for you'))

@section('content')
    <div class="ag-wrap ag-wrap--text ag-oops">
        <p class="ag-oops__code">403</p>
        <h1 class="ag-title">{{ __('This page is not for you') }}</h1>
        <p class="ag-lead">{{ __('Your account may not open it.') }}</p>
        <p><a class="ag-btn" href="{{ url('/') }}">{{ __('To the start page') }}</a></p>
    </div>
@endsection
