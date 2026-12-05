@extends('layouts.install')
@section('title', __('Your site and your account'))
@section('lead', __('The site\'s name and the owner\'s account. If you already play on the server, use your game login: the website then uses that account.'))

@section('form')
    @php($owner = $saved['owner'] ?? [])
    <label for="site">{{ __('Name of the site') }}</label>
    <input id="site" name="site" value="{{ old('site', $owner['site'] ?? '') }}" maxlength="60" required>
    <label for="name">{{ __('Your name on the website') }}</label>
    <input id="name" name="name" value="{{ old('name', $owner['name'] ?? '') }}" autocomplete="nickname" required>
    <label for="email">{{ __('E-mail address') }}</label>
    <input id="email" name="email" type="email" value="{{ old('email', $owner['email'] ?? '') }}" autocomplete="username" required>
    <div class="ag-pair">
        <div><label for="password">{{ __('Password') }}</label><input id="password" name="password" type="password" autocomplete="new-password" required></div>
        <div><label for="password_confirmation">{{ __('Once more') }}</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div>
    </div>
@endsection
