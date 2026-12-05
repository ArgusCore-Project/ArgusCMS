@extends('layouts.site')
@section('title', __('Create account'))

@section('content')
    <div class="ag-wrap ag-wrap--form">
        <h1 class="ag-title">{{ __('Create account') }}</h1>
        <p class="ag-lead">{{ __('One account for this website and the game: you sign in to both with your e-mail address.') }}</p>
        <form class="ag-form ag-panel" method="post" action="{{ route('register') }}">
            @csrf
            @include('partials.bot-check')
            <label for="name">{{ __('Name on the website') }}</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="nickname" required>
            <p class="ag-hint">{{ __('Letters, digits and the underscore; 3 to 24 characters.') }}</p>
            @error('name') <p class="ag-error">{{ $message }}</p> @enderror
            <label for="email">{{ __('E-mail address') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
            @error('email') <p class="ag-error">{{ $message }}</p> @enderror
            <label for="password">{{ __('Password') }}</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required>
            <p class="ag-hint">{{ __('At least 8 characters.') }}</p>
            @error('password') <p class="ag-error">{{ $message }}</p> @enderror
            <label for="password_confirmation">{{ __('Password, once more') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            @error('password_confirmation') <p class="ag-error">{{ $message }}</p> @enderror
            <label class="ag-check"><input type="checkbox" name="rules" value="1" required> {{ __('I will follow the server\'s rules.') }}</label>
            @error('rules') <p class="ag-error">{{ $message }}</p> @enderror
            <p><button class="ag-btn ag-btn--big" type="submit">{{ __('Create account') }}</button></p>
        </form>
        @hook('auth.register')
        <p class="ag-dim">{{ __('Already playing here?') }} <a href="{{ route('login') }}">{{ __('Sign in with your game login') }}</a></p>
    </div>
@endsection
