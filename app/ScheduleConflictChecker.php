<?php

namespace App;

use App\Models\ScheduleEntry;
use Illuminate\Support\Collection;

class ScheduleConflictChecker
{
    public function findConflicts(array $attributes, ?int $ignoreId = null): Collection
    {
        $reservedStatuses = ['draft', 'validated', 'published', 'change_requested'];
        $startTime = substr((string) $attributes['start_time'], 0, 5).':00';
        $endTime = substr((string) $attributes['end_time'], 0, 5).':00';

        $query = ScheduleEntry::query()
            ->where('semester_id', $attributes['semester_id'])
            ->whereIn('status', $reservedStatuses)
            ->where(function ($query) use ($startTime, $endTime): void {
                $query->where('start_time', '<', $endTime)
                    ->where('end_time', '>', $startTime);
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
