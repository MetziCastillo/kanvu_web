<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolYear extends Model
{
    protected $fillable = ['name', 'start_date', 'end_date', 'enable'];

    public function schoolGroups()
    {
        return $this->hasMany(School_group::class);
    }
}
