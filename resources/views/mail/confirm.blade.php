<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<body style="margin:0;padding:24px;background:#f4f4f1;font-family:Arial,Helvetica,sans-serif;color:#1c1f1a;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #dcdcd4;padding:28px;">
        <h1 style="font-size:20px;margin:0 0 16px;">{{ $site }}</h1>
        <p style="margin:0 0 16px;line-height:1.5;">{{ __('Hello :name, one step is left: confirm that this e-mail address is yours. Your account for the website and the game is made when you do.', ['name' => $name]) }}</p>
        <p style="margin:0 0 20px;"><a href="{{ $link }}" style="display:inline-block;background:#2f7d1c;color:#ffffff;text-decoration:none;padding:12px 20px;font-weight:bold;">{{ __('Confirm and create my account') }}</a></p>
        <p style="margin:0 0 8px;line-height:1.5;font-size:13px;color:#5b6157;">{{ __('The link works for one day. If the button does not open, copy this address into your browser:') }}</p>
        <p style="margin:0 0 16px;font-size:13px;word-break:break-all;"><a href="{{ $link }}" style="color:#2f7d1c;">{{ $link }}</a></p>
        <p style="margin:0;line-height:1.5;font-size:13px;color:#5b6157;">{{ __('You did not ask for an account? Then do nothing: without the link no account is made.') }}</p>
    </div>
</body>
</html>
