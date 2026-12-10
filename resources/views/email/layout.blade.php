{{-- Kerangka email: tabel + inline style agar konsisten di Gmail/Outlook. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('subject', 'TripSummit')</title>
</head>
<body style="margin:0; padding:0; background:#f5f5f1; font-family:'Plus Jakarta Sans', 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#3b4757; -webkit-font-smoothing:antialiased;">
    <span style="display:none; max-height:0; overflow:hidden; opacity:0;">@yield('preheader')</span>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f1;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    <tr>
                        <td style="padding:0 4px 20px;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="width:36px; height:36px; background:#0f766e; border-radius:10px; text-align:center; vertical-align:middle; color:#ffffff; font-weight:800; font-size:16px;">TS</td>
                                    <td style="padding-left:10px; font-size:19px; font-weight:800; color:#0f1b2a; letter-spacing:-0.3px;">Trip<span style="color:#ea7a35;">Summit</span></td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ffffff; border:1px solid #e6e4dc; border-radius:18px; padding:32px 28px; font-size:15px; line-height:1.65;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 8px; text-align:center; font-size:12px; line-height:1.6; color:#9aa3ae;">
                            @if (!empty($setting?->footer_address))
                                {{ $setting->footer_address }}<br>
                            @endif
                            @if (!empty($setting?->footer_email))
                                {{ $setting->footer_email }} &middot;
                            @endif
                            <a href="{{ url('/') }}" style="color:#0f766e; text-decoration:none;">{{ parse_url(url('/'), PHP_URL_HOST) }}</a><br>
                            Email ini dikirim otomatis, mohon tidak membalas.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
