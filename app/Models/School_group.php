<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class School_group extends Model
{
    protected $table = 'school_groups';
    protected $fillable = ['career_id', 'grade_id', 'group_id', 'school_year_id', 'enable'];

    public function group()
    {
        return $this->belongsTo(Group::class, 'group_id');
    }

    public function career()
    {
        return $this->belongsTo(Career::class, 'career_id');
    }

    public function grade()
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }
    public function schoolYear()
    {
        return $this->belongsTo(SchoolYear::class);
    }
}
