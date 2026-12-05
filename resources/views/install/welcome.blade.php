@extends('layouts.install')
@section('title', __('Set up your site'))
@section('lead', __('Five short steps. First, what this server needs to run ArgusCMS.'))

@section('form')
    <ul class="ag-checks">
        @foreach ($checks as $check)
            <li @class(['is-ok' => $check['ok'], 'is-soft' => ! $check['ok'] && ! empty($check['optional'])])>
                <strong>{{ __($check['label']) }}</strong>
                <span>{{ $check['ok'] ? __('Ready') : (empty($check['optional']) ? __('Missing') : __('Optional')) }}</span>
                @unless ($check['ok'])<p class="ag-hint">{{ __($check['hint']) }}</p>@endunless
            </li>
        @endforeach
    </ul>

    <label for="code">{{ __('Setup code') }}</label>
    <input id="code" name="code" value="{{ old('code') }}" autocomplete="off" spellcheck="false" required>
    <p class="ag-hint">{{ __('So that only you can set this site up: the code is in the file storage/app/setup-code.txt in the site\'s folder on the server. Open that file and type the code here.') }}</p>
    @error('code') <p class="ag-error" role="alert">{{ $message }}</p> @enderror
@endsection
