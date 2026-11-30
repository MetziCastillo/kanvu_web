<?php

namespace App\Http\Controllers;

use App\Models\MedicalAppointment;
use App\Models\Modality;
use App\Models\PsychologyAppointment;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Support\Roles;
use Carbon\Carbon;
use Psy\Command\WhereamiCommand;

class DashboardDataController extends Controller
{
    public function informationUsers()
    {
        abort_unless((int) Auth::user()->role?->id === 1, 403);
        $usersInformation = User::query()
            ->select('id', 'status_id', 'id_rol')
            ->get();


        return Inertia::render(
            'dashboard/admin_role/Dashboard',
            [
                'usersInformation' => $usersInformation
            ]
        );
    }

    public function informationBoss()
    {
        $roleId = (int) Auth::user()->id_rol;
        abort_unless(Roles::isBoss($roleId), 403);

        $visibleRoles = Roles::visibleRolesFor($roleId);

        $today  = now()->toDateString();
        $monday = now()->startOfWeek()->toDateString();
        $friday = now()->startOfWeek()->addDays(4)->toDateString();

        $employees = DB::table('employees as e')
            ->join('users as u', 'u.id', '=', 'e.user_id')
            ->leftJoin('users_status as us', 'us.id', '=', 'u.status_id')
            ->leftJoin('medical_appointments as ma', 'ma.employee_id', '=', 'e.user_id')
            ->whereIn('u.id_rol', $visibleRoles)
            ->groupBy('e.id', 'e.user_id', 'u.first_name', 'u.last_name', 'u.id_rol', 'u.status_id', 'us.name')
            ->select([
                'e.id as employee_id',
                'e.user_id',
                'u.first_name',
                'u.last_name',
                'u.id_rol',
                'u.status_id',
                'us.name as status_name',
                DB::raw('COUNT(ma.id) as total_appointments'),
                DB::raw('SUM(CASE WHEN ma.consultation_date = ? THEN 1 ELSE 0 END) as appointments_today'),
                DB::raw('SUM(CASE WHEN ma.consultation_date BETWEEN ? AND ? THEN 1 ELSE 0 END) as appointments_this_week'),
            ])
            ->addBinding([$today, $monday, $friday], 'select')
            ->get();

        $schedules = DB::table('employee_schedules')
            ->whereIn('employee_id', $employees->pluck('employee_id'))
            ->get()
            ->groupBy('employee_id');

        $employees = $employees->map(function ($emp) use ($schedules) {
            $emp->schedules              = $schedules->get($emp->employee_id, collect())->values();
            $emp->total_appointments     = (int) $emp->total_appointments;
            $emp->appointments_today     = (int) $emp->appointments_today;
            $emp->appointments_this_week = (int) $emp->appointments_this_week;
            return $emp;
        });

        return Inertia::render('dashboard/boss_departments/Dashboard', [
            'employees'  => $employees->values(),
            'department' => $roleId === Roles::MEDICAL_DEPARTMENT ? 'medical' : 'psychology',
        ]);
    }

    public function informationNurse()
    {
        abort_unless((int) Auth::user()->role?->id === 4, 403);

        $userId = Auth::id();

        $usersInformationN = MedicalAppointment::query()
            ->select('id', 'student_id', 'created_at', 'consultation_date')
            ->where('enable', 1)
            ->where('employee_id', $userId)
            ->get();

        return Inertia::render('dashboard/nurse_role/Dashboard', [
            'medicalAppointments' => $this->dateMedicals(),
            'usersInformationN' => $usersInformationN
        ]);
    }

    public function informationPsychologist()
    {
        abort_unless((int) Auth::user()->role?->id === 5, 403);
        $userId = Auth::id();

        $hoy = Carbon::today()->toDateString();
        $ahora = Carbon::now()->toTimeString();

        $baseQuery = PsychologyAppointment::query()
            ->where('employee_id', $userId)
            ->with([
                'student:id,first_name,last_name',
                'status:id,name',
                'modality:id,name',
                'area:id,name'
            ])
            ->leftJoin('students', 'students.user_id', '=', 'psychology_appointments.student_id')
            ->select('psychology_appointments.*', 'students.matricula');

        $nextAppointment = (clone $baseQuery)
            ->where(function ($query) use ($hoy, $ahora) {
                $query->where(function ($q) use ($hoy, $ahora) {
                    $q->where('appointment_date', $hoy)
                        ->where('time_end', '>=', $ahora);
                })
                    ->orWhere('appointment_date', '>', $hoy);
            })
            ->whereHas('status', function ($q) {
                $q->whereNotIn('name', ['Cancelada', 'No asistió']);
            })
            ->orderBy('appointment_date', 'asc')
            ->orderBy('time_start', 'asc')
            ->first();

        $upcomingAppointments = (clone $baseQuery)
            ->where(function ($query) use ($hoy, $ahora) {
                $query->where(function ($q) use ($hoy, $ahora) {
                    $q->where('appointment_date', $hoy)
                        ->where('time_end', '>=', $ahora);
                })
                    ->orWhere('appointment_date', '>', $hoy);
            })
            ->whereHas('status', function ($q) {
                $q->whereNotIn('name', ['Cancelada', 'No asistió']);
            })
            ->orderBy('appointment_date', 'asc')
            ->orderBy('time_start', 'asc')
            ->take(5)
            ->get();

        $formatAppointment = function ($apt) {
            if (!$apt) return null;

            $fecha = Carbon::parse($apt->appointment_date);

            $horaInicio = substr($apt->time_start, 0, 5);
            $horaFin = substr($apt->time_end, 0, 5);

            return [
                'id' => $apt->id,
                'studentName' => ($apt->student->first_name ?? '') . ' ' . ($apt->student->last_name ?? ''),
                'matricula' => $apt->matricula ?? 'Sin matrícula',
                'type' => $apt->area->name ?? 'Psicología',
                'date' => $fecha->locale('es')->isoFormat('ddd D MMM'),
                'startTime' => $horaInicio,
                'endTime' => $horaFin,
                'modality' => $apt->modality->name ?? 'Presencial',
                'status' => $apt->status->name ?? 'Próxima',
                'status_id' => $apt->status_id,
                'attendance' => false,
            ];
        };

        $appointmentDetails = PsychologyAppointment::query()
            ->leftJoin('users', 'users.id', '=', 'psychology_appointments.student_id')
            ->leftJoin('students', 'students.user_id', '=', 'psychology_appointments.student_id')
            ->leftJoin('modalities', 'modalities.id', '=', 'psychology_appointments.modality_id')
            ->leftJoin('areas', 'areas.id', '=', 'psychology_appointments.area_id')
            ->leftJoin('statuses', 'statuses.id', '=', 'psychology_appointments.status_id')
            ->where('psychology_appointments.employee_id', $userId)
            ->where('psychology_appointments.status_id', 1)
            ->where(function ($query) use ($hoy, $ahora) {
                $query->where(function ($q) use ($hoy, $ahora) {
                    $q->where('psychology_appointments.appointment_date', $hoy)
                        ->where('psychology_appointments.time_end', '>=', $ahora);
                })
                    ->orWhere('psychology_appointments.appointment_date', '>', $hoy);
            })
            ->orderBy('psychology_appointments.appointment_date', 'asc')
            ->orderBy('psychology_appointments.time_start', 'asc')
            ->take(3)
            ->get([
                'psychology_appointments.id',
                'users.first_name',
                'users.last_name',
                'students.matricula',
                'areas.name as area_name',
                'psychology_appointments.appointment_date',
                'psychology_appointments.time_start',
                'psychology_appointments.time_end',
                'modalities.name as modality_name',
                'psychology_appointments.status_id',
                'statuses.name as status_name',
            ])
            ->map(function ($row) {
                $fecha = Carbon::parse($row->appointment_date);

                return [
                    'id'           => $row->id,
                    'studentName'  => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')),
                    'matricula'    => $row->matricula ?? 'Sin matrícula',
                    'type'         => $row->area_name ?? 'Psicología',
                    'date'         => $fecha->locale('es')->isoFormat('ddd D MMM'),
                    'rawDate'      => $row->appointment_date,
                    'startTime'    => substr($row->time_start, 0, 5),
                    'endTime'      => substr($row->time_end, 0, 5),
                    'modality'     => $row->modality_name ?? 'Presencial',
                    'status'       => $row->status_name ?? 'Próxima',
                    'status_id'    => $row->status_id,
                ];
            });

        $modalities = Modality::query()->select('id', 'name')->where('enable', 1)->get();

        $usersInformationP = PsychologyAppointment::query()
            ->select('id', 'student_id', 'status_id', 'appointment_date', 'time_start')
            ->where('employee_id', $userId)
            ->get();

        return Inertia::render('dashboard/psychologist_role/Dashboard', [
            'usersInformationP'      => $usersInformationP,
            'psychologyAppointments' => $this->psyAppointmentsPending(),
            'nextAppointment'        => $formatAppointment($nextAppointment),
            'upcomingAppointments'   => $upcomingAppointments->map($formatAppointment),
            'modalities'             => $modalities,
            'appointmentDetails'     => $appointmentDetails,
        ]);
    }
    public function dateMedicals()
    {

        $userId = Auth::id();

        $medicalAppointments = DB::table('medical_appointments AS ma')
            ->leftJoin('users AS u', 'u.id', '=', 'ma.student_id')
            ->leftJoin('students AS s', 's.user_id', '=', 'u.id')
            ->leftJoin('student_group_assignments AS sga', 'sga.student_id', '=', 's.id')
            ->leftJoin('school_groups AS sc', 'sc.id', '=', 'sga.school_group_id')
            ->leftJoin('grades AS gd', 'gd.id', '=', 'sc.grade_id')
            ->leftJoin('groups AS gs', 'gs.id', '=', 'sc.group_id')
            ->leftJoin('careers AS cr', 'cr.id', '=', 'sc.career_id')
            ->where('ma.enable', 1)
            ->where('ma.employee_id', $userId)
            ->select(
                'ma.id',
                'u.first_name',
                'u.last_name',
                'cr.name AS career_name',
                'gd.name AS grade_name',
                'gs.name AS group_name',
                'ma.consultation_date',
                'ma.time_start',
                'ma.time_end',
                'ma.reason'
            )
            ->orderBy('ma.id', 'DESC')
            ->get();

        return $medicalAppointments;
    }

    public function psyAppointmentsPending()
    {
        $userId = Auth::id();

        $psychologyAppointments = DB::table('psychology_appointments as pa')
            ->leftJoin('users as u', 'u.id', '=', 'pa.student_id')
            ->leftJoin('statuses as s', 's.id', '=', 'pa.status_id')
            ->leftJoin('students as stdent', 'stdent.user_id', '=', 'pa.student_id')
            ->leftJoin('areas as a', 'a.id', '=', 'pa.area_id')
            ->leftJoin('modalities as m', 'm.id', '=', 'pa.modality_id')
            ->where('pa.status_id', 2)
            ->Where('pa.enable', 1)
            ->where('pa.employee_id', $userId)
            ->select(
                'pa.id as appointment_id',
                'u.first_name',
                'u.last_name',
                'pa.status_id',
                's.name as status_name',
                'pa.reason',
                'pa.appointment_date',
                'pa.time_start',
                'pa.time_end',
                'pa.modality_id',
                'm.name as modality_name',
                'u.email',
            )


            ->orderBy('pa.appointment_date', 'desc')
            ->orderBy('pa.time_start', 'asc')
            ->get();

        return $psychologyAppointments;
    }
}
