<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Tu agenda de mañana</title>
</head>

<body style="font-family: Arial, sans-serif; background-color: #f5f0e8; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; padding: 30px; border-radius: 10px;">
        <h1 style="color: #4d5630;">Hola, {{ $psychologist->first_name }}</h1>
        <p style="color: #44443e; font-size: 16px;">Esta es tu agenda de sesiones para mañana:</p>
        <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
            <thead>
                <tr style="background: #eaf0d8; color: #4d5630;">
                    <th style="padding: 10px; text-align: left; border: 1px solid #d4e0b8;">Hora</th>
                    <th style="padding: 10px; text-align: left; border: 1px solid #d4e0b8;">Estudiante</th>
                    <th style="padding: 10px; text-align: left; border: 1px solid #d4e0b8;">Motivo</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($appointments as $appointment)
                    <tr>
                        <td style="padding: 10px; border: 1px solid #d4e0b8;">{{ $appointment->time_start }}</td>
                        <td style="padding: 10px; border: 1px solid #d4e0b8;">
                            {{ $appointment->student->user->first_name }} {{ $appointment->student->user->last_name }}
                        </td>
                        <td style="padding: 10px; border: 1px solid #d4e0b8;">{{ $appointment->reason ?? 'N/A' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p style="color: #9e9e93; font-size: 13px; margin-top: 30px;">Correo automático de Kanvu.</p>
    </div>
</body>

</html>
