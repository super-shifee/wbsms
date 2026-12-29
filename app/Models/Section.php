<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['department_id', 'name', 'year_of_study', 'capacity', 'is_active'])]
class Section extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'year_of_study' => 'integer', 'capacity' => 'integer'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class)->where('role', User::ROLE_STUDENT);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ScheduleEntry::class);
    }
}
