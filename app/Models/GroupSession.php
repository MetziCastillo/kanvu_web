<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GroupSession extends Model
{
    use HasFactory;


    protected $table = 'group_sessions';

    protected $fillable = [
        'title',
        'employee_id',
        'school_group_id',
        'status_id',
        'session_date',
        'time_start',
        'time_end',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'session_date' => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id');
    }

    public function schoolGroup()
    {
        return $this->belongsTo(School_group::class, 'school_group_id');
    }
}
