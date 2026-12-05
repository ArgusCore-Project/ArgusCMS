<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ setting('site.name') }}</title>
    {{ \App\Support\Seo::head($__env->yieldContent('title'), $__env->yieldContent('description')) }}
    <link rel="icon" href="{{ theme_asset('favicon.svg') }}" type="image/svg+xml">
    @foreach (themes()->styles() as $style)
        <link rel="stylesheet" href="{{ $style }}">
    @endforeach
    @if ($css = themes()->optionCss())
        <style>{!! $css !!}</style>
    @endif
    @hook('head')
</head>
<body class="@yield('body')">
    <a class="ag-skip" href="#main">{{ __('Skip to the content') }}</a>

    <header class="ag-top">
        <div class="ag-wrap ag-top__in">
            <a class="ag-brand" href="{{ url('/') }}">
                <span class="ag-brand__mark" aria-hidden="true"></span>
                <span class="ag-brand__name">{{ setting('site.name') }}</span>
            </a>

            <input type="checkbox" id="ag-menu" class="ag-menu-toggle" aria-label="{{ __('Menu') }}">
            <label for="ag-menu" class="ag-menu-button" aria-hidden="true"><span></span><span></span><span></span></label>

            <nav class="ag-nav" aria-label="{{ __('Main') }}">
                @foreach (\App\Support\Menu::items('main') as $item)
                    <a href="{{ $item['url'] }}" @class(['ag-nav__link', 'is-here' => $item['active']]) @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <div class="ag-who">
                @auth
                    <details class="ag-drop">
                        <summary class="ag-btn ag-btn--quiet">{{ auth()->user()->name }}</summary>
                        <div class="ag-drop__menu">
                            @foreach (\App\Support\Menu::items('account') as $item)
                                <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                            @endforeach
                            @if (auth()->user()->isAdmin())
                                <a href="{{ url('/admin') }}">{{ __('Admin panel') }}</a>
                            @endif
                            <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('Sign out') }}</button></form>
                        </div>
                    </details>
                @else
                    <a class="ag-btn ag-btn--quiet" href="{{ route('login') }}">{{ __('Sign in') }}</a>
                    @if (setting('site.registration'))
                        <a class="ag-btn" href="{{ route('register') }}">{{ __('Create account') }}</a>
                    @endif
                @endauth
            </div>
        </div>
    </header>

    <main id="main" class="ag-main">
        @if (session('status'))
            <div class="ag-wrap"><p class="ag-flash" role="status">{{ session('status') }}</p></div>
        @endif
        @yield('content')
    </main>

    <footer class="ag-foot">
        <div class="ag-wrap ag-foot__in">
            <p>{{ setting('site.name') }} · {{ __('A fan-run server. World of Warcraft is a trademark of Blizzard Entertainment, which this site is not connected to.') }}</p>
            <p class="ag-foot__links">
                @hook('footer.links')
                @if (setting('site.discord'))
                    <a href="{{ setting('site.discord') }}" rel="noopener">Discord</a>
                @endif
                @foreach (\App\Http\Middleware\SetLocale::available() as $code => $name)
                    @if (count(\App\Http\Middleware\SetLocale::available()) > 1)
                        <a href="{{ route('locale', $code) }}" @if (app()->getLocale() === $code) aria-current="true" @endif>{{ $name }}</a>
                    @endif
                @endforeach
                <span>{{ __('Runs on') }} ArgusCMS</span>
            </p>
        </div>
    </footer>
    @foreach (themes()->scripts() as $script)
        <script src="{{ $script }}" defer></script>
    @endforeach
    @hook('body.end')
</body>
</html>
