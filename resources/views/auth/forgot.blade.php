@extends('layouts.site')
@section('title', __('Forgot your password?'))

@section('content')
    <div class="ag-wrap ag-wrap--form">
        <h1 class="ag-title">{{ __('Forgot your password?') }}</h1>
        <p class="ag-lead">{{ __('Enter your e-mail address and a link to choose a new password is sent to it.') }}</p>
        <form class="ag-form ag-panel" method="post" action="{{ route('password.email') }}">
            @csrf
            <label for="email">{{ __('E-mail address') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
            @error('email') <p class="ag-error">{{ $message }}</p> @enderror
            <p><button class="ag-btn ag-btn--big" type="submit">{{ __('Send the link') }}</button></p>
        </form>
        <p class="ag-dim"><a href="{{ route('login') }}">{{ __('Back to sign in') }}</a></p>
    </div>
@endsection
