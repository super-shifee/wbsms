<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChangeRequest;
use App\Models\LecturerAvailability;
use App\Models\ScheduleStatusHistory;
use App\Notifications\ScheduleChangeDecisionNotification;
use App\ScheduleConflictChecker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChangeRequestController extends Controller
{
    public function index(Request $request): View
    {
        $requests = ChangeRequest::query()
            ->with(['scheduleEntry.course', 'scheduleEntry.room', 'scheduleEntry.section', 'requester', 'reviewer'])
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.change-requests.index', compact('requests'));
    }

    public function approve(Request $request, ChangeRequest $changeRequest, ScheduleConflictChecker $conflicts): RedirectResponse
    {
        $validated = $request->validate(['review_note' => ['nullable', 'string', 'max:1000']]);

        if ($changeRequest->status !== 'pending') {
            return back()->withErrors(['request' => 'Only pending change requests can be reviewed.']);
        }

        $schedule = $changeRequest->scheduleEntry;
        $changes = $changeRequest->requested_changes ?? [];
        $candidate = $schedule->only(['semester_id', 'course_id', 'section_id', 'room_id', 'instructor_id', 'invigilator_id', 'type', 'weekday', 'exam_date', 'start_time', 'end_time']);

        foreach (['weekday', 'start_time', 'end_time', 'room_id'] as $field) {
            if (! empty($changes[$field])) {
                $candidate[$field] = $changes[$field];
            }
        }

        $conflictingEntries = $conflicts->findConflicts($candidate, $schedule->id);
        if ($conflictingEntries->isNotEmpty()) {
            return back()->withErrors(['conflict' => 'The requested changes conflict with a lecturer, classroom, or student section and were not approved.']);
        }

        $approvedAvailability = LecturerAvailability::where('lecturer_id', $schedule->instructor_id)
            ->where('weekday', $candidate['weekday'])
            ->where('status', 'approved')
            ->where('start_time', '<=', $candidate['start_time'])
            ->where('end_time', '>=', $candidate['end_time'])
            ->exists();
        if (! $approvedAvailability) {
            return back()->withErrors(['availability' => 'The requested day and time are not covered by the lecturer approved availability.']);
        }

        $schedule->update([
            ...array_intersect_key($candidate, array_flip(['weekday', 'start_time', 'end_time', 'room_id'])),
            'status' => 'draft',
            'published_by' => null,
            'published_at' => null,
        ]);

        $changeRequest->update([
            'status' => 'approved',
            'reviewed_by' => $request->user()->id,
            'review_note' => $validated['review_note'] ?? null,
            'reviewed_at' => now(),
        ]);

        ScheduleStatusHistory::create([
            'schedule_entry_id' => $schedule->id,
            'changed_by' => $request->user()->id,
            'from_status' => 'change_requested',
            'to_status' => 'draft',
            'note' => 'Approved schedule change request.',
        ]);

        $changeRequest->requester->notify(new ScheduleChangeDecisionNotification('approved', $validated['review_note'] ?? null, $schedule->id));

        return back()->with('status', 'Change request approved and the schedule returned to draft.');
    }

    public function reject(Request $request, ChangeRequest $changeRequest): RedirectResponse
    {
        $validated = $request->validate(['review_note' => ['nullable', 'string', 'max:1000']]);

        $changeRequest->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'review_note' => $validated['review_note'] ?? null,
            'reviewed_at' => now(),
        ]);

        $changeRequest->scheduleEntry()->update(['status' => 'published']);

        $changeRequest->requester->notify(new ScheduleChangeDecisionNotification('rejected', $validated['review_note'] ?? null, $changeRequest->schedule_entry_id));

        return back()->with('status', 'Change request rejected; the published schedule remains unchanged.');
    }
}
