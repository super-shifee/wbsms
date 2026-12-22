<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\LecturerAvailability;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AvailabilityController extends Controller
{
    public function index(Request $request): View
    {
        $availability = LecturerAvailability::query()
            ->where('lecturer_id', $request->user()->id)
            ->orderBy('weekday')
            ->orderBy('start_time')
            ->get();

        return view('lecturer.availability.index', compact('availability'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'weekday' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        if (! in_array($request->user()->role, [User::ROLE_INSTRUCTOR, User::ROLE_DEPARTMENT_HEAD], true)) {
            abort(403);
        }

        LecturerAvailability::create([
            ...$validated,
            'lecturer_id' => $request->user()->id,
            'status' => 'pending',
        ]);

        return back()->with('status', 'Availability submitted for administrator review.');
    }
}
