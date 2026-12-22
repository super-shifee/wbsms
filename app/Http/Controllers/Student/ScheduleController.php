<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ScheduleEntry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $student = $request->user();

        $schedules = ScheduleEntry::query()
            ->where('section_id', $student->section_id)
            ->where('status', 'published')
            ->with(['course', 'room', 'instructor', 'semester.academicYear'])
            ->orderBy('weekday')
            ->orderBy('start_time')
            ->get();

        return view('student.schedules.index', compact('schedules'));
    }
}
