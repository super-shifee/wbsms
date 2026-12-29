@extends('layouts.app')

@section('title', 'Student dashboard · '.config('app.name'))

@section('content')
    <div class="mb-4">
        <p class="page-heading fw-semibold mb-1">Student</p>
        <h1 class="h3 mb-0">Welcome, {{ auth()->user()->name }}</h1>
    </div>
    <div class="row g-3">
        <div class="col-md-4"><a class="card border-0 text-decoration-none h-100" href="{{ route('dashboard.student.schedule.index') }}"><div class="card-body p-4"><span class="text-secondary">Published classes</span><div class="h2 mb-0 text-dark mt-2">{{ $publishedScheduleCount }}</div></div></a></div>
        <div class="col-md-4"><a class="card border-0 text-decoration-none h-100" href="{{ route('dashboard.student.notifications.index') }}"><div class="card-body p-4"><span class="text-secondary">Unread notifications</span><div class="h2 mb-0 text-dark mt-2">{{ $unreadNotificationCount }}</div></div></a></div>
        <div class="col-md-4"><a class="card border-0 text-decoration-none h-100" href="{{ route('dashboard.student.announcements.index') }}"><div class="card-body p-4"><span class="text-secondary">Announcements</span><div class="h5 mb-0 text-primary mt-3">View schedule notices</div></div></a></div>
    </div>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h2 class="h5 mb-0">Published timetable</h2>
            <a class="btn btn-sm btn-outline-primary" href="{{ route('dashboard.student.schedule.index') }}">Full schedule</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Course</th><th>Lecturer</th><th>Department / Section</th><th>Year</th><th>Academic period</th><th>Day and time</th><th>Classroom</th><th>Status</th></tr></thead>
                <tbody>
                    @php $days = [1=>'Monday', 2=>'Tuesday', 3=>'Wednesday', 4=>'Thursday', 5=>'Friday', 6=>'Saturday', 7=>'Sunday']; @endphp
                    @forelse($schedules as $schedule)
                        <tr>
                            <td><strong>{{ $schedule->course?->code }}</strong><div class="small text-secondary">{{ $schedule->course?->title }}</div></td>
                            <td>{{ $schedule->instructor?->name ?? 'â€”' }}</td>
                            <td>{{ $schedule->section?->department?->name }} / {{ $schedule->section?->name }}</td>
                            <td>Year {{ $schedule->section?->year_of_study }}</td>
                            <td>{{ $schedule->semester?->name }}<div class="small text-secondary">{{ $schedule->semester?->academicYear?->label }}</div></td>
                            <td>{{ $days[$schedule->weekday] ?? 'â€”' }}<div class="small text-secondary">{{ substr((string) $schedule->start_time, 0, 5) }}â€“{{ substr((string) $schedule->end_time, 0, 5) }}</div></td>
                            <td>{{ $schedule->room?->name }}</td>
                            <td><span class="badge text-bg-success">Published</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-secondary py-4">No published timetable entries for your current academic year and section.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
