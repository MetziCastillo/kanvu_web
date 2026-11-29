<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="referrer" content="no-referrer">

    <title>Recuperar contraseña | Kanvu</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #F4F5F0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }

        .card {
            background: white;
            padding: 32px;
            border-radius: 18px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 4px 20px #0000000D;
        }

        h1 {
            color: #596838;
            text-align: center;
            font-size: 32px;
            margin-top: 0;
        }

        h2 {
            color: #222222;
            font-size: 21px;
            text-align: center;
        }

        p {
            color: #666666;
            line-height: 1.5;
        }

        label {
            display: block;
            font-size: 14px;
            font-weight: bold;
            margin-top: 18px;
            color: #333333;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #DDDDDD;
            border-radius: 8px;
            margin-top: 8px;
            font-size: 14px;
        }

        button {
            width: 100%;
            background: #65763D;
            color: white;
            border: none;
            border-radius: 10px;
            padding: 14px;
            margin-top: 24px;
            font-size: 15px;
            cursor: pointer;
        }

        .error {
            background: #F9E2DF;
            color: #B84A39;
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
        }

        .success {
            background: #E8EFE0;
            color: #596838;
            padding: 16px;
            border-radius: 10px;
            text-align: center;
        }
    </style>
</head>

<body>

    <div class="card">

        <h1>Kanvu</h1>

        @if (!empty($success))

            <h2>Contraseña actualizada</h2>

            <div class="success">
                Tu contraseña se ha restablecido correctamente.
            </div>

            <p>
                Ya puedes regresar a la aplicación móvil
                e iniciar sesión con tu nueva contraseña.
            </p>

        @else

            <h2>Restablecer contraseña</h2>

            <p>
                Introduce una nueva contraseña para recuperar
                el acceso a tu cuenta.
            </p>

            @if ($errors->any())
                <div class="error">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST"
                  action="{{ route('password.update', [], false) }}">

                @csrf

                <input type="hidden"
                       name="token"
                       value="{{ $token }}">

                <label>Correo electrónico</label>

                <input type="email"
                       name="email"
                       value="{{ $email }}"
                       readonly
                       required>

                <label>Nueva contraseña</label>

                <input type="password"
                       name="password"
                       minlength="8"
                       maxlength="72"
                       autocomplete="new-password"
                       required>

                <label>Confirmar contraseña</label>

                <input type="password"
                       name="password_confirmation"
                       minlength="8"
                       maxlength="72"
                       autocomplete="new-password"
                       required>

                <button type="submit">
                    Restablecer contraseña
                </button>

            </form>

        @endif

    </div>

</body>
</html>