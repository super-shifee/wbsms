<?php

use App\Http\Controllers\Admin\AvailabilityController as AdminAvailabilityController;
use App\Http\Controllers\Admin\ChangeRequestController as AdminChangeRequestController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\ScheduleGenerationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Lecturer\AvailabilityController as LecturerAvailabilityController;
use App\Http\Controllers\Lecturer\ChangeRequestController as LecturerChangeRequestController;
use App\Http\Controllers\Lecturer\ScheduleController as LecturerScheduleController;
use App\Http\Controllers\Student\ScheduleController as StudentScheduleController;
use App\Models\ChangeRequest;
use App\Models\Department;
use App\Models\LecturerAvailability;
use App\Models\Room;
use App\Models\ScheduleEntry;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = request()->user();

    return $user
        ? redirect()->route($user->dashboardRouteName())
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', function () {
        return redirect()->route(request()->user()->dashboardRouteName());
    })->name('dashboard');

    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('/administrator', function () {
            return view('dashboard.administrator', [
                'userCount' => User::count(),
                'activeUserCount' => User::where('is_active', true)->count(),
                'departmentCount' => Department::count(),
                'roomCount' => Room::count(),
                'activeRoomCount' => Room::where('is_active', true)->count(),
            ]);
        })
            ->middleware('role:administrator')
            ->name('administrator');
        Route::view('/department-head', 'dashboard.department-head')
            ->middleware('role:department_head')
            ->name('department-head');
        Route::get('/instructor', function () {
            $lecturerId = request()->user()->id;

            return view('dashboard.instructor', [
                'publishedScheduleCount' => ScheduleEntry::where('instructor_id', $lecturerId)->where('status', 'published')->count(),
                'pendingAvailabilityCount' => LecturerAvailability::where('lecturer_id', $lecturerId)->where('status', 'pending')->count(),
                'pendingChangeRequestCount' => ChangeRequest::where('requested_by', $lecturerId)->where('status', 'pending')->count(),
            ]);
        })
            ->middleware('role:instructor')
            ->name('instructor');
        Route::get('/student', function () {
            return view('dashboard.student', [
                'publishedScheduleCount' => ScheduleEntry::where('section_id', request()->user()->section_id)->where('status', 'published')->count(),
            ]);
        })
            ->middleware('role:student')
            ->name('student');

        Route::middleware('role:administrator')->prefix('administrator')->name('administrator.')->group(function () {
            Route::resource('users', UserController::class)->except(['show', 'destroy']);
            Route::patch('users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
            Route::patch('users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
            Route::patch('users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');

            Route::resource('departments', DepartmentController::class)->except(['show', 'destroy']);

            Route::resource('rooms', RoomController::class)->except(['show', 'destroy']);
            Route::patch('rooms/{room}/activate', [RoomController::class, 'activate'])->name('rooms.activate');
            Route::patch('rooms/{room}/deactivate', [RoomController::class, 'deactivate'])->name('rooms.deactivate');

            Route::resource('courses', CourseController::class)->except(['show']);

            Route::get('availability', [AdminAvailabilityController::class, 'index'])->name('availability.index');
            Route::patch('availability/{availability}/approve', [AdminAvailabilityController::class, 'approve'])->name('availability.approve');
            Route::patch('availability/{availability}/reject', [AdminAvailabilityController::class, 'reject'])->name('availability.reject');

            Route::get('schedule-generation', [ScheduleGenerationController::class, 'create'])->name('schedule-generation.create');
            Route::post('schedule-generation/generate', [ScheduleGenerationController::class, 'generate'])->name('schedule-generation.generate');
            Route::get('schedule-generation/preview', [ScheduleGenerationController::class, 'preview'])->name('schedule-generation.preview');
            Route::patch('schedule-generation/preview/{index}', [ScheduleGenerationController::class, 'updatePreview'])->name('schedule-generation.preview.update');
            Route::delete('schedule-generation/preview', [ScheduleGenerationController::class, 'discard'])->name('schedule-generation.preview.discard');
            Route::post('schedule-generation/draft', [ScheduleGenerationController::class, 'saveDraft'])->name('schedule-generation.draft');
            Route::post('schedule-generation/publish', [ScheduleGenerationController::class, 'publish'])->name('schedule-generation.publish');

            Route::resource('schedules', ScheduleController::class);
            Route::patch('schedules/{schedule}/validate', [ScheduleController::class, 'validateScheduleEntry'])->name('schedules.validate');
            Route::patch('schedules/{schedule}/publish', [ScheduleController::class, 'publish'])->name('schedules.publish');
            Route::patch('schedules/{schedule}/unpublish', [ScheduleController::class, 'unpublish'])->name('schedules.unpublish');

            Route::get('change-requests', [AdminChangeRequestController::class, 'index'])->name('change-requests.index');
            Route::patch('change-requests/{changeRequest}/approve', [AdminChangeRequestController::class, 'approve'])->name('change-requests.approve');
            Route::patch('change-requests/{changeRequest}/reject', [AdminChangeRequestController::class, 'reject'])->name('change-requests.reject');

            Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        });
        Route::middleware('role:instructor')->prefix('instructor')->name('instructor.')->group(function () {
            Route::get('schedules', [LecturerScheduleController::class, 'index'])->name('schedules.index');
            Route::get('availability', [LecturerAvailabilityController::class, 'index'])->name('availability.index');
            Route::post('availability', [LecturerAvailabilityController::class, 'store'])->name('availability.store');
            Route::get('change-requests', [LecturerChangeRequestController::class, 'index'])->name('change-requests.index');
            Route::post('change-requests', [LecturerChangeRequestController::class, 'store'])->name('change-requests.store');
        });

        Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
            Route::get('schedule', [StudentScheduleController::class, 'index'])->name('schedule.index');
            Route::get('announcements', function () {
                $announcements = DB::table('announcements')
                    ->where('status', 'published')
                    ->where(function ($query) {
                        $query->whereNull('department_id')
                            ->orWhere('department_id', Section::find(request()->user()->section_id)?->department_id);
                    })
                    ->orderByDesc('published_at')
                    ->get();

                return view('student.announcements.index', compact('announcements'));
            })->name('announcements.index');
        });
    });
});
