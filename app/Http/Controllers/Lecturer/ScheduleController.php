<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\ScheduleEntry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $schedules = ScheduleEntry::query()
            ->where('instructor_id', $request->user()->id)
            ->where('status', 'published')
            ->with(['course', 'room', 'section', 'semester.academicYear'])
            ->orderBy('weekday')
            ->orderBy('start_time')
            ->get();

        return view('lecturer.schedules.index', compact('schedules'));
    }
}
