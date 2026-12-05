@extends('layouts.site')
@section('title', __('Sign in'))

@section('content')
    <div class="ag-wrap ag-wrap--form">
        <h1 class="ag-title">{{ __('Sign in') }}</h1>
        <p class="ag-lead">{{ __('The same e-mail address and password as in the game.') }}</p>
        <form class="ag-form ag-panel" method="post" action="{{ route('login') }}">
            @csrf
            <label for="email">{{ __('E-mail address') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
            @error('email') <p class="ag-error">{{ $message }}</p> @enderror
            <label for="password">{{ __('Password') }}</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            @error('password') <p class="ag-error">{{ $message }}</p> @enderror
            <label class="ag-check"><input type="checkbox" name="remember" value="1"> {{ __('Stay signed in on this device') }}</label>
            <p><button class="ag-btn ag-btn--big" type="submit">{{ __('Sign in') }}</button></p>
        </form>
        @hook('auth.login')
        <p class="ag-dim"><a href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>@if (setting('site.registration')) · <a href="{{ route('register') }}">{{ __('Create account') }}</a>@endif</p>
    </div>
@endsection
