<?php

namespace App\Services;

use App\Models\Course;
use App\Models\LecturerAvailability;
use App\Models\Room;
use App\Models\ScheduleEntry;
use App\Models\Section;
use App\Models\User;
use App\ScheduleConflictChecker;
use Illuminate\Support\Collection;

class ScheduleMatcher
{
    public function __construct(private readonly ScheduleConflictChecker $conflicts) {}

    public function assignedActiveLecturers(Course $course): Collection
    {
        return $course->instructors()
            ->where('users.role', User::ROLE_INSTRUCTOR)
            ->where('users.is_active', true)
            ->where('users.department_id', $course->department_id)
            ->orderBy('users.name')
            ->get();
    }

    public function availableLecturers(Course $course, int $weekday, string $startTime, string $endTime): Collection
    {
        return $this->assignedActiveLecturers($course)
            ->filter(fn (User $lecturer): bool => LecturerAvailability::query()
                ->where('lecturer_id', $lecturer->id)
                ->where('weekday', $weekday)
                ->where('status', 'approved')
                ->where('start_time', '<=', substr($startTime, 0, 5).':00')
                ->where('end_time', '>=', substr($endTime, 0, 5).':00')
                ->exists())
            ->values();
    }

    public function suitableRooms(Section $section): Collection
    {
        return Room::query()
            ->where('is_active', true)
            ->where('capacity', '>=', $section->capacity)
            ->orderBy('capacity')
            ->orderBy('name')
            ->get();
    }

    public function isConflictFree(array $candidate, ?int $ignoreScheduleId = null): bool
    {
        return $this->conflicts->findConflicts($candidate, $ignoreScheduleId)->isEmpty();
    }

    public function courseAlreadyScheduled(Course $course, Section $section, int $semesterId, ?int $ignoreScheduleId = null): bool
    {
        return ScheduleEntry::query()
            ->where('semester_id', $semesterId)
            ->where('course_id', $course->id)
            ->where('section_id', $section->id)
            ->whereIn('status', ['draft', 'validated', 'published', 'change_requested'])
            ->when($ignoreScheduleId, fn ($query) => $query->whereKeyNot($ignoreScheduleId))
            ->exists();
    }

    public function findAlternative(
        Course $course,
        Section $section,
        int $semesterId,
        int $preferredWeekday,
        int $durationMinutes,
        ?int $ignoreScheduleId = null,
    ): ?array {
        $weekdays = array_values(array_unique([$preferredWeekday, 1, 2, 3, 4, 5, 6, 7]));
        $dayStart = strtotime('08:00');
        $dayEnd = strtotime('17:00');

        foreach ($weekdays as $weekday) {
            for ($slotStart = $dayStart; $slotStart + ($durationMinutes * 60) <= $dayEnd; $slotStart += 30 * 60) {
                $start = date('H:i', $slotStart);
                $end = date('H:i', $slotStart + ($durationMinutes * 60));
                $lecturers = $this->availableLecturers($course, $weekday, $start, $end);

                foreach ($lecturers as $lecturer) {
                    foreach ($this->suitableRooms($section) as $room) {
                        $candidate = [
                            'semester_id' => $semesterId,
                            'course_id' => $course->id,
                            'section_id' => $section->id,
                            'room_id' => $room->id,
                            'instructor_id' => $lecturer->id,
                            'invigilator_id' => null,
                            'type' => 'class',
                            'weekday' => $weekday,
                            'exam_date' => null,
                            'start_time' => $start,
                            'end_time' => $end,
                        ];

                        if ($this->isConflictFree($candidate, $ignoreScheduleId)) {
                            return [
                                'weekday' => $weekday,
                                'start_time' => $start,
                                'end_time' => $end,
                                'instructor_id' => $lecturer->id,
                                'instructor_name' => $lecturer->name,
                                'room_id' => $room->id,
                                'room_name' => $room->name,
                            ];
                        }
                    }
                }
            }
        }

        return null;
    }
}
