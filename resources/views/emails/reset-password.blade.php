<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('cargotrace.mail.reset_subject') }}</title>
</head>
<body style="margin:0;padding:24px;background:#F6E9DD;font-family:Poppins,Inter,Arial,sans-serif;color:#2B0A12;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#FBF1E8;border:1px solid #E4CEBF;border-radius:16px;overflow:hidden;">
        <tr>
            <td style="background:#5A0F1E;padding:22px 28px;border-bottom:3px solid #C9A24B;">
                <span style="font-size:20px;font-weight:800;color:#FBF1E8;letter-spacing:-0.4px;">
                    Cargo<span style="color:#C9A24B;">T</span>race
                </span>
                <div style="font-size:10px;letter-spacing:2px;color:#E5C983;margin-top:4px;text-transform:uppercase;">
                    GLOBAL SHIPMENT TRACKING
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding:28px;">
                <h1 style="margin:0 0 12px;font-size:20px;color:#5A0F1E;">{{ __('cargotrace.mail.reset_heading') }}</h1>
                <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#2B0A12;">
                    {{ __('cargotrace.mail.greeting', ['name' => $user->name]) }}
                </p>
                <p style="margin:0 0 22px;font-size:14px;line-height:1.6;color:#7A6A6E;">
                    {{ __('cargotrace.mail.reset_intro') }}
                </p>
                <p style="margin:0 0 22px;text-align:center;">
                    <a href="{{ $url }}" style="display:inline-block;padding:12px 24px;background:#5A0F1E;color:#FBF1E8;text-decoration:none;font-weight:700;border-radius:10px;border:1px solid #C9A24B;">
                        {{ __('cargotrace.mail.reset_cta') }}
                    </a>
                </p>
                <p style="margin:0 0 10px;font-size:12px;line-height:1.5;color:#7A6A6E;">
                    {{ __('cargotrace.mail.reset_expire', ['count' => $expire]) }}
                </p>
                <p style="margin:0;font-size:12px;line-height:1.5;color:#7A6A6E;">
                    {{ __('cargotrace.mail.reset_ignore') }}
                </p>
                <hr style="border:0;border-top:1px solid #E4CEBF;margin:20px 0;">
                <p style="margin:0;font-size:11px;color:#7A6A6E;word-break:break-all;">
                    {{ __('cargotrace.mail.reset_fallback') }}<br>
                    <a href="{{ $url }}" style="color:#5A0F1E;">{{ $url }}</a>
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
