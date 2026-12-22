<?php

namespace App;

use App\Models\Course;
use App\Models\LecturerAvailability;
use App\Models\Room;
use App\Models\ScheduleEntry;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AutomaticScheduleGenerator
{
    public function generate(array $config): array
    {
        $scheduled = [];
        $unscheduled = [];

        $sections = Section::query()
            ->where('is_active', true)
            ->where('department_id', $config['department_id'])
            ->when(! empty($config['section_ids']), fn ($query) => $query->whereIn('id', $config['section_ids']))
            ->when(! empty($config['student_years']), fn ($query) => $query->whereIn('year_of_study', $config['student_years']))
            ->orderBy('year_of_study')
            ->orderBy('name')
            ->get();

        $courses = Course::query()
            ->where('department_id', $config['department_id'])
            ->where('is_active', true)
            ->orderBy('title')
            ->get();

        $rooms = Room::query()
            ->where('is_active', true)
            ->orderBy('capacity')
            ->orderBy('name')
            ->get();

        $preferredDays = ! empty($config['preferred_weekdays'])
            ? array_map('intval', $config['preferred_weekdays'])
            : [1, 2, 3, 4, 5];

        $rangeStart = $config['start_time'] ?: '08:00';
        $rangeEnd = $config['end_time'] ?: '17:00';

        $reserved = ScheduleEntry::query()
            ->where('semester_id', $config['semester_id'])
            ->whereIn('status', ['draft', 'validated', 'published', 'change_requested'])
            ->whereNull('deleted_at')
            ->get();

        $previewOccupancy = [];

        foreach ($sections as $section) {
            foreach ($courses as $course) {
                $instructorIds = DB::table('course_instructors')
                    ->where('course_id', $course->id)
                    ->pluck('instructor_id')
                    ->all();

                $lecturers = User::query()
                    ->whereIn('id', $instructorIds)
                    ->where('role', User::ROLE_INSTRUCTOR)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get();

                if ($lecturers->isEmpty()) {
                    $unscheduled[] = $this->unscheduled(
                        $section,
                        $course,
                        'No eligible active lecturer is assigned to this course.',
                    );

                    continue;
                }

                $eligibleRooms = $rooms->filter(fn (Room $room) => $room->capacity >= $section->capacity)->values();
                if ($eligibleRooms->isEmpty()) {
                    $unscheduled[] = $this->unscheduled(
                        $section,
                        $course,
                        'No active classroom has enough capacity for this section.',
                    );

                    continue;
                }

                $durationMinutes = max(60, min(180, (int) $course->credits * 30));
                $assigned = false;

                foreach ($preferredDays as $weekday) {
                    foreach ($this->timeSlots($rangeStart, $rangeEnd, $durationMinutes) as [$start, $end]) {
                        foreach ($lecturers as $lecturer) {
                            $availability = LecturerAvailability::query()
                                ->where('lecturer_id', $lecturer->id)
                                ->where('weekday', $weekday)
                                ->where('status', 'approved')
                                ->where('start_time', '<=', $start)
                                ->where('end_time', '>=', $end)
                                ->exists();

                            if (! $availability) {
                                continue;
                            }

                            foreach ($eligibleRooms as $room) {
                                if ($this->hasConflict($reserved, $previewOccupancy, $weekday, $start, $end, $lecturer->id, $room->id, $section->id)) {
                                    continue;
                                }

                                $candidate = [
                                    'semester_id' => $config['semester_id'],
                                    'course_id' => $course->id,
                                    'section_id' => $section->id,
                                    'room_id' => $room->id,
                                    'instructor_id' => $lecturer->id,
                                    'type' => 'class',
                                    'weekday' => $weekday,
                                    'start_time' => $start,
                                    'end_time' => $end,
                                    'status' => 'draft',
                                    'validation_status' => 'Valid',
                                    'department' => $section->department?->name,
                                    'student_year' => $section->year_of_study,
                                    'section_name' => $section->name,
                                    'course_code' => $course->code,
                                    'course_title' => $course->title,
                                    'lecturer_name' => $lecturer->name,
                                    'room_name' => $room->name,
                                ];

                                $scheduled[] = $candidate;
                                $previewOccupancy[] = $candidate;
                                $assigned = true;
                                break;
                            }

                            if ($assigned) {
                                break;
                            }
                        }
                        if ($assigned) {
                            break;
                        }
                    }
                    if ($assigned) {
                        break;
                    }
                }

                if (! $assigned) {
                    $unscheduled[] = $this->unscheduled(
                        $section,
                        $course,
                        'No conflict-free lecturer, classroom, and approved time slot is available.',
                    );
                }
            }
        }

        return [
            'scheduled' => $scheduled,
            'unscheduled' => $unscheduled,
            'total_courses' => count($sections) * $courses->count(),
            'detected_conflicts' => count($unscheduled),
        ];
    }

    private function unscheduled(Section $section, Course $course, string $reason): array
    {
        return [
            'section_id' => $section->id,
            'student_year' => $section->year_of_study,
            'section_name' => $section->name,
            'course_id' => $course->id,
            'course_code' => $course->code,
            'course_title' => $course->title,
            'reason' => $reason,
        ];
    }

    private function timeSlots(string $rangeStart, string $rangeEnd, int $durationMinutes): array
    {
        $slots = [];
        $start = strtotime($rangeStart);
        $end = strtotime($rangeEnd);

        for ($slotStart = $start; $slotStart + ($durationMinutes * 60) <= $end; $slotStart += 30 * 60) {
            $slots[] = [
                date('H:i', $slotStart),
                date('H:i', $slotStart + ($durationMinutes * 60)),
            ];
        }

        return $slots;
    }

    private function hasConflict($reserved, array $previewOccupancy, int $weekday, string $start, string $end, int $lecturerId, int $roomId, int $sectionId): bool
    {
        foreach ($reserved as $entry) {
            if ((int) $entry->weekday !== $weekday) {
                continue;
            }
            if ($start >= (string) $entry->end_time || $end <= (string) $entry->start_time) {
                continue;
            }
            if ((int) $entry->instructor_id === $lecturerId || (int) $entry->room_id === $roomId || (int) $entry->section_id === $sectionId) {
                return true;
            }
        }

        foreach ($previewOccupancy as $entry) {
            if ((int) $entry['weekday'] !== $weekday) {
                continue;
            }
            if ($start >= $entry['end_time'] || $end <= $entry['start_time']) {
                continue;
            }
            if ((int) $entry['instructor_id'] === $lecturerId || (int) $entry['room_id'] === $roomId || (int) $entry['section_id'] === $sectionId) {
                return true;
            }
        }

        return false;
    }
}
