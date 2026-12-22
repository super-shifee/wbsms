@extends('layouts.app')

@section('title', 'Create Schedule · '.config('app.name'))

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <h1 class="h3 mb-3">Create Schedule</h1>
            @include('admin.partials.errors')
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('dashboard.administrator.schedules.store') }}" novalidate>
                        @csrf
                        @include('admin.schedules.form', ['schedule' => null, 'departments' => $departments, 'academicYears' => $academicYears, 'semesters' => $semesters, 'sections' => $sections, 'courses' => $courses, 'lecturers' => $lecturers, 'lecturerCourseIds' => $lecturerCourseIds, 'lecturerAvailabilityMap' => $lecturerAvailabilityMap, 'rooms' => $rooms])
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
