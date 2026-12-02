<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Recordatorio de Cita</title>
</head>

<body style="font-family: Arial, sans-serif; background-color: #f5f0e8; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; padding: 30px; border-radius: 10px;">
        <h1 style="color: #4d5630;">¡Tu cita es en 1 hora!</h1>
        <p style="color: #44443e; font-size: 16px;">
            Hola, {{ $appointment->employee->user->first_name }}. Recuerda que tienes una sesión próximamente:
        </p>
        <ul style="color: #78786e; font-size: 15px; line-height: 1.8;">
            <li><strong>Estudiante:</strong> {{ $appointment->student->user->first_name }}
                {{ $appointment->student->user->last_name }}</li>
            <li><strong>Hora:</strong> {{ $appointment->time_start }}</li>
            <li><strong>Motivo:</strong> {{ $appointment->reason ?? 'No especificado' }}</li>
        </ul>
        <p style="color: #9e9e93; font-size: 13px; margin-top: 30px;">Correo automático de Kanvu.</p>
    </div>
</body>

</html>
