@extends('layouts.site')

@section('content')
    <section class="ag-hero">
        <div class="ag-wrap ag-hero__in">
            <div>
                <p class="ag-label">{{ __('World of Warcraft: Legion · 7.3.5') }}</p>
                <h1 class="ag-hero__title">{{ setting('site.name') }}</h1>
                <p class="ag-hero__lead">{{ setting('site.tagline') }}</p>
                <p class="ag-hero__go">
                    @guest
                        @if (setting('site.registration'))
                            <a class="ag-btn ag-btn--big" href="{{ route('register') }}">{{ __('Create account') }}</a>
                        @endif
                    @else
                        <a class="ag-btn ag-btn--big" href="{{ route('account') }}">{{ __('My account') }}</a>
                    @endguest
                    @if (\App\Models\Page::where('slug', 'connect')->where('published', true)->exists())
                        <a class="ag-btn ag-btn--big ag-btn--quiet" href="{{ url('/page/connect') }}">{{ __('How to connect') }}</a>
                    @endif
                </p>
            </div>
            @include('partials.realms', ['realms' => $realms])
        </div>
    </section>

    @hook('home.top')

    <div class="ag-wrap ag-cols">
        <section aria-labelledby="news-title">
            <div class="ag-head">
                <h2 id="news-title">{{ __('News') }}</h2>
                <a href="{{ route('news.index') }}">{{ __('All news') }}</a>
            </div>
            @if ($posts->isEmpty())
                <p class="ag-empty">{{ __('Nothing has been posted yet.') }}</p>
            @else
                <div class="ag-posts">
                    @foreach ($posts as $post)
                        @include('partials.post-card', ['post' => $post])
                    @endforeach
                </div>
            @endif
            @hook('home.main')
        </section>
        @if (\App\Support\Hooks::has('home.side'))
            <aside class="ag-side">@hook('home.side')</aside>
        @endif
    </div>
@endsection
