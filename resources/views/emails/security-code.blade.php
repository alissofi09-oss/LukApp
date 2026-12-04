<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Código de LukApp</title></head>
<body style="margin:0; padding:24px; background:#FBF6E9; font-family:Arial, Helvetica, sans-serif; color:#2A2418;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px; margin:0 auto; background:#FFFFFF; border-radius:16px; overflow:hidden; border:1px solid #EFE3C2;">
    <tr><td style="background:#F2C94C; padding:18px 24px; font-size:20px; font-weight:bold;">LukApp</td></tr>
    <tr><td style="padding:24px;">
      <p style="margin:0 0 12px; font-size:16px;">Hola, {{ $name }}:</p>
      <p style="margin:0 0 18px; font-size:15px; line-height:1.5;">Usa este código para {{ $action }}:</p>
      <p style="margin:0 0 18px; text-align:center;">
        <span style="display:inline-block; padding:14px 22px; background:#FBF3D3; border-radius:12px; font-size:32px; font-weight:bold; letter-spacing:8px; font-family:'Courier New', monospace;">{{ $code }}</span>
      </p>
      <p style="margin:0 0 8px; font-size:14px; color:#6E6553;">El código vence en {{ $minutes }} minutos y solo se puede usar una vez.</p>
      <p style="margin:0; font-size:14px; color:#6E6553;"><strong>¿No fuiste tú?</strong> Ignora este correo: sin el código nadie puede continuar. Te recomendamos cambiar tu contraseña.</p>
    </td></tr>
    <tr><td style="padding:14px 24px; background:#FBF6E9; font-size:12px; color:#8A7F66;">LukApp nunca te pedirá este código por teléfono ni por chat.</td></tr>
  </table>
</body>
</html>
