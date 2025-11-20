<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recupera tu contraseña</title>
</head>
<body style="margin:0;padding:0;background-color:#f7f8fa;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
  <table width="100%" border="0" cellspacing="0" cellpadding="0" style="padding:40px 0;">
    <tr>
      <td align="center">
        <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.05);overflow:hidden;">
          <!-- HEADER -->
          <tr>
            <td align="center" style="background-color:#2563eb;padding:20px 0;color:#fff;font-size:24px;font-weight:bold;">
              {{ config('app.name') }}
            </td>
          </tr>

          <!-- BODY -->
          <tr>
            <td style="padding:40px 40px 20px 40px;color:#333;">
              <h2 style="margin-top:0;font-size:22px;">Hola{{ isset($user->name) ? ', '.$user->name : '' }},</h2>
              <p style="font-size:16px;line-height:1.5;">
                Hemos recibido una solicitud para restablecer tu contraseña.
              </p>
              <p style="font-size:16px;line-height:1.5;">
                Para continuar, haz clic en el siguiente botón:
              </p>

              <p style="text-align:center;margin:30px 0;">
                <a href="{{ $resetUrl }}" 
                   style="background-color:#2563eb;color:#fff;text-decoration:none;padding:14px 32px;border-radius:6px;font-size:16px;display:inline-block;">
                  Restablecer Contraseña
                </a>
              </p>

              <p style="font-size:15px;line-height:1.5;color:#555;">
                Si no solicitaste este cambio, puedes ignorar este mensaje.
              </p>

              <p style="font-size:15px;line-height:1.5;margin-top:30px;">
                Gracias,<br>
                <strong>El equipo de {{ config('app.name') }}</strong>
              </p>
            </td>
          </tr>

          <!-- FOOTER -->
          <tr>
            <td align="center" style="background:#f1f3f5;padding:15px 0;color:#888;font-size:13px;">
              © {{ date('Y') }} {{ config('app.name') }}. Todos los derechos reservados.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
