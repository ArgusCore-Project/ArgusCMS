{{-- Against programs that fill in forms (App\Support\BotCheck): a field people never see, and when the form was opened --}}
<div class="ag-trap" aria-hidden="true">
    <label for="{{ \App\Support\BotCheck::TRAP }}">{{ __('Leave this field empty') }}</label>
    <input id="{{ \App\Support\BotCheck::TRAP }}" name="{{ \App\Support\BotCheck::TRAP }}" type="text" value="" tabindex="-1" autocomplete="off">
</div>
<input type="hidden" name="{{ \App\Support\BotCheck::OPENED }}" value="{{ \App\Support\BotCheck::opened() }}">
@error('bot') <p class="ag-error" role="alert">{{ $message }}</p> @enderror
