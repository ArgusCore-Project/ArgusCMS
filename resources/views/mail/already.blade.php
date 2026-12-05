<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<body style="margin:0;padding:24px;background:#f4f4f1;font-family:Arial,Helvetica,sans-serif;color:#1c1f1a;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #dcdcd4;padding:28px;">
        <h1 style="font-size:20px;margin:0 0 16px;">{{ $site }}</h1>
        <p style="margin:0 0 16px;line-height:1.5;">{{ __('Somebody, probably you, tried to create an account with this e-mail address. It already has one, so nothing was changed.') }}</p>
        <p style="margin:0 0 20px;"><a href="{{ $signIn }}" style="display:inline-block;background:#2f7d1c;color:#ffffff;text-decoration:none;padding:12px 20px;font-weight:bold;">{{ __('Sign in') }}</a></p>
        <p style="margin:0 0 16px;line-height:1.5;font-size:13px;color:#5b6157;">{{ __('Forgot the password? Choose a new one here:') }} <a href="{{ $forgot }}" style="color:#2f7d1c;">{{ $forgot }}</a></p>
        <p style="margin:0;line-height:1.5;font-size:13px;color:#5b6157;">{{ __('It was not you? Then do nothing: your account and password are as they were.') }}</p>
    </div>
</body>
</html>
