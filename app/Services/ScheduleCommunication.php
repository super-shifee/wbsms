<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\ScheduleEntry;
use App\Models\User;
use App\Notifications\ScheduleAnnouncementNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ScheduleCommunication
{
    public function createAndNotify(array $attributes, Builder $students): Announcement
    {
        return DB::transaction(function () use ($attributes, $students): Announcement {
            $announcement = Announcement::create($attributes);
            $announcement->loadMissing([
                'creator',
                'scheduleEntry.course',
                'scheduleEntry.section',
                'scheduleEntry.room',
            ]);

            $students->chunkById(200, function ($recipients) use ($announcement): void {
                foreach ($recipients as $recipient) {
                    $recipient->notify(new ScheduleAnnouncementNotification($announcement));
                }
            });

            return $announcement;
        });
    }

    public function notifySchedule(
        ScheduleEntry $schedule,
        User $author,
        string $category,
        string $title,
        string $body,
        ?array $sectionIds = null,
    ): Announcement {
        $schedule->loadMissing(['course', 'section.department', 'room']);
        $sectionIds = array_values(array_unique($sectionIds ?? [$schedule->section_id]));

        $announcement = $this->createAndNotify([
            'department_id' => $schedule->section->department_id,
            'created_by' => $author->id,
            'title' => $title,
            'body' => $body,
            'category' => $category,
            'audience' => [
                'all' => false,
                'department_ids' => [],
                'student_years' => [],
                'section_ids' => $sectionIds,
            ],
            'schedule_entry_id' => $schedule->id,
            'course_id' => $schedule->course_id,
            'section_id' => $schedule->section_id,
            'status' => 'published',
            'published_at' => now(),
        ], User::query()
            ->where('role', User::ROLE_STUDENT)
            ->where('is_active', true)
            ->whereIn('section_id', $sectionIds));

        $schedule->loadMissing(['instructor', 'invigilator']);
        $staffMember = $schedule->type === 'exam' ? $schedule->invigilator : $schedule->instructor;
        if ($staffMember?->is_active) {
            $staffMember->notify(new ScheduleAnnouncementNotification($announcement));
        }

        return $announcement;
    }
}
