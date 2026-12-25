<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\ScheduleEntry;
use App\Services\ScheduleCommunication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function create(Request $request, ScheduleEntry $schedule): View
    {
        $this->ensureAssignedPublishedSchedule($request, $schedule);

        $schedule->load(['course', 'room', 'section']);

        return view('lecturer.announcements.create', compact('schedule'));
    }

    public function store(
        Request $request,
        ScheduleEntry $schedule,
        ScheduleCommunication $communication,
    ): RedirectResponse {
        $this->ensureAssignedPublishedSchedule($request, $schedule);

        $validated = $request->validate([
            'category' => ['required', Rule::in(['lecturer_notice', 'class_cancellation', 'temporary_change'])],
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $communication->notifySchedule(
            $schedule,
            $request->user(),
            $validated['category'],
            $validated['title'],
            $validated['body'],
        );

        return redirect()->route('dashboard.instructor.schedules.index')
            ->with('status', 'Schedule notice sent to the students in this published section.');
    }

    private function ensureAssignedPublishedSchedule(Request $request, ScheduleEntry $schedule): void
    {
        abort_unless(
            $schedule->instructor_id === $request->user()->id
                && $schedule->status === 'published'
                && $schedule->type === 'class',
            404,
        );
    }
}
