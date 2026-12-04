<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Código de acceso</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f8;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f8;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background-color:#ffffff;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#1F4E79;padding:24px;text-align:center;">
                            <span style="color:#ffffff;font-size:26px;font-weight:bold;letter-spacing:1px;">UBIKY</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px 28px 8px 28px;">
                            <p style="margin:0 0 16px 0;font-size:16px;color:#1a1a1a;">
                                Hola {{ $user->name }},
                            </p>
                            <p style="margin:0 0 24px 0;font-size:15px;color:#4a4a4a;line-height:1.6;">
                                Este es tu código de acceso. Tiene una vigencia de {{ $minutosVigencia }} minutos
                                y solo puede usarse una vez.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:0 28px 24px 28px;">
                            <div style="display:inline-block;background-color:#f0f4f9;border:1px solid #d4dfeb;border-radius:10px;padding:18px 32px;">
                                <span style="font-size:34px;font-weight:bold;letter-spacing:10px;color:#1F4E79;">{{ $code }}</span>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 28px 32px 28px;">
                            <p style="margin:0;font-size:13px;color:#8a8a8a;line-height:1.6;">
                                Si no solicitaste este código, puedes ignorar este mensaje: nadie podrá entrar
                                a tu cuenta sin él.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#fafbfc;padding:18px 28px;text-align:center;border-top:1px solid #eaeef2;">
                            <p style="margin:0;font-size:12px;color:#9aa5b1;">
                                Ubiky &middot; Este es un mensaje automático, no respondas a este correo.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
