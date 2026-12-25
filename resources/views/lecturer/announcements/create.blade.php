@extends('layouts.app')

@section('title', 'Send Schedule Notice · '.config('app.name'))

@section('content')
    <div class="mb-3">
        <a href="{{ route('dashboard.instructor.schedules.index') }}" class="small text-decoration-none">← My Schedules</a>
        <h1 class="h3 mt-2 mb-1">Send Schedule Notice</h1>
        <p class="text-secondary mb-0">{{ $schedule->course->code }} · {{ $schedule->course->title }} · {{ $schedule->section->name }} · {{ $schedule->room->name }}</p>
    </div>
    @include('admin.partials.errors')

    <div class="alert alert-info" role="note">
        This sends a notice to the students in this published section. It does not edit or cancel the official timetable.
        Submit an official schedule change request for timetable changes.
    </div>

    <form method="post" action="{{ route('dashboard.instructor.schedules.announcements.store', $schedule) }}" class="card border-0">
        @csrf
        <div class="card-body p-4">
            <div class="mb-3">
                <label for="category" class="form-label">Notice type</label>
                <select id="category" name="category" required class="form-select">
                    <option value="lecturer_notice" @selected(old('category') === 'lecturer_notice')>Schedule notice</option>
                    <option value="temporary_change" @selected(old('category') === 'temporary_change')>Temporary class change</option>
                    <option value="class_cancellation" @selected(old('category') === 'class_cancellation')>Class cancellation notice</option>
                </select>
            </div>
            <div class="mb-3">
                <label for="title" class="form-label">Title</label>
                <input id="title" name="title" value="{{ old('title') }}" maxlength="180" required class="form-control">
            </div>
            <div class="mb-3">
                <label for="body" class="form-label">Notice details</label>
                <textarea id="body" name="body" rows="5" maxlength="5000" required class="form-control">{{ old('body') }}</textarea>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-primary" type="submit">Send to section</button>
                <a class="btn btn-outline-secondary" href="{{ route('dashboard.instructor.schedules.index') }}">Cancel</a>
            </div>
        </div>
    </form>
@endsection
