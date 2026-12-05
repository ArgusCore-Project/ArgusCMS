@extends('layouts.site')
@section('title', __('News'))

@section('content')
    <div class="ag-wrap">
        <h1 class="ag-title">{{ __('News') }}</h1>
        @if ($posts->isEmpty())
            <p class="ag-empty">{{ __('Nothing has been posted yet.') }}</p>
        @else
            <div class="ag-posts ag-posts--wide">
                @foreach ($posts as $post)
                    @include('partials.post-card', ['post' => $post])
                @endforeach
            </div>
            {{ $posts->links() }}
        @endif
    </div>
@endsection
