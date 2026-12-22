<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChangeRequest;
use App\Models\Course;
use App\Models\Department;
use App\Models\LecturerAvailability;
use App\Models\Room;
use App\Models\ScheduleEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $scheduleQuery = ScheduleEntry::query()
            ->when($request->integer('department_id'), fn ($query, $departmentId) => $query->whereHas('section', fn ($section) => $section->where('department_id', $departmentId)))
            ->when($request->date('from'), fn ($query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($request->date('to'), fn ($query, $to) => $query->whereDate('created_at', '<=', $to));

        $totalSchedules = (clone $scheduleQuery)->count();
        $publishedSchedulesCount = (clone $scheduleQuery)->where('status', 'published')->count();
        $pendingSchedules = (clone $scheduleQuery)->whereIn('status', ['draft', 'in_conflict'])->count();
        $totalLecturers = User::whereIn('role', [User::ROLE_INSTRUCTOR, User::ROLE_DEPARTMENT_HEAD])->where('is_active', true)->count();
        $totalCourses = Course::where('is_active', true)->count();

        $classroomUtilization = (clone $scheduleQuery)
            ->where('status', 'published')
            ->selectRaw('room_id, COUNT(*) as total')
            ->groupBy('room_id')
            ->pluck('total', 'room_id');
        $rooms = Room::whereKey(array_keys($classroomUtilization->all()))->get()->keyBy('id');

        $departmentCounts = (clone $scheduleQuery)
            ->with('section.department')
            ->get()
            ->groupBy(fn (ScheduleEntry $schedule) => $schedule->section?->department_id)
            ->map->count();

        $dayCounts = (clone $scheduleQuery)
            ->where('type', 'class')
            ->selectRaw('weekday, COUNT(*) as total')
            ->groupBy('weekday')
            ->pluck('total', 'weekday');

        $lecturerSchedules = (clone $scheduleQuery)
            ->where('type', 'class')
            ->whereIn('status', ['published', 'validated', 'change_requested'])
            ->with(['instructor', 'course', 'section', 'room'])
            ->orderBy('weekday')
            ->orderBy('start_time')
            ->get();

        $departments = Department::orderBy('name')->get();
        $pendingAvailability = LecturerAvailability::where('status', 'pending')->count();
        $pendingChangeRequests = ChangeRequest::where('status', 'pending')->count();

        return view('admin.reports.index', compact(
            'totalSchedules',
            'publishedSchedulesCount',
            'pendingSchedules',
            'totalLecturers',
            'totalCourses',
            'classroomUtilization',
            'rooms',
            'departmentCounts',
            'dayCounts',
            'lecturerSchedules',
            'departments',
            'pendingAvailability',
            'pendingChangeRequests',
        ));
    }
}
