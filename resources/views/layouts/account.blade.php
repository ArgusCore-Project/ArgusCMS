@extends('layouts.site')

@section('content')
    <div class="ag-wrap ag-account">
        <nav class="ag-tabs" aria-label="{{ __('My account') }}">
            @foreach (\App\Support\Menu::items('account') as $item)
                <a href="{{ $item['url'] }}" @class(['is-here' => url()->current() === $item['url']]) @if (url()->current() === $item['url']) aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <div>
            @yield('account')
        </div>
    </div>
@endsection
