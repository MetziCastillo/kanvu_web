<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Recuperación de contraseña</title>
</head>

<body style="font-family: Arial, sans-serif; background: #f5f5f4; padding: 40px;">
    <div style="max-width: 480px; margin: auto; background: white; border-radius: 16px; padding: 32px;">
        <h2 style="color: #3d4a1c;">Recupera tu acceso a Kanvu</h2>
        <p>Usa el siguiente código para restablecer tu contraseña:</p>
        <div
            style="background: #eef1e6; border-radius: 12px; padding: 24px; text-align: center; font-size: 32px; font-weight: bold; letter-spacing: 8px; color: #3d4a1c;">
            {{ $code }}
        </div>
        <p style="color: #78716c; font-size: 13px; margin-top: 24px;">
            Este código expira en 10 minutos. Si no solicitaste este cambio, ignora este correo.
        </p>
    </div>
</body>

</html>