<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['lecturer_id', 'weekday', 'start_time', 'end_time', 'status', 'reviewed_by', 'review_note', 'reviewed_at'])]
class LecturerAvailability extends Model
{
    protected $table = 'lecturer_availability';

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
