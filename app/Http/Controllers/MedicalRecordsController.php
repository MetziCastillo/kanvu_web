<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Carbon\Carbon;

class MedicalRecordsController extends Controller
{
    public function index()
    {
        $records = DB::table('medical_appointments as ma')
            // 1. Unimos el Estudiante (Buscando por ID o por User ID, por si las dudas)
            ->leftJoin('students as s', function ($join) {
                $join->on('s.id', '=', 'ma.student_id')
                    ->orOn('s.user_id', '=', 'ma.student_id');
            })

            // 2. Unimos al Usuario del Estudiante (para el nombre)
            ->leftJoin('users as u', 'u.id', '=', 's.user_id')

            // 3. Unimos al Empleado (Médico)
            ->leftJoin('employees as e', 'e.id', '=', 'ma.employee_id')

            // 4. Unimos al Usuario del Médico
            ->leftJoin('users as doc', 'doc.id', '=', 'e.user_id')

            // 5. Carrera (usando la asignación más reciente si hay varias)
            ->leftJoin('student_group_assignments as sga', function ($join) {
                $join->on('sga.student_id', '=', 's.id')
                    ->whereRaw('sga.id = (SELECT MAX(id) FROM student_group_assignments WHERE student_id = s.id)');
            })
            ->leftJoin('school_groups as sg', 'sg.id', '=', 'sga.school_group_id')
            ->leftJoin('careers as c', 'c.id', '=', 'sg.career_id')

            ->where('ma.enable', 1)
            ->orderBy('ma.consultation_date', 'desc')
            ->orderBy('ma.time_start', 'desc')

            ->select(
                'ma.id',
                'ma.employee_id as doctorId',
                'ma.reason',
                'ma.consultation_date as date',
                'ma.time_start as time',
                's.matricula',
                'c.name as career_name',
                DB::raw("CONCAT(u.first_name, ' ', u.last_name) as student_name"),
                DB::raw("CONCAT(doc.first_name, ' ', doc.last_name) as doctor_name")
            )
            ->get();

        $formattedRecords = $records->map(function ($record) {
            $date = $record->date ? Carbon::parse($record->date) : null;
            $time = $record->time ? Carbon::parse($record->time) : null;

            return [
                'id' => $record->id,
                'doctorId' => $record->doctorId,
                'studentName' => trim($record->student_name) ?: 'Estudiante no registrado',
                'matricula' => $record->matricula ?? 'Sin matrícula',
                'career' => $record->career_name ?? 'Sin carrera asignada',
                'doctorName' => trim($record->doctor_name) ?: 'Médico no registrado',
                'reason' => $record->reason ?? 'Sin motivo registrado',
                'date' => $date ? $date->translatedFormat('d M Y') : 'Fecha no registrada',
                'time' => $time ? $time->format('H:i') : '--:--',
            ];
        });

        return Inertia::render('medical/Records', [
            'records' => $formattedRecords,
            'detailRoute' => '/medical-staff-detail',
        ]);
    }
}
