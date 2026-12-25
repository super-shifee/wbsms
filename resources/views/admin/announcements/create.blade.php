@extends('layouts.app')

@section('title', 'New Schedule Announcement · '.config('app.name'))

@section('content')
    <div class="mb-3">
        <a href="{{ route('dashboard.administrator.announcements.index') }}" class="small text-decoration-none">← Schedule Announcements</a>
        <h1 class="h3 mt-2 mb-0">New Schedule Announcement</h1>
    </div>
    @include('admin.partials.errors')

    <form method="post" action="{{ route('dashboard.administrator.announcements.store') }}" class="card border-0">
        @csrf
        <div class="card-body p-4">
            <div class="mb-3">
                <label for="title" class="form-label">Title</label>
                <input id="title" name="title" value="{{ old('title') }}" maxlength="180" required class="form-control">
            </div>
            <div class="mb-4">
                <label for="body" class="form-label">Schedule notice</label>
                <textarea id="body" name="body" rows="5" maxlength="5000" required class="form-control" aria-describedby="body-help">{{ old('body') }}</textarea>
                <div id="body-help" class="form-text">Use this for timetable publications, classroom changes, cancellations, or other schedule information.</div>
            </div>

            <fieldset class="mb-3">
                <legend class="fs-6">Recipients</legend>
                <div class="form-check">
                    <input id="audience-all" name="audience_type" type="radio" value="all" class="form-check-input" @checked(old('audience_type', 'all') === 'all')>
                    <label for="audience-all" class="form-check-label">All active students</label>
                </div>
                <div class="form-check">
                    <input id="audience-selected" name="audience_type" type="radio" value="selected" class="form-check-input" @checked(old('audience_type') === 'selected')>
                    <label for="audience-selected" class="form-check-label">Selected student groups</label>
                </div>
                <div class="form-text">When multiple filters are selected, students must match every selected filter.</div>
            </fieldset>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="department_ids" class="form-label">Departments</label>
                    <select id="department_ids" name="department_ids[]" multiple class="form-select" size="5">
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" @selected(in_array((string) $department->id, (array) old('department_ids', []), true))>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="student_years" class="form-label">Student years</label>
                    <select id="student_years" name="student_years[]" multiple class="form-select" size="5">
                        @foreach($studentYears as $studentYear)
                            <option value="{{ $studentYear }}" @selected(in_array((string) $studentYear, (array) old('student_years', []), true))>Year {{ $studentYear }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label for="section_ids" class="form-label">Sections</label>
                    <select id="section_ids" name="section_ids[]" multiple class="form-select" size="6">
                        @foreach($sections as $section)
                            <option value="{{ $section->id }}" @selected(in_array((string) $section->id, (array) old('section_ids', []), true))>
                                {{ $section->department->name }} · Year {{ $section->year_of_study }} · {{ $section->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary" type="submit">Publish and notify</button>
                <a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.announcements.index') }}">Cancel</a>
            </div>
        </div>
    </form>
@endsection
