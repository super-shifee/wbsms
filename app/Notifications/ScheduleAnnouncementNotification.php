<?php

namespace App\Notifications;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ScheduleAnnouncementNotification extends Notification
{
    use Queueable;

    public function __construct(public Announcement $announcement) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $schedule = $this->announcement->scheduleEntry;

        return [
            'type' => $this->announcement->category,
            'announcement_id' => $this->announcement->id,
            'title' => $this->announcement->title,
            'message' => $this->announcement->body,
            'author' => $this->announcement->creator?->name,
            'author_role' => $this->announcement->creator?->role,
            'schedule_entry_id' => $schedule?->id,
            'course_code' => $schedule?->course?->code,
            'course_title' => $schedule?->course?->title,
            'section' => $schedule?->section?->name,
            'room' => $schedule?->room?->name,
            'weekday' => $schedule?->weekday,
            'weekday_name' => $schedule ? ([
                1 => 'Monday',
                2 => 'Tuesday',
                3 => 'Wednesday',
                4 => 'Thursday',
                5 => 'Friday',
                6 => 'Saturday',
                7 => 'Sunday',
            ][$schedule->weekday] ?? null) : null,
            'start_time' => $schedule ? substr((string) $schedule->start_time, 0, 5) : null,
            'end_time' => $schedule ? substr((string) $schedule->end_time, 0, 5) : null,
            'url' => route(match ($notifiable->role ?? null) {
                User::ROLE_INSTRUCTOR => 'dashboard.instructor',
                User::ROLE_DEPARTMENT_HEAD => 'dashboard.department-head',
                default => $schedule ? 'dashboard.student.schedule.index' : 'dashboard.student.notifications.index',
            }),
        ];
    }
}
