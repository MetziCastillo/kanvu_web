<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'user_id',
    'nomina',
    'department_id',
])]
class Employee extends Model
{
    protected $table = 'employees';
    
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
    public function employee_schedule()
    {
        return $this->belongsTo(Employee_schedule::class);
    }
}
