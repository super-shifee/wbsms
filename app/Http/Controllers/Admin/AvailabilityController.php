<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LecturerAvailability;
use App\Notifications\LecturerAvailabilityDecisionNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AvailabilityController extends Controller
{
    public function index(Request $request): View
    {
        $availability = LecturerAvailability::query()
            ->with(['lecturer', 'reviewer'])
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 WHEN 'rejected' THEN 2 ELSE 3 END")
            ->orderBy('weekday')
            ->orderBy('start_time')
            ->paginate(20)
            ->withQueryString();

        return view('admin.availability.index', compact('availability'));
    }

    public function approve(Request $request, LecturerAvailability $availability): RedirectResponse
    {
        $availability->update([
            'status' => 'approved',
            'reviewed_by' => $request->user()->id,
            'review_note' => null,
            'reviewed_at' => now(),
        ]);

        $availability->lecturer->notify(new LecturerAvailabilityDecisionNotification('approved', null));

        return back()->with('status', 'Lecturer availability approved.');
    }

    public function reject(Request $request, LecturerAvailability $availability): RedirectResponse
    {
        $validated = $request->validate(['review_note' => ['nullable', 'string', 'max:500']]);

        $availability->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'review_note' => $validated['review_note'] ?? null,
            'reviewed_at' => now(),
        ]);

        $availability->lecturer->notify(new LecturerAvailabilityDecisionNotification('rejected', $validated['review_note'] ?? null));

        return back()->with('status', 'Lecturer availability rejected.');
    }
}
