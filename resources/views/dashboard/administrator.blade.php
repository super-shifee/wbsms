@extends('layouts.app')

@section('title', 'Administrator dashboard · '.config('app.name'))

@section('content')
    <div class="mb-4">
        <p class="page-heading fw-semibold mb-1">Administrator</p>
        <h1 class="h3 mb-0">Welcome, {{ auth()->user()->name }}</h1>
    </div>

    <div class="row g-3">
        <div class="col-md-6 col-xl-4">
            <a class="card border-0 text-decoration-none h-100" href="{{ route('dashboard.administrator.users.index') }}">
                <div class="card-body p-4">
                    <span class="text-secondary">Users</span>
                    <div class="d-flex align-items-end justify-content-between mt-2">
                        <strong class="h2 mb-0 text-dark">{{ $userCount }}</strong>
                        <span class="badge text-bg-success">{{ $activeUserCount }} active</span>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-6 col-xl-4">
            <a class="card border-0 text-decoration-none h-100" href="{{ route('dashboard.administrator.departments.index') }}">
                <div class="card-body p-4">
                    <span class="text-secondary">Departments</span>
                    <div class="d-flex align-items-end justify-content-between mt-2">
                        <strong class="h2 mb-0 text-dark">{{ $departmentCount }}</strong>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-6 col-xl-4">
            <a class="card border-0 text-decoration-none h-100" href="{{ route('dashboard.administrator.academic-years.index') }}">
                <div class="card-body p-4"><span class="text-secondary">Academic years</span><div class="d-flex align-items-end justify-content-between mt-2"><strong class="h2 mb-0 text-dark">{{ $academicYearCount }}</strong><span class="badge text-bg-success">{{ $activeAcademicYearCount }} active</span></div></div>
            </a>
        </div>
        <div class="col-md-6 col-xl-4">
            <a class="card border-0 text-decoration-none h-100" href="{{ route('dashboard.administrator.sections.index') }}">
                <div class="card-body p-4"><span class="text-secondary">Sections</span><div class="d-flex align-items-end justify-content-between mt-2"><strong class="h2 mb-0 text-dark">{{ $sectionCount }}</strong><span class="badge text-bg-success">{{ $activeSectionCount }} active</span></div></div>
            </a>
        </div>
        <div class="col-md-6 col-xl-4">
            <a class="card border-0 text-decoration-none h-100" href="{{ route('dashboard.administrator.courses.index') }}">
                <div class="card-body p-4"><span class="text-secondary">Courses</span><div class="d-flex align-items-end justify-content-between mt-2"><strong class="h2 mb-0 text-dark">{{ $courseCount }}</strong><span class="badge text-bg-success">{{ $activeCourseCount }} active</span></div></div>
            </a>
        </div>
        <div class="col-md-6 col-xl-4">
            <a class="card border-0 text-decoration-none h-100" href="{{ route('dashboard.administrator.rooms.index') }}">
                <div class="card-body p-4">
                    <span class="text-secondary">Rooms</span>
                    <div class="d-flex align-items-end justify-content-between mt-2">
                        <strong class="h2 mb-0 text-dark">{{ $roomCount }}</strong>
                        <span class="badge text-bg-success">{{ $activeRoomCount }} active</span>
                    </div>
                </div>
            </a>
        </div>
    </div>
@endsection
