<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['semester_id', 'course_id', 'section_id', 'room_id', 'instructor_id', 'invigilator_id', 'created_by', 'published_by', 'type', 'status', 'weekday', 'exam_date', 'start_time', 'end_time', 'published_at'])]
class ScheduleEntry extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'exam_date' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function invigilator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invigilator_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ScheduleStatusHistory::class);
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(ChangeRequest::class);
    }
}
