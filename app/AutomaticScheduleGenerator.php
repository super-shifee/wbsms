<?php

namespace App;

use App\Models\Course;
use App\Models\Section;
use App\Services\ScheduleMatcher;

class AutomaticScheduleGenerator
{
    public function __construct(private readonly ScheduleMatcher $matcher) {}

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
            ->whereHas('offerings', fn ($offering) => $offering
                ->where('semester_id', $config['semester_id'])
                ->when(! empty($config['student_years']), fn ($query) => $query->whereIn('year_of_study', $config['student_years']))
                ->where('is_active', true))
            ->when(! empty($config['course_ids']), fn ($query) => $query->whereIn('id', $config['course_ids']))
            ->where('is_active', true)
            ->with(['offerings' => fn ($query) => $query->where('semester_id', $config['semester_id'])->where('is_active', true)])
            ->orderBy('title')
            ->get();

        $preferredDays = ! empty($config['preferred_weekdays'])
            ? array_map('intval', $config['preferred_weekdays'])
            : [1, 2, 3, 4, 5];

        $rangeStart = $config['start_time'] ?: '08:00';
        $rangeEnd = $config['end_time'] ?: '17:00';

        $previewOccupancy = [];

        foreach ($sections as $section) {
            $sectionCourses = $courses->filter(fn (Course $course): bool => $course->offerings->contains(
                fn ($offering): bool => (int) $offering->year_of_study === (int) $section->year_of_study,
            ));

            foreach ($sectionCourses as $course) {
                if ($this->matcher->courseAlreadyScheduled($course, $section, (int) $config['semester_id'])) {
                    $unscheduled[] = $this->unscheduled(
                        $section,
                        $course,
                        'This course is already scheduled for this section and semester.',
                    );

                    continue;
                }

                $eligibleRooms = $this->matcher->suitableRooms($section)
                    ->when(! empty($config['room_id']), fn ($rooms) => $rooms->where('id', (int) $config['room_id'])->values());

                if ($eligibleRooms->isEmpty()) {
                    $unscheduled[] = $this->unscheduled(
                        $section,
                        $course,
                        'No active classroom has enough capacity for this section.',
                    );

                    continue;
                }

                $assignedLecturers = $this->matcher->assignedActiveLecturers($course)
                    ->when(! empty($config['instructor_id']), fn ($lecturers) => $lecturers->where('id', (int) $config['instructor_id'])->values());
                if ($assignedLecturers->isEmpty()) {
                    $unscheduled[] = $this->unscheduled(
                        $section,
                        $course,
                        'No eligible active lecturer is assigned to this course.',
                    );

                    continue;
                }

                $durationMinutes = max(60, min(180, (int) $course->credits * 30));
                $assigned = false;
                $lecturerAvailable = false;
                foreach ($preferredDays as $weekday) {
                    foreach ($this->timeSlots($rangeStart, $rangeEnd, $durationMinutes) as [$start, $end]) {
                        $lecturers = $this->matcher->availableLecturers($course, (int) $weekday, $start, $end)
                            ->when(! empty($config['instructor_id']), fn ($items) => $items->where('id', (int) $config['instructor_id'])->values());
                        if ($lecturers->isEmpty()) {
                            continue;
                        }
                        $lecturerAvailable = true;

                        foreach ($lecturers as $lecturer) {
                            foreach ($eligibleRooms as $room) {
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

                                if (! $this->matcher->isConflictFree($candidate) || $this->hasPreviewConflict($previewOccupancy, $candidate)) {
                                    continue;
                                }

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
                        $lecturerAvailable
                            ? 'Approved lecturers are available, but no conflict-free lecturer, room, and section slot was found.'
                            : 'No assigned active lecturer has approved availability during the requested teaching hours.',
                    );
                }
            }
        }

        return [
            'scheduled' => $scheduled,
            'unscheduled' => $unscheduled,
            'total_courses' => count($scheduled) + count($unscheduled),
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

    private function hasPreviewConflict(array $previewOccupancy, array $candidate): bool
    {
        foreach ($previewOccupancy as $entry) {
            if ((int) $entry['weekday'] !== (int) $candidate['weekday']) {
                continue;
            }
            if ($candidate['start_time'] >= $entry['end_time'] || $candidate['end_time'] <= $entry['start_time']) {
                continue;
            }
            if ((int) $entry['instructor_id'] === (int) $candidate['instructor_id']
                || (int) $entry['room_id'] === (int) $candidate['room_id']
                || (int) $entry['section_id'] === (int) $candidate['section_id']) {
                return true;
            }
        }

        return false;
    }
}
