<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name', 'description'])]
class Department extends Model
{
    public function users()
    {
        return $this->hasMany(User::class);
    }
}
