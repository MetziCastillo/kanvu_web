<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Career;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CareerController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('careers', 'name'), // <-- Evita duplicados
            ],
        ], [
            'name.unique' => 'Esta carrera ya está registrada.',
        ]);

        $career = Career::create([
            'name' => $validated['name'],
            'enable' => 1,
        ]);

        return response()->json($career, 201);
    }

    public function update(Request $request, Career $career)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50'
        ]);

        $career->update([
            'name' => $validated['name']
        ]);

        return response()->json($career);
    }
}
