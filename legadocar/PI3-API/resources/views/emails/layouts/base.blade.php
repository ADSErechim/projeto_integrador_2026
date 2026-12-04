<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <style>
        body { margin: 0; padding: 0; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { border: 0; outline: none; text-decoration: none; -ms-interpolation-mode: bicubic; }
        @media only screen and (max-width: 620px) {
            .email-outer { padding: 20px 12px !important; }
            .email-header { padding: 24px 20px !important; }
            .email-body { padding: 28px 20px !important; }
            .email-title { font-size: 25px !important; line-height: 32px !important; }
            .email-code { font-size: 30px !important; letter-spacing: 6px !important; }
        }
    </style>
</head>
<body bgcolor="#f4f6fa" style="margin: 0; padding: 0; background-color: #f4f6fa; font-family: Arial, Helvetica, sans-serif; color: #142e50;">
<div style="display: none; font-size: 1px; line-height: 1px; color: #f4f6fa; max-height: 0; max-width: 0; opacity: 0; overflow: hidden; mso-hide: all;">@yield('preheader')</div>
<table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" bgcolor="#f4f6fa" style="width: 100%; background-color: #f4f6fa;">
    <tr>
        <td align="center" class="email-outer" style="padding: 40px 16px;">
            <!--[if mso]><table role="presentation" width="600" border="0" cellspacing="0" cellpadding="0"><tr><td><![endif]-->
            <table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" bgcolor="#ffffff" style="width: 100%; max-width: 600px; background-color: #ffffff; border: 1px solid #e0e6ee; border-radius: 18px; border-spacing: 0;">
                <tr>
                    <td height="5" bgcolor="#074793" style="height: 5px; font-size: 0; line-height: 0; background-color: #074793; border-radius: 18px 18px 0 0;">&nbsp;</td>
                </tr>
                <tr>
                    <td class="email-header" style="padding: 28px 36px; border-bottom: 1px solid #e0e6ee;">
                        <table role="presentation" border="0" cellspacing="0" cellpadding="0">
                            <tr>
                                <td width="48" valign="middle" style="width: 48px; vertical-align: middle;">
                                    <img src="{{ $message->embed(public_path('images/logo.png')) }}" alt="Logo {{ config('app.name') }}" width="48" height="48" style="display: block; width: 48px; height: 48px; border: 0; border-radius: 12px;">
                                </td>
                                <td valign="middle" style="padding-left: 14px; vertical-align: middle; font-family: Arial, Helvetica, sans-serif;">
                                    <p style="margin: 0; font-size: 23px; line-height: 28px; font-weight: 700; letter-spacing: -0.5px; color: #074793;">{{ config('app.name') }}</p>
                                    <p style="margin: 3px 0 0; font-size: 12px; line-height: 18px; color: #697181;">Seu carro. Sua história.</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="email-body" style="padding: 32px 36px 36px; font-family: Arial, Helvetica, sans-serif; font-size: 15px; line-height: 24px; color: #4b586b; overflow-wrap: break-word; word-wrap: break-word;">
                        <p style="margin: 0 0 10px; font-size: 11px; line-height: 18px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: #074793;">@yield('eyebrow')</p>
                        <h1 class="email-title" style="margin: 0 0 24px; font-size: 28px; line-height: 36px; font-weight: 700; letter-spacing: -0.7px; color: #142e50;">@yield('title')</h1>
                        @yield('content')
                    </td>
                </tr>
            </table>
            <table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" style="width: 100%; max-width: 600px;">
                <tr>
                    <td align="center" style="padding: 24px 20px 0; font-family: Arial, Helvetica, sans-serif; font-size: 12px; line-height: 19px; color: #697181;">
                        <p style="margin: 0;">Mensagem automática do {{ config('app.name') }}.<br>Não responda a este e-mail.</p>
                        <p style="margin: 10px 0 0; font-size: 11px; line-height: 18px;">&copy; {{ date('Y') }} {{ config('app.name') }} · Seu carro. Sua história.</p>
                    </td>
                </tr>
            </table>
            <!--[if mso]></td></tr></table><![endif]-->
        </td>
    </tr>
</table>
</body>
</html>
