@extends('layouts.install')
@section('title', __('The website\'s database'))
@section('lead', __('Where ArgusCMS keeps its own data: news, accounts, settings. An empty database of its own, not one of the game server\'s.'))

@section('form')
    @php($db = $saved['database'] ?? [])
    <fieldset class="ag-choice">
        <legend>{{ __('Kind of database') }}</legend>
        <label><input type="radio" name="driver" value="mysql" @checked(old('driver', $db['driver'] ?? 'mysql') === 'mysql')> MySQL / MariaDB <span class="ag-dim">{{ __('recommended') }}</span></label>
        <label><input type="radio" name="driver" value="sqlite" @checked(old('driver', $db['driver'] ?? '') === 'sqlite')> SQLite <span class="ag-dim">{{ __('one file, nothing to set up; fine for a small site') }}</span></label>
    </fieldset>
    <div class="ag-pair">
        <div><label for="host">{{ __('Server') }}</label><input id="host" name="host" value="{{ old('host', $db['host'] ?? '127.0.0.1') }}" autocomplete="off"></div>
        <div><label for="port">{{ __('Port') }}</label><input id="port" name="port" inputmode="numeric" value="{{ old('port', $db['port'] ?? 3306) }}" autocomplete="off"></div>
    </div>
    <label for="database">{{ __('Database name') }}</label>
    <input id="database" name="database" value="{{ old('database', $db['database'] ?? 'arguscms') }}" autocomplete="off">
    <div class="ag-pair">
        <div><label for="username">{{ __('User') }}</label><input id="username" name="username" value="{{ old('username', $db['username'] ?? '') }}" autocomplete="off"></div>
        <div><label for="password">{{ __('Password') }}</label><input id="password" name="password" type="password" autocomplete="off"></div>
    </div>
    <p class="ag-hint">{{ __('With SQLite the fields below the choice are not used.') }}</p>
@endsection
