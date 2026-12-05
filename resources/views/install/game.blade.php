@extends('layouts.install')
@section('title', __('The game server'))
@section('lead', __('The login and characters databases of your server. The website creates game accounts there and reads characters; it changes nothing else.'))

@section('form')
    @php($game = $saved['game'] ?? [])
    <label for="driver">{{ __('Server software') }}</label>
    <select id="driver" name="driver">
        @foreach ($drivers as $key => $label)
            <option value="{{ $key }}" @selected(old('driver', $game['driver'] ?? 'arguscore') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <p class="ag-hint">{{ __('Modules can add other server software later.') }}</p>
    <div class="ag-pair">
        <div><label for="host">{{ __('Database server') }}</label><input id="host" name="host" value="{{ old('host', $game['host'] ?? '127.0.0.1') }}" autocomplete="off"></div>
        <div><label for="port">{{ __('Port') }}</label><input id="port" name="port" inputmode="numeric" value="{{ old('port', $game['port'] ?? 3306) }}" autocomplete="off"></div>
    </div>
    <div class="ag-pair">
        <div><label for="username">{{ __('User') }}</label><input id="username" name="username" value="{{ old('username', $game['username'] ?? '') }}" autocomplete="off"></div>
        <div><label for="password">{{ __('Password') }}</label><input id="password" name="password" type="password" autocomplete="off"></div>
    </div>
    <p class="ag-hint">{{ __('Best a user of its own: all rights on the login database, reading rights on the characters database.') }}</p>
    <div class="ag-pair">
        <div><label for="auth">{{ __('Login database') }}</label><input id="auth" name="auth" value="{{ old('auth', $game['auth'] ?? 'auth') }}" autocomplete="off"></div>
        <div><label for="characters">{{ __('Characters database') }}</label><input id="characters" name="characters" value="{{ old('characters', $game['characters'] ?? 'characters') }}" autocomplete="off"></div>
    </div>
    <p class="ag-hint">{{ __('Realms are read from the login database. More realms, other databases per realm and the remote console are set in the admin panel afterwards.') }}</p>
    <label class="ag-check"><input type="checkbox" name="skip" value="1"> {{ __('Skip this: I connect the game server later (no one can register until then)') }}</label>
@endsection
