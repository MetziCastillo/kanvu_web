<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Career extends Model
{
    protected $fillable = ['name', 'enable'];

    public function schoolGroups()
    {
        return $this->hasMany(School_group::class);
    }
}
