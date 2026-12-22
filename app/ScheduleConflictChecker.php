<?php

namespace App;

use App\Models\ScheduleEntry;
use Illuminate\Support\Collection;

class ScheduleConflictChecker
{
    public function findConflicts(array $attributes, ?int $ignoreId = null): Collection
    {
        $reservedStatuses = ['validated', 'published', 'change_requested'];

        $query = ScheduleEntry::query()
            ->where('semester_id', $attributes['semester_id'])
            ->whereIn('status', $reservedStatuses)
            ->where(function ($query) use ($attributes): void {
                $query->where('start_time', '<', $attributes['end_time'])
                    ->where('end_time', '>', $attributes['start_time']);
            });

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($attributes['type'] === 'class') {
            $query->where('type', 'class')
                ->where('weekday', $attributes['weekday'])
                ->where(function ($query) use ($attributes): void {
                    $query->where('room_id', $attributes['room_id'])
                        ->orWhere('section_id', $attributes['section_id'])
                        ->orWhere('instructor_id', $attributes['instructor_id']);
                });
        } else {
            $query->where('type', 'exam')
                ->where('exam_date', $attributes['exam_date'])
                ->where(function ($query) use ($attributes): void {
                    $query->where('room_id', $attributes['room_id'])
                        ->orWhere('section_id', $attributes['section_id'])
                        ->orWhere('invigilator_id', $attributes['invigilator_id']);
                });
        }

        return $query->with(['course', 'room', 'section', 'instructor', 'invigilator'])->get();
    }
}
