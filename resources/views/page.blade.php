@extends('layouts.site')
@section('title', $page->title)

@section('content')
    <article class="ag-wrap ag-wrap--text">
        <h1 class="ag-title">{{ $page->title }}</h1>
        <div class="ag-prose">{{ $page->html() }}</div>
    </article>
@endsection
