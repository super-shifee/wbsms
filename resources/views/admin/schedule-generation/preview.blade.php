@extends('layouts.app')

@section('title', 'Schedule Generation Preview · '.config('app.name'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h3 mb-0">Schedule Generation Preview</h1>
        <a class="btn btn-outline-primary" href="{{ route('dashboard.administrator.schedule-generation.create') }}">Regenerate</a>
    </div>

    @include('admin.partials.status')
    @include('admin.partials.errors')

    <div class="row g-3 mb-3">
        <div class="col-md-4 col-xl-2"><div class="card border-0"><div class="card-body"><span class="text-secondary">Required</span><div class="h3 mb-0">{{ $preview['total_courses'] }}</div></div></div></div>
        <div class="col-md-4 col-xl-2"><div class="card border-0"><div class="card-body"><span class="text-secondary">Scheduled</span><div class="h3 mb-0 text-success">{{ count($preview['scheduled']) }}</div></div></div></div>
        <div class="col-md-4 col-xl-2"><div class="card border-0"><div class="card-body"><span class="text-secondary">Unscheduled</span><div class="h3 mb-0 text-danger">{{ count($preview['unscheduled']) }}</div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Department/Year</th><th>Section</th><th>Course</th><th>Lecturer</th><th>Classroom</th><th>Day/Time</th><th>Status</th></tr></thead>
                <tbody>
                    @php $days=[1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday']; @endphp
                    @forelse($preview['scheduled'] as $index=>$candidate)
                        <tr>
                            <td>{{ $candidate['department'] }}<div class="small text-secondary">Year {{ $candidate['student_year'] }}</div></td>
                            <td>{{ $candidate['section_name'] }}</td>
                            <td><strong>{{ $candidate['course_code'] }}</strong><div class="small text-secondary">{{ $candidate['course_title'] }}</div></td>
                            <td>{{ $candidate['lecturer_name'] }}</td>
                            <td>{{ $candidate['room_name'] }}</td>
                            <td>{{ $days[$candidate['weekday']] }}<div class="small text-secondary">{{ $candidate['start_time'] }}–{{ $candidate['end_time'] }}</div></td>
                            <td>
                                <span class="badge text-bg-success">{{ $candidate['validation_status'] }}</span>
                                <details class="mt-2">
                                    <summary class="small">Edit assignment</summary>
                                    <form class="mt-2" method="POST" action="{{ route('dashboard.administrator.schedule-generation.preview.update', $index) }}">
                                        @csrf @method('PATCH')
                                        <div class="mb-2"><label class="form-label small" for="lecturer-{{ $index }}">Lecturer</label><select id="lecturer-{{ $index }}" class="form-select form-select-sm" name="instructor_id" required><option value="">Select lecturer</option>@foreach($lecturers as $lecturer)<option value="{{ $lecturer->id }}" @selected((int) $lecturer->id === (int) $candidate['instructor_id'])>{{ $lecturer->name }}</option>@endforeach</select></div>
                                        <div class="mb-2"><label class="form-label small" for="room-{{ $index }}">Classroom</label><select id="room-{{ $index }}" class="form-select form-select-sm" name="room_id" required><option value="">Select classroom</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((int) $room->id === (int) $candidate['room_id'])>{{ $room->name }} ({{ $room->capacity }})</option>@endforeach</select></div>
                                        <div class="mb-2"><label class="form-label small" for="weekday-{{ $index }}">Day</label><select id="weekday-{{ $index }}" class="form-select form-select-sm" name="weekday" required>@foreach([1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'] as $number=>$day)<option value="{{ $number }}" @selected((int) $number === (int) $candidate['weekday'])>{{ $day }}</option>@endforeach</select></div>
                                        <div class="row g-1 mb-2"><div class="col"><input class="form-control form-control-sm" name="start_time" type="time" value="{{ $candidate['start_time'] }}" required></div><div class="col"><input class="form-control form-control-sm" name="end_time" type="time" value="{{ $candidate['end_time'] }}" required></div></div>
                                        <button class="btn btn-sm btn-primary" type="submit">Apply</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-4">No courses could be scheduled without conflicts.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if(count($preview['unscheduled']))
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body p-4">
                <h2 class="h5 section-title mb-3">Unscheduled Courses</h2>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Section</th><th>Course</th><th>Reason</th></tr></thead>
                        <tbody>
                            @foreach($preview['unscheduled'] as $item)
                                <tr><td>{{ $item['section_name'] }} — Year {{ $item['student_year'] }}</td><td>{{ $item['course_code'] }} — {{ $item['course_title'] }}</td><td class="text-danger">{{ $item['reason'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <div class="d-flex flex-wrap gap-2">
        <form method="POST" action="{{ route('dashboard.administrator.schedule-generation.draft') }}">@csrf<button class="btn btn-primary" type="submit" @disabled(empty($preview['scheduled']))>Save Draft</button></form>
        <form method="POST" action="{{ route('dashboard.administrator.schedule-generation.publish') }}">@csrf<button class="btn btn-success" type="submit" @disabled(count($preview['unscheduled'])>0 || empty($preview['scheduled']))>Publish</button></form>
        <form method="POST" action="{{ route('dashboard.administrator.schedule-generation.preview.discard') }}">@csrf @method('DELETE')<button class="btn btn-outline-danger" type="submit">Discard Draft</button></form>
    </div>
@endsection
