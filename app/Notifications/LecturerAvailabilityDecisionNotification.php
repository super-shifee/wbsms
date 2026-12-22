<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LecturerAvailabilityDecisionNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $status,
        public ?string $reviewNote,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'availability_decision',
            'status' => $this->status,
            'message' => "Your availability submission was {$this->status}.".
                ($this->reviewNote ? ' Note: '.$this->reviewNote : ''),
        ];
    }
}
