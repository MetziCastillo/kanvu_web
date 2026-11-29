<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PsychologyAppointment;
use App\Models\Employee_schedule;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\CarbonImmutable;

class MobileAppointmentController extends Controller
{
    private const APPOINTMENT_DURATION = 40;
    private const AREA_PSYCHOLOGY = 1;
    private const STATUS_UPCOMING = 1;
    private const STATUS_PENDING = 2;
    private const STATUS_CANCELLED = 3;

    // Consultar únicamente las citas del estudiante autenticado.
    public function index(Request $request)
    {
        $appointments = PsychologyAppointment::query()
            ->where('student_id', $request->user()->id)
            ->where('enable', 1)
            ->whereNull('deleted_at')
            ->select([
                'id', 'employee_id', 'area_id', 'modality_id', 'status_id',
                'appointment_date', 'time_start', 'time_end', 'reason',
            ])
            ->with([
                'modality:id,name', 'status:id,name',
                'employee:id,first_name,last_name', 'area:id,name',
            ])
            ->orderBy('appointment_date', 'desc')
            ->orderBy('time_start', 'desc')
            ->get();

        return response()->json(['appointments' => $appointments]);
    }

    // Consultar horarios disponibles para una fecha.
    public function availability(Request $request)
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $slots = $this->availableSlots(
            $validated['date'], $request->user()->id
        );

        return response()->json([
            'date' => $validated['date'],
            'duration' => self::APPOINTMENT_DURATION,
            'slots' => array_values($slots),
        ]);
    }

    // Calcular disponibilidad a partir de los horarios de MySQL.
    private function availableSlots(string $date, int $studentId): array
    {
        $day = CarbonImmutable::parse($date)->dayOfWeekIso;

        $schedules = Employee_schedule::query()
            ->join('users', 'users.id', '=', 'employee_schedules.employee_id')
            ->where('users.id_rol', Roles::PSYCHOLOGIST)
            ->where('users.enable', 1)
            ->where('employee_schedules.day_of_week_id', $day)
            ->where('employee_schedules.enable', 1)
            ->select('employee_schedules.*')
            ->orderBy('employee_schedules.employee_id')
            ->get();

        $appointments = PsychologyAppointment::query()
            ->where('appointment_date', $date)
            ->where('enable', 1)
            ->whereNull('deleted_at')
            ->whereIn('status_id', [self::STATUS_UPCOMING, self::STATUS_PENDING])
            ->get(['student_id', 'employee_id', 'time_start', 'time_end']);

        $slots = [];

        foreach ($schedules as $schedule) {
            $workStart = CarbonImmutable::parse($date . ' ' . $schedule->start_time);
            $workEnd = CarbonImmutable::parse($date . ' ' . $schedule->end_time);
            $breakStart = $schedule->break_time_start
                ? CarbonImmutable::parse($date . ' ' . $schedule->break_time_start)
                : null;
            $breakEnd = $schedule->break_time_end
                ? CarbonImmutable::parse($date . ' ' . $schedule->break_time_end)
                : null;

            $start = $workStart;

            while ($start->addMinutes(self::APPOINTMENT_DURATION)->lte($workEnd)) {
                $end = $start->addMinutes(self::APPOINTMENT_DURATION);

                if ($start->lte(now())) {
                    $start = $end;
                    continue;
                }

                if ($breakStart && $breakEnd && $breakEnd->gt($breakStart)
                    && $start->lt($breakEnd) && $end->gt($breakStart)) {
                    $start = $breakEnd;
                    continue;
                }

                $conflict = $appointments->contains(function ($appointment) use (
                    $schedule, $studentId, $start, $end
                ) {
                    $sameEmployee = $appointment->employee_id == $schedule->employee_id;
                    $sameStudent = $appointment->student_id == $studentId;

                    return ($sameEmployee || $sameStudent)
                        && $appointment->time_start < $end->format('H:i:s')
                        && $appointment->time_end > $start->format('H:i:s');
                });

                if (!$conflict) {
                    $key = $start->format('H:i');
                    if (!isset($slots[$key])) {
                        $slots[$key] = [
                            'time_start' => $key,
                            'time_end' => $end->format('H:i'),
                            'employee_id' => $schedule->employee_id,
                        ];
                    }
                }

                $start = $end;
            }
        }

        ksort($slots);
        return $slots;
    }

    // Registrar una solicitud de cita psicológica.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time_start' => ['required', 'date_format:H:i'],
            'modality_id' => ['required', 'integer', Rule::exists('modalities', 'id')->where('enable', 1)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $studentId = $request->user()->id;

        return DB::transaction(function () use ($validated, $studentId) {
            DB::table('users')->where('id', $studentId)->lockForUpdate()->first();

            // Serializar reservas de esta API. La web debe usar un bloqueo
            // compatible para garantizar protección también entre plataformas.
            DB::table('users')
                ->where('id_rol', Roles::PSYCHOLOGIST)
                ->where('enable', 1)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $slots = $this->availableSlots($validated['appointment_date'], $studentId);
            $slot = $slots[$validated['time_start']] ?? null;

            if (!$slot) {
                return response()->json([
                    'message' => 'El horario seleccionado ya no está disponible.',
                ], 409);
            }

            $reason = trim($validated['reason'] ?? '');

            $appointment = PsychologyAppointment::create([
                'student_id' => $studentId,
                'employee_id' => $slot['employee_id'],
                'area_id' => self::AREA_PSYCHOLOGY,
                'modality_id' => $validated['modality_id'],
                'status_id' => self::STATUS_PENDING,
                'appointment_date' => $validated['appointment_date'],
                'time_start' => $slot['time_start'],
                'time_end' => $slot['time_end'],
                'reason' => $reason !== '' ? $reason : 'Sin comentarios',
            ]);

            return response()->json([
                'message' => 'Solicitud registrada correctamente.',
                'appointment' => $appointment->load([
                    'modality:id,name', 'status:id,name',
                    'employee:id,first_name,last_name', 'area:id,name',
                ]),
            ], 201);
        }, 3);
    }

    // Cancelar únicamente citas futuras del estudiante autenticado.
    public function cancel(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $appointment = PsychologyAppointment::query()
                ->where('id', $id)
                ->where('student_id', $request->user()->id)
                ->where('enable', 1)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if (!$appointment) {
                return response()->json(['message' => 'Cita no encontrada.'], 404);
            }

            if (!in_array((int) $appointment->status_id, [
                self::STATUS_UPCOMING, self::STATUS_PENDING,
            ], true)) {
                return response()->json(['message' => 'Esta cita no puede cancelarse.'], 409);
            }

            $start = CarbonImmutable::parse(
                $appointment->appointment_date . ' ' . $appointment->time_start
            );

            if ($start->lte(now())) {
                return response()->json(['message' => 'No puedes cancelar una cita pasada.'], 409);
            }

            $appointment->update(['status_id' => self::STATUS_CANCELLED]);

            return response()->json(['message' => 'Cita cancelada correctamente.']);
        });
    }
}
