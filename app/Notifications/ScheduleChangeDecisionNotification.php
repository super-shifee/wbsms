<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ScheduleChangeDecisionNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $status,
        public ?string $reviewNote,
        public int $scheduleEntryId,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'schedule_change_decision',
            'status' => $this->status,
            'schedule_entry_id' => $this->scheduleEntryId,
            'message' => "Your schedule change request was {$this->status}.".
                ($this->reviewNote ? ' Note: '.$this->reviewNote : ''),
        ];
    }
}
