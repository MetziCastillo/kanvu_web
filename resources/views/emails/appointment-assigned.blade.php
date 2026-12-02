<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Actualización de Cita</title>
</head>

<body style="font-family: Arial, sans-serif; background-color: #f5f0e8; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; padding: 30px; border-radius: 10px;">
        <h1 style="color: #4d5630;">Hola, {{ $appointment->employee->user->first_name }}</h1>
        <p style="color: #44443e; font-size: 16px;">
            Tu cita con el estudiante <strong>{{ $appointment->student->user->first_name }}
                {{ $appointment->student->user->last_name }}</strong> ha sido <strong>{{ $status }}</strong>.
        </p>
        <ul style="color: #78786e; font-size: 15px; line-height: 1.8;">
            <li><strong>Fecha:</strong> {{ $appointment->appointment_date }}</li>
            <li><strong>Hora:</strong> {{ $appointment->time_start }} - {{ $appointment->time_end }}</li>
            <li><strong>Motivo:</strong> {{ $appointment->reason ?? 'No especificado' }}</li>
            <li><strong>Modalidad:</strong> {{ $appointment->modality->name ?? 'N/A' }}</li>
        </ul>
        <p style="color: #9e9e93; font-size: 13px; margin-top: 30px;">Correo automático de Kanvu.</p>
    </div>
</body>

</html>
