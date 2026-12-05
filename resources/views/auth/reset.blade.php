@extends('layouts.site')
@section('title', __('Choose a new password'))

@section('content')
    <div class="ag-wrap ag-wrap--form">
        <h1 class="ag-title">{{ __('Choose a new password') }}</h1>
        <p class="ag-lead">{{ __('It becomes your password for the website and the game.') }}</p>
        <form class="ag-form ag-panel" method="post" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label for="email">{{ __('E-mail address') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" required>
            @error('email') <p class="ag-error">{{ $message }}</p> @enderror
            <label for="password">{{ __('New password') }}</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required>
            @error('password') <p class="ag-error">{{ $message }}</p> @enderror
            <label for="password_confirmation">{{ __('New password, once more') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            @error('password_confirmation') <p class="ag-error">{{ $message }}</p> @enderror
            <p><button class="ag-btn ag-btn--big" type="submit">{{ __('Set the password') }}</button></p>
        </form>

    </div>
@endsection
