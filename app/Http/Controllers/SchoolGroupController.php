<?php

namespace App\Http\Controllers;

use App\Models\School_group;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SchoolGroupController extends Controller
{   
    public function store(Request $request)
    {
        $validated = $request->validate([
            'career_id' => 'required|exists:careers,id',
            'grade_id' => 'required|exists:grades,id',
            'group_id' => 'required|exists:groups,id',
            'school_year_id' => 'required|exists:school_years,id',
        ], [
            // Mensajes personalizados (opcional)
            'career_id.required' => 'Debes seleccionar una carrera.',
            'grade_id.required' => 'Debes seleccionar un grado.',
            'group_id.required' => 'Debes seleccionar un grupo.',
            'school_year_id.required' => 'Debes seleccionar una generación.',
        ]);

        // Validación manual de duplicado (más control sobre el mensaje)
        $exists = School_group::where('career_id', $validated['career_id'])
            ->where('grade_id', $validated['grade_id'])
            ->where('group_id', $validated['group_id'])
            ->where('school_year_id', $validated['school_year_id'])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Este grupo ya está registrado para esta carrera y generación.',
                'errors' => [
                    'duplicate' => ['Ya existe una asignación con estos mismos datos.']
                ]
            ], 422); // 422 Unprocessable Entity
        }

        $assignment = School_group::create([
            'career_id' => $validated['career_id'],
            'grade_id' => $validated['grade_id'],
            'group_id' => $validated['group_id'],
            'school_year_id' => $validated['school_year_id'],
            'enable' => 1,
        ]);

        return response()->json($assignment->load(['career', 'grade', 'group', 'schoolYear']), 201);
    }
}
