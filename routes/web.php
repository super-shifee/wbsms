<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\AvailabilityController as AdminAvailabilityController;
use App\Http\Controllers\Admin\ChangeRequestController as AdminChangeRequestController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\ScheduleGenerationController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Lecturer\AnnouncementController as LecturerAnnouncementController;
use App\Http\Controllers\Lecturer\AvailabilityController as LecturerAvailabilityController;
use App\Http\Controllers\Lecturer\ChangeRequestController as LecturerChangeRequestController;
use App\Http\Controllers\Lecturer\ScheduleController as LecturerScheduleController;
use App\Http\Controllers\Student\NotificationController as StudentNotificationController;
use App\Http\Controllers\Student\ScheduleController as StudentScheduleController;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\ChangeRequest;
use App\Models\Course;
use App\Models\Department;
use App\Models\LecturerAvailability;
use App\Models\Room;
use App\Models\ScheduleEntry;
use App\Models\Section;
use App\Models\User;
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
                'sectionCount' => Section::count(),
                'activeSectionCount' => Section::where('is_active', true)->count(),
                'academicYearCount' => AcademicYear::count(),
                'activeAcademicYearCount' => AcademicYear::where('is_active', true)->count(),
                'roomCount' => Room::count(),
                'activeRoomCount' => Room::where('is_active', true)->count(),
                'courseCount' => Course::count(),
                'activeCourseCount' => Course::where('is_active', true)->count(),
            ]);
        })
            ->middleware('role:administrator')
            ->name('administrator');
        Route::view('/department-head', 'dashboard.department-head')
            ->middleware('role:department_head')
            ->name('department-head');
        Route::get('/instructor', function () {
            $lecturerId = request()->user()->id;
            $activeAcademicYearId = AcademicYear::query()->where('is_active', true)->orderByDesc('start_date')->value('id');
            $schedules = ScheduleEntry::query()
                ->where('instructor_id', $lecturerId)
                ->where('type', 'class')
                ->where('status', 'published')
                ->when($activeAcademicYearId, fn ($query) => $query->whereHas('semester', fn ($semester) => $semester->where('academic_year_id', $activeAcademicYearId)))
                ->with(['course', 'room', 'section.department', 'semester.academicYear'])
                ->orderBy('weekday')->orderBy('start_time')->get();

            return view('dashboard.instructor', [
                'publishedScheduleCount' => $schedules->count(),
                'schedules' => $schedules,
                'pendingAvailabilityCount' => LecturerAvailability::where('lecturer_id', $lecturerId)->where('status', 'pending')->count(),
                'pendingChangeRequestCount' => ChangeRequest::where('requested_by', $lecturerId)->where('status', 'pending')->count(),
            ]);
        })
            ->middleware('role:instructor')
            ->name('instructor');
        Route::get('/student', function () {
            $student = request()->user();
            $activeAcademicYearId = AcademicYear::query()->where('is_active', true)->orderByDesc('start_date')->value('id');
            $schedules = ScheduleEntry::query()
                ->where('section_id', $student->section_id)
                ->where('type', 'class')
                ->where('status', 'published')
                ->when($activeAcademicYearId, fn ($query) => $query->whereHas('semester', fn ($semester) => $semester->where('academic_year_id', $activeAcademicYearId)))
                ->with(['course', 'room', 'instructor', 'section.department', 'semester.academicYear'])
                ->orderBy('weekday')->orderBy('start_time')->get();

            return view('dashboard.student', [
                'publishedScheduleCount' => $schedules->count(),
                'schedules' => $schedules,
                'unreadNotificationCount' => $student->unreadNotifications()->count(),
            ]);
        })
            ->middleware('role:student')
            ->name('student');

        Route::middleware('role:administrator')->prefix('administrator')->name('administrator.')->group(function () {
            Route::resource('users', UserController::class)->except(['show', 'destroy']);
            Route::patch('users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
            Route::patch('users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
            Route::patch('users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');

            Route::resource('academic-years', AcademicYearController::class)->except(['show', 'destroy']);
            Route::patch('academic-years/{academicYear}/activate', [AcademicYearController::class, 'activate'])->name('academic-years.activate');
            Route::patch('academic-years/{academicYear}/deactivate', [AcademicYearController::class, 'deactivate'])->name('academic-years.deactivate');
            Route::resource('semesters', SemesterController::class)->except(['show']);

            Route::resource('departments', DepartmentController::class)->except(['show', 'destroy']);
            Route::resource('sections', SectionController::class)->except(['show', 'destroy']);
            Route::patch('sections/{section}/activate', [SectionController::class, 'activate'])->name('sections.activate');
            Route::patch('sections/{section}/deactivate', [SectionController::class, 'deactivate'])->name('sections.deactivate');

            Route::resource('rooms', RoomController::class)->except(['show', 'destroy']);
            Route::patch('rooms/{room}/activate', [RoomController::class, 'activate'])->name('rooms.activate');
            Route::patch('rooms/{room}/deactivate', [RoomController::class, 'deactivate'])->name('rooms.deactivate');

            Route::get('courses/instructors', [CourseController::class, 'instructors'])->name('courses.instructors');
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
            Route::patch('schedules/{schedule}/cancel', [ScheduleController::class, 'cancel'])->name('schedules.cancel');

            Route::get('announcements', [AdminAnnouncementController::class, 'index'])->name('announcements.index');
            Route::get('announcements/create', [AdminAnnouncementController::class, 'create'])->name('announcements.create');
            Route::post('announcements', [AdminAnnouncementController::class, 'store'])->name('announcements.store');
            Route::patch('announcements/{announcement}/archive', [AdminAnnouncementController::class, 'archive'])->name('announcements.archive');

            Route::get('change-requests', [AdminChangeRequestController::class, 'index'])->name('change-requests.index');
            Route::patch('change-requests/{changeRequest}/approve', [AdminChangeRequestController::class, 'approve'])->name('change-requests.approve');
            Route::patch('change-requests/{changeRequest}/reject', [AdminChangeRequestController::class, 'reject'])->name('change-requests.reject');

            Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        });
        Route::middleware('role:instructor')->prefix('instructor')->name('instructor.')->group(function () {
            Route::get('schedules', [LecturerScheduleController::class, 'index'])->name('schedules.index');
            Route::get('schedules/{schedule}/announcements/create', [LecturerAnnouncementController::class, 'create'])->name('schedules.announcements.create');
            Route::post('schedules/{schedule}/announcements', [LecturerAnnouncementController::class, 'store'])->name('schedules.announcements.store');
            Route::get('availability', [LecturerAvailabilityController::class, 'index'])->name('availability.index');
            Route::post('availability', [LecturerAvailabilityController::class, 'store'])->name('availability.store');
            Route::get('change-requests', [LecturerChangeRequestController::class, 'index'])->name('change-requests.index');
            Route::post('change-requests', [LecturerChangeRequestController::class, 'store'])->name('change-requests.store');
        });

        Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
            Route::get('schedule', [StudentScheduleController::class, 'index'])->name('schedule.index');
            Route::get('notifications', [StudentNotificationController::class, 'index'])->name('notifications.index');
            Route::patch('notifications/read-all', [StudentNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
            Route::patch('notifications/{notification}/read', [StudentNotificationController::class, 'markAsRead'])->name('notifications.read');
            Route::get('announcements', function () {
                $section = Section::find(request()->user()->section_id);
                $announcements = Announcement::query()
                    ->with(['course', 'section', 'creator'])
                    ->where('status', 'published')
                    ->orderByDesc('published_at')
                    ->get()
                    ->filter(function (Announcement $announcement) use ($section): bool {
                        $audience = $announcement->audience;

                        if (is_array($audience)) {
                            if ($audience['all'] ?? false) {
                                return true;
                            }

                            if (! $section) {
                                return false;
                            }

                            $departmentIds = array_map('intval', $audience['department_ids'] ?? []);
                            $studentYears = array_map('intval', $audience['student_years'] ?? []);
                            $sectionIds = array_map('intval', $audience['section_ids'] ?? []);

                            if ($departmentIds === [] && $studentYears === [] && $sectionIds === []) {
                                return false;
                            }

                            if ($departmentIds !== [] && ! in_array((int) $section->department_id, $departmentIds, true)) {
                                return false;
                            }

                            if ($studentYears !== [] && ! in_array((int) $section->year_of_study, $studentYears, true)) {
                                return false;
                            }

                            if ($sectionIds !== [] && ! in_array((int) $section->id, $sectionIds, true)) {
                                return false;
                            }

                            return true;
                        }

                        return $announcement->department_id === null
                            || ($section !== null && (int) $announcement->department_id === (int) $section->department_id);
                    })
                    ->values();

                return view('student.announcements.index', compact('announcements'));
            })->name('announcements.index');
        });
    });
});
