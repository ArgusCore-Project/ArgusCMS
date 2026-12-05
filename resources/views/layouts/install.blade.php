<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('Set up ArgusCMS') }}</title>
    <link rel="icon" href="{{ theme_asset('favicon.svg') }}" type="image/svg+xml">
    @foreach (themes()->styles() as $style)
        <link rel="stylesheet" href="{{ $style }}">
    @endforeach
</head>
<body class="ag-setup">
    <main class="ag-wrap ag-wrap--form">
        <p class="ag-brand"><span class="ag-brand__mark" aria-hidden="true"></span><span class="ag-brand__name">ArgusCMS</span></p>
        <ol class="ag-steps" aria-label="{{ __('Steps') }}">
            @foreach (['welcome' => 'Server', 'database' => 'Database', 'game' => 'Game server', 'owner' => 'Your account', 'modules' => 'Modules'] as $key => $name)
                @php($at = array_search($key, $steps) <=> array_search($step, $steps))
                <li @class(['is-done' => $at < 0, 'is-here' => $at === 0]) @if ($at === 0) aria-current="step" @endif>
                    @if ($at < 0)<a href="{{ route('install.back', $key) }}">{{ __($name) }}</a>@else{{ __($name) }}@endif
                </li>
            @endforeach
        </ol>

        <h1 class="ag-title">@yield('title')</h1>
        <p class="ag-lead">@yield('lead')</p>

        @if ($errors->any())
            <div class="ag-error ag-error--box" role="alert">
                @foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach
            </div>
        @endif

        <form class="ag-form ag-panel" method="post" action="{{ route('install.save', $step) }}">
            @csrf
            @yield('form')
            <p><button class="ag-btn ag-btn--big" type="submit">@yield('button', __('Continue'))</button></p>
        </form>
    </main>
</body>
</html>
