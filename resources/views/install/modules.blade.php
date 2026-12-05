@extends('layouts.install')
@section('title', __('Modules and theme'))
@section('lead', __('What your site starts with. Everything here can be switched on or off later in the admin panel, and nothing is lost by switching a module off.'))
@section('button', __('Set up the site'))

@section('form')
    <fieldset class="ag-choice">
        <legend>{{ __('Modules') }}</legend>
        @forelse ($modules as $module)
            <label>
                <input type="checkbox" name="modules[]" value="{{ $module->slug }}" @checked(in_array($module->slug, old('modules', array_keys($modules))))>
                <span><strong>{{ $module->name }}</strong>
                    <span class="ag-dim">{{ $module->description }}@if ($module->requires) · {{ __('needs') }} {{ implode(', ', $module->requires) }}@endif</span></span>
            </label>
        @empty
            <p class="ag-dim">{{ __('There is no module in the folder modules/.') }}</p>
        @endforelse
    </fieldset>
    <fieldset class="ag-choice">
        <legend>{{ __('Theme') }}</legend>
        @foreach ($themeList as $theme)
            <label>
                <input type="radio" name="theme" value="{{ $theme->slug }}" @checked(old('theme', \App\Themes\ThemeManager::DEFAULT) === $theme->slug)>
                <span><strong>{{ $theme->name }}</strong> <span class="ag-dim">{{ $theme->description }}</span></span>
            </label>
        @endforeach
    </fieldset>
@endsection
