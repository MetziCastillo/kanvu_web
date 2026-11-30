<?php

namespace App\Http\Controllers;

use App\Models\Career;
use App\Models\Employee;
use App\Models\Employee_schedule;
use App\Models\School_group;
use App\Models\User;
use App\Models\GroupSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class GroupSessionsController extends Controller
{
    public function index()
    {
        $psychologist = User::query()
            ->select('id', 'first_name', 'last_name')
            ->where('id_rol', 5)
            ->where('enable', 1)
            ->where('status_id', 1)
            ->get();

        $careers = Career::query()
            ->select('id', 'name')
            ->where('enable', true)
            ->get();

        $groupSessions = GroupSession::query()
            ->with([
                'employee:id,first_name,last_name',
                'status:id,name',
                'schoolGroup.group:id,name',
                'schoolGroup.career:id,name',
                'schoolGroup.grade:id,name',
            ])
            ->orderByDesc('session_date')
            ->get()
            ->map(fn($gs) => [
                'id'           => $gs->id,
                'title'        => $gs->title,
                'notes'        => $gs->notes,
                'employee_id'  => $gs->employee_id,
                'first_name'   => $gs->employee?->first_name,
                'last_name'    => $gs->employee?->last_name,
                'status_id'    => $gs->status_id,
                'status_name'  => $gs->status?->name,
                'session_date' => $gs->session_date?->toDateString(),
                'time_start'   => $gs->time_start,
                'time_end'     => $gs->time_end,
                'grade_name'   => $gs->schoolGroup?->grade?->name,
                'group_name'   => $gs->schoolGroup?->group?->name,
                'career_name'  => $gs->schoolGroup?->career?->name,
            ]);



        return Inertia::render('sessions/Sessions_dashboard', [
            'psychologistInformation' => $psychologist,
            'careers' => $careers,
            'groupSessions' => $groupSessions
        ]);
    }

    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'psychologist_id' => 'required|exists:users,id',
            'school_group_id' => 'required|exists:school_groups,id',
            'session_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'time_end' => 'required|date_format:H:i|after:start_time',
            'notes' => 'nullable|string',
        ], [
            'title.required' => 'El nombre de la sesión es obligatorio.',
            'psychologist_id.required' => 'Debes seleccionar un psicólogo.',
            'school_group_id.required' => 'Debes seleccionar un grado y grupo.',
            'session_date.after_or_equal' => 'La fecha no puede ser en el pasado.',
            'time_end.after' => 'La hora de término debe ser posterior a la de inicio.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        $employeeRecord = \App\Models\Employee::where('user_id', $data['psychologist_id'])->first();
        $employeeIdForSchedule = $employeeRecord ? $employeeRecord->id : $data['psychologist_id'];

        $dayOfWeek = Carbon::parse($data['session_date'])->dayOfWeekIso;

        $schedule = Employee_schedule::where('employee_id', $employeeIdForSchedule)
            ->where('day_of_week_id', $dayOfWeek)
            ->where('enable', 1)
            ->where('start_time', '<=', $data['start_time'])
            ->where('end_time', '>=', $data['time_end'])
            ->first();

        if (!$schedule) {
            return back()->withErrors([
                'start_time' => 'El psicólogo no tiene horario laboral en este día o el horario de la sesión se sale de su turno.',
            ])->withInput();
        }

        $overlap = GroupSession::where('employee_id', $data['psychologist_id'])
            ->where('session_date', $data['session_date'])
            ->where('time_start', '<', $data['time_end'])
            ->where('time_end', '>', $data['start_time'])
            ->exists();

        if ($overlap) {
            return back()->withErrors([
                'start_time' => 'El psicólogo ya tiene otra sesión programada en este horario.',
            ])->withInput();
        }

        GroupSession::create([
            'title' => $data['title'],
            'employee_id' => $data['psychologist_id'],
            'school_group_id' => $data['school_group_id'],
            'status_id' => 1,
            'session_date' => $data['session_date'],
            'time_start' => $data['start_time'],
            'time_end' => $data['time_end'],
            'notes' => $data['notes'] ?? null,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('boss.sessions')->with('success', 'Sesión grupal programada correctamente.');
    }

    public function cancel(GroupSession $groupSession)
    {

        if ($groupSession->status_id !== 1) {
            return back()->withErrors([
                'cancel' => 'Esta sesión ya no se puede cancelar.',
            ]);
        }

        $groupSession->update(['status_id' => 3]);

        return back()->with('success', 'Sesión grupal cancelada correctamente.');
    }
}
