<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'user_id',
    'matricula',
    'birthday',
    'number_phone',
    'number_phone_emergency',
])]


class Student extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // RELACIÓN CON LA TABLA INTERMEDIA
    public function groupAssignments()
    {
        // Asumiendo que tu modelo se llama Student_group_assignment
        return $this->hasMany(Student_group_assignment::class, 'student_id');
    }
}
