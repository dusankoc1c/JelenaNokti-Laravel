<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
</head>
<body style="margin:0;padding:0;background-color:#f5f8f1;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f5f8f1;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background-color:#ffffff;">

                {{-- Zaglavlje --}}
                <tr>
                    <td style="background-color:#2f4a33;padding:22px 28px;">
                        <span style="font-family:Georgia,'Times New Roman',serif;font-size:22px;letter-spacing:0.3px;color:#ffffff;">{{ $salon['name'] }}</span>
                    </td>
                </tr>

                {{-- Sadrzaj --}}
                <tr>
                    <td style="padding:28px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.55;color:#2b2f26;">
                        @yield('content')
                    </td>
                </tr>

                {{-- Podnozje --}}
                <tr>
                    <td style="background-color:#dfe7d2;padding:18px 28px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.5;color:#2f4a33;">
                        <strong>{{ $salon['name'] }}</strong><br>
                        {{ $salon['address'] }}<br>
                        {{ $salon['phone'] }}
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
