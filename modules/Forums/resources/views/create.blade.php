@extends('layouts.site')
@section('title', __('New topic'))

@section('content')
    <div class="ag-wrap ag-wrap--text">
        <p class="ag-back"><a href="{{ route('forums.board', $board) }}">{{ $board->name }}</a></p>
        <h1 class="ag-title">{{ __('New topic') }}</h1>
        <form class="ag-form ag-panel" method="post" action="{{ route('forums.create', $board) }}">
            @csrf
            <label for="title">{{ __('Title') }}</label>
            <input id="title" name="title" value="{{ old('title') }}" maxlength="140" required>
            @error('title') <p class="ag-error">{{ $message }}</p> @enderror
            <label for="body">{{ __('Text') }}</label>
            <textarea id="body" name="body" rows="10" maxlength="20000" required>{{ old('body') }}</textarea>
            <p class="ag-hint">{{ __('Markdown works: **bold**, *italic*, lists, links, `code`.') }}</p>
            @error('body') <p class="ag-error">{{ $message }}</p> @enderror
            <p><button class="ag-btn" type="submit">{{ __('Post topic') }}</button></p>
        </form>
    </div>
@endsection
