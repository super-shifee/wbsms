@extends('layouts.app')

@section('title', 'Manage Schedules · '.config('app.name'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3"><h1 class="h3 mb-0">Manage Schedules</h1><a class="btn btn-primary" href="{{ route('dashboard.administrator.schedules.create') }}">Create Schedule</a></div>
    @include('admin.partials.status') @include('admin.partials.errors')

    <form class="row g-2 mb-3" method="GET" action="{{ route('dashboard.administrator.schedules.index') }}">
        <div class="col-md-3"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search course code or title"></div>
        <div class="col-md-2"><select class="form-select" name="status"><option value="">All statuses</option>@foreach(['draft','in_conflict','validated','published','change_requested','archived'] as $status)<option value="{{ $status }}" @selected(request('status')==$status)>{{ ucwords(str_replace('_',' ', $status)) }}</option>@endforeach</select></div>
        <div class="col-md-2"><select class="form-select" name="department_id"><option value="">All departments</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected((string)request('department_id')==(string)$department->id)>{{ $department->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><select class="form-select" name="course_id"><option value="">All courses</option>@foreach($courses as $course)<option value="{{ $course->id }}" @selected((string)request('course_id')==(string)$course->id)>{{ $course->code }}</option>@endforeach</select></div>
        <div class="col-md-2"><select class="form-select" name="instructor_id"><option value="">All lecturers</option>@foreach($lecturers as $lecturer)<option value="{{ $lecturer->id }}" @selected((string)request('instructor_id')==(string)$lecturer->id)>{{ $lecturer->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><select class="form-select" name="room_id"><option value="">All classrooms</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((string)request('room_id')==(string)$room->id)>{{ $room->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><select class="form-select" name="weekday"><option value="">All days</option>@foreach([1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'] as $number=>$day)<option value="{{ $number }}" @selected((string)request('weekday')==(string)$number)>{{ $day }}</option>@endforeach</select></div>
        <div class="col-md-2"><select class="form-select" name="academic_year_id"><option value="">All years</option>@foreach($academicYears as $year)<option value="{{ $year->id }}" @selected((string)request('academic_year_id')==(string)$year->id)>{{ $year->label }}</option>@endforeach</select></div>
        <div class="col-md-2"><select class="form-select" name="section_id"><option value="">All sections</option>@foreach($sections as $section)<option value="{{ $section->id }}" @selected((string)request('section_id')==(string)$section->id)>{{ $section->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><select class="form-select" name="student_year"><option value="">All student years</option>@for($year=1;$year<=8;$year++)<option value="{{ $year }}" @selected((string)request('student_year')==(string)$year)>Year {{ $year }}</option>@endfor</select></div>
        <div class="col-md-2"><select class="form-select" name="semester_id"><option value="">All semesters</option>@foreach($semesters as $semester)<option value="{{ $semester->id }}" @selected((string)request('semester_id')==(string)$semester->id)>{{ $semester->name ?: 'Semester '.$semester->number }} — {{ $semester->academicYear?->label }}</option>@endforeach</select></div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Filter</button></div>
        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.schedules.index') }}">Clear</a></div>
    </form>

    @php $days=[1=>'Mon',2=>'Tue',3=>'Wed',4=>'Thu',5=>'Fri',6=>'Sat',7=>'Sun']; @endphp
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Course</th><th>Section</th><th>Lecturer</th><th>Classroom</th><th>Day/Time</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        @forelse($schedules as $schedule)<tr><td><strong>{{ $schedule->course?->code }}</strong><div class="small text-secondary">{{ $schedule->course?->title }}</div></td><td>{{ $schedule->section?->name }}</td><td>{{ $schedule->instructor?->name ?: $schedule->invigilator?->name ?: '—' }}</td><td>{{ $schedule->room?->name }}</td><td>{{ $schedule->type==='class' ? ($days[$schedule->weekday] ?? '—') : $schedule->exam_date?->format('Y-m-d') }}<div class="small text-secondary">{{ \Illuminate\Support\Carbon::parse($schedule->start_time)->format('H:i') }}–{{ \Illuminate\Support\Carbon::parse($schedule->end_time)->format('H:i') }}</div></td><td><span class="badge {{ $schedule->status==='published'?'text-bg-success':($schedule->status==='in_conflict'?'text-bg-danger':($schedule->status==='change_requested'?'text-bg-warning text-dark':'text-bg-secondary')) }}">{{ ucwords(str_replace('_',' ', $schedule->status)) }}</span></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('dashboard.administrator.schedules.edit',$schedule) }}">Edit</a>
            @if($schedule->status==='draft'||$schedule->status==='in_conflict')<form class="d-inline" method="POST" action="{{ route('dashboard.administrator.schedules.validate',$schedule) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-primary" type="submit">Validate</button></form>@endif
            @if($schedule->status==='validated')<form class="d-inline" method="POST" action="{{ route('dashboard.administrator.schedules.publish',$schedule) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-success" type="submit">Publish</button></form>@endif
            @if($schedule->status==='published')<form class="d-inline" method="POST" action="{{ route('dashboard.administrator.schedules.unpublish',$schedule) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-warning" type="submit">Unpublish</button></form>@endif
            @if($schedule->status!=='archived')<form class="d-inline" method="POST" action="{{ route('dashboard.administrator.schedules.destroy',$schedule) }}" onsubmit="return confirm('Delete or archive this schedule?');">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>@endif
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('dashboard.administrator.schedules.show',$schedule) }}">Details</a>
        </td></tr>@empty<tr><td colspan="7" class="text-center text-secondary py-4">No schedules found.</td></tr>@endforelse
    </tbody></table></div></div>
    <div class="mt-3">{{ $schedules->links() }}</div>
@endsection
