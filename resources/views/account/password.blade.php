@extends('layouts.account')
@section('title', __('Password'))

@section('account')
    <h1 class="ag-title">{{ __('Password') }}</h1>
    <p class="ag-lead">{{ __('A new password counts for the website and the game at once.') }}</p>
    <form class="ag-form ag-panel" method="post" action="{{ route('account.password') }}">
        @csrf
        <label for="current">{{ __('Current password') }}</label>
        <input id="current" name="current" type="password" autocomplete="current-password" required>
        @error('current') <p class="ag-error">{{ $message }}</p> @enderror
        <label for="password">{{ __('New password') }}</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required>
        @error('password') <p class="ag-error">{{ $message }}</p> @enderror
        <label for="password_confirmation">{{ __('New password, once more') }}</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        <p><button class="ag-btn" type="submit">{{ __('Change password') }}</button></p>
    </form>
@endsection
