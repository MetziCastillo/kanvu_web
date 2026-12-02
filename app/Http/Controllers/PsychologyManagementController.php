<?php

namespace App\Http\Controllers;

use App\Mail\AppointmentAssignedToPsychologist;
use App\Models\PsychologyAppointment;
use App\Models\Employee_schedule;
use App\Models\DayOfWeek;
use App\Notifications\NewAppointmentNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class PsychologyManagementController extends Controller
{
    private const APPOINTMENT_DURATION = 40;



    public function accept(Request $request, $id)
    {
        $userId = Auth::id();

        $appointment = PsychologyAppointment::with(['employee.user', 'student.user', 'modality'])
            ->where('id', $id)
            ->where('employee_id', $userId)
            ->where('status_id', 2)
            ->where('enable', 1)
            ->first();

        if (! $appointment) {
            return back()->withErrors([
                'general' => 'No se encontró la cita pendiente o no tienes permiso para aceptarla.',
            ]);
        }

        $appointment->update(['status_id' => 1]);

        // ── Notificaciones ──────────────────────────────
        $this->notifyPsychologist($appointment, 'confirmada');

        return back()->with('success', 'Cita aceptada correctamente.');
    }



    public function reschedule(Request $request, $id)
    {
        $userId = Auth::id();



        $validated = $request->validate([
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'time_start'       => ['required', 'date_format:H:i'],
            'modality_id'      => ['required', 'exists:modalities,id'],
        ]);

        $appointment = PsychologyAppointment::with(['employee.user', 'student.user', 'modality'])
            ->where('id', $id)
            ->where('employee_id', $userId)
            ->where('status_id', 2)
            ->where('enable', 1)
            ->first();

        if (! $appointment) {
            return back()->withErrors([
                'general' => 'No se encontró la cita pendiente o no tienes permiso para reagendarla.',
            ]);
        }

        $newStart = Carbon::createFromFormat('Y-m-d H:i', $validated['appointment_date'] . ' ' . $validated['time_start']);
        $newEnd   = $newStart->copy()->addMinutes(self::APPOINTMENT_DURATION);

        $dayOfWeekId = $newStart->dayOfWeekIso;

        $schedule = Employee_schedule::query()
            ->where('employee_id', $userId)
            ->where('day_of_week_id', $dayOfWeekId)
            ->where('enable', 1)
            ->first();

        if (! $schedule) {
            return back()->withErrors([
                'time_start' => 'Ese día no está dentro de tus días de atención.',
            ]);
        }

        $workStart = Carbon::parse($validated['appointment_date'] . ' ' . $schedule->start_time);
        $workEnd   = Carbon::parse($validated['appointment_date'] . ' ' . $schedule->end_time);

        if ($newStart->lt($workStart) || $newEnd->gt($workEnd)) {
            return back()->withErrors([
                'time_start' => 'Esa hora está fuera de tu horario laboral.',
            ]);
        }

        if ($schedule->break_time_start && $schedule->break_time_end) {
            $breakStart = Carbon::parse($validated['appointment_date'] . ' ' . $schedule->break_time_start);
            $breakEnd   = Carbon::parse($validated['appointment_date'] . ' ' . $schedule->break_time_end);

            if ($newStart->lt($breakEnd) && $newEnd->gt($breakStart)) {
                return back()->withErrors([
                    'time_start' => 'La hora seleccionada coincide con tu horario de descanso.',
                ]);
            }
        }

        $conflict = PsychologyAppointment::query()
            ->where('employee_id', $userId)
            ->where('appointment_date', $validated['appointment_date'])
            ->where('id', '!=', $appointment->id)
            ->where('enable', 1)
            ->whereIn('status_id', [1, 2])
            ->where(function ($q) use ($newStart, $newEnd) {
                $q->where('time_start', '<', $newEnd->format('H:i:s'))
                    ->where('time_end', '>', $newStart->format('H:i:s'));
            })
            ->exists();

        if ($conflict) {
            return back()->withErrors([
                'time_start' => 'Ya existe una cita en ese horario. Elige otra hora.',
            ]);
        }

        $appointment->update([
            'appointment_date' => $validated['appointment_date'],
            'time_start'       => $newStart->format('H:i:s'),
            'time_end'         => $newEnd->format('H:i:s'),
            'modality_id'      => $validated['modality_id'],
            'status_id'        => 1,
        ]);

        // ── Notificaciones ──────────────────────────────
        $this->notifyPsychologist($appointment, 'reprogramada');

        return back()->with('success', 'Cita reagendada correctamente.');
    }

    private function notifyPsychologist(PsychologyAppointment $appointment, string $status)
    {
        $psychologistUser = $appointment->employee->user;

        // 1. Email
        $hasEmail = $psychologistUser->notificationSettings()
            ->where('setting_key', 'notif_email')
            ->where('enabled', true)
            ->exists();

        if ($hasEmail) {
            Mail::to($psychologistUser->email)
                ->send(new AppointmentAssignedToPsychologist($appointment, $status));
        }

        // 2. Notificación dentro de la plataforma (campanita)
        $hasApp = $psychologistUser->notificationSettings()
            ->where('setting_key', 'notif_app')
            ->where('enabled', true)
            ->exists();

        if ($hasApp) {
            $psychologistUser->notify(new NewAppointmentNotification($appointment, $status));
        }
    }

    public function allAppointments()
    {
        $user = Auth::user();
        $employeeId = $user->id;

        $appointments = PsychologyAppointment::with([
            'student:id,first_name,last_name',
            'student.student:id,user_id,matricula',
            'area:id,name',
            'modality:id,name',
            'status:id,name',
        ])
            ->where('enable', 1)
            ->where('employee_id', $employeeId)
            ->orderByDesc('appointment_date')
            ->orderByDesc('time_start')
            ->get()
            ->map(function ($appointment) {
                $fecha = Carbon::parse($appointment->appointment_date);

                return [
                    'id'               => $appointment->id,
                    'student_id'       => $appointment->student_id,
                    'first_name'       => $appointment->student?->first_name,
                    'last_name'        => $appointment->student?->last_name,
                    'studentName'      => trim(($appointment->student?->first_name ?? '') . ' ' . ($appointment->student?->last_name ?? '')),
                    'type'             => $appointment->area?->name ?? 'Psicología',
                    'date'             => $fecha->locale('es')->isoFormat('ddd D MMM'),
                    'matricula'        => $appointment->student?->student?->matricula,
                    'appointment_date' => $appointment->appointment_date,
                    'startTime'        => substr($appointment->time_start, 0, 5),
                    'endTime'          => substr($appointment->time_end, 0, 5),
                    'time_end'         => $appointment->time_end,
                    'modality'         => $appointment->modality?->name ?? 'Presencial',
                    'status_id'        => $appointment->status_id,
                    'status_name'      => $appointment->status?->name ?? 'Próxima',
                ];
            });

        $upcoming = $appointments->where('status_id', 1)->values();
        $history  = $appointments->whereIn('status_id', [3, 4, 5])->values();

        return Inertia::render('appointments/Agenda', [
            'upcoming' => $upcoming,
            'history'  => $history,
        ]);
    }
}
