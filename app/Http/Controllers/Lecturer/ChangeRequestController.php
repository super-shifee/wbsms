<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\ChangeRequest;
use App\Models\ScheduleEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChangeRequestController extends Controller
{
    public function index(Request $request): View
    {
        $requests = ChangeRequest::query()
            ->where('requested_by', $request->user()->id)
            ->with(['scheduleEntry.course', 'scheduleEntry.room', 'reviewer'])
            ->latest()
            ->get();

        $schedules = ScheduleEntry::query()
            ->where('instructor_id', $request->user()->id)
            ->where('status', 'published')
            ->with(['course', 'room', 'section'])
            ->orderBy('weekday')
            ->orderBy('start_time')
            ->get();

        return view('lecturer.change-requests.index', compact('requests', 'schedules'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'schedule_entry_id' => ['required', 'integer', 'exists:schedule_entries,id'],
            'reason' => ['required', 'string', 'max:2000'],
            'weekday' => ['nullable', 'integer', 'between:1,7'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'requested_changes' => ['nullable', 'string', 'max:2000'],
        ]);

        $schedule = ScheduleEntry::whereKey($validated['schedule_entry_id'])
            ->where('instructor_id', $request->user()->id)
            ->where('status', 'published')
            ->first();

        if (! $schedule) {
            throw ValidationException::withMessages(['schedule_entry_id' => 'Select a published teaching schedule assigned to you.']);
        }

        $pendingExists = ChangeRequest::where('schedule_entry_id', $schedule->id)
            ->where('status', 'pending')
            ->exists();

        if ($pendingExists) {
            throw ValidationException::withMessages(['schedule_entry_id' => 'A pending change request already exists for this schedule.']);
        }

        ChangeRequest::create([
            'schedule_entry_id' => $schedule->id,
            'requested_by' => $request->user()->id,
            'reason' => $validated['reason'],
            'requested_changes' => [
                'weekday' => $validated['weekday'] ?? null,
                'start_time' => $validated['start_time'] ?? null,
                'end_time' => $validated['end_time'] ?? null,
                'room_id' => $validated['room_id'] ?? null,
                'note' => $validated['requested_changes'] ?? null,
            ],
            'status' => 'pending',
        ]);

        $schedule->update(['status' => 'change_requested']);

        return back()->with('status', 'Change request submitted for administrator review.');
    }
}
