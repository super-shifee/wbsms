@extends('layouts.app')

@section('title', 'Schedule Details · '.config('app.name'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h3 mb-0">Schedule Details</h1>
        <a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.schedules.index') }}">Back</a>
    </div>

    @php $days=[1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday']; @endphp
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-6"><span class="text-secondary small">Department</span><div class="fw-semibold">{{ $schedule->section?->department?->name ?: '—' }}</div></div>
                <div class="col-md-6"><span class="text-secondary small">Academic Year / Semester</span><div class="fw-semibold">{{ $schedule->semester?->academicYear?->label }} / {{ $schedule->semester?->name ?: 'Semester '.$schedule->semester?->number }}</div></div>
                <div class="col-md-6"><span class="text-secondary small">Section / Student Year</span><div class="fw-semibold">{{ $schedule->section?->name }} / Year {{ $schedule->section?->year_of_study }}</div></div>
                <div class="col-md-6"><span class="text-secondary small">Course</span><div class="fw-semibold">{{ $schedule->course?->code }} — {{ $schedule->course?->title }}</div></div>
                <div class="col-md-6"><span class="text-secondary small">Lecturer</span><div class="fw-semibold">{{ $schedule->instructor?->name ?: '—' }}</div></div>
                <div class="col-md-6"><span class="text-secondary small">Classroom</span><div class="fw-semibold">{{ $schedule->room?->name }} (Capacity {{ $schedule->room?->capacity }})</div></div>
                <div class="col-md-6"><span class="text-secondary small">Day / Time</span><div class="fw-semibold">{{ $schedule->weekday ? $days[$schedule->weekday] : '—' }} / {{ \Illuminate\Support\Carbon::parse($schedule->start_time)->format('H:i') }}–{{ \Illuminate\Support\Carbon::parse($schedule->end_time)->format('H:i') }}</div></div>
                <div class="col-md-6"><span class="text-secondary small">Status</span><div><span class="badge {{ $schedule->status==='published'?'text-bg-success':(in_array($schedule->status,['in_conflict','cancelled'],true)?'text-bg-danger':($schedule->status==='change_requested'?'text-bg-warning text-dark':'text-bg-secondary')) }}">{{ ucwords(str_replace('_',' ', $schedule->status)) }}</span></div></div>
            </div>
        </div>
    </div>

    @if($schedule->statusHistory->isNotEmpty())
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-body p-4">
                <h2 class="h5 section-title mb-3">Status History</h2>
                <div class="table-responsive">
                    <table class="table table-sm mb-0"><thead><tr><th>From</th><th>To</th><th>Note</th><th>Changed By</th><th>Date</th></tr></thead><tbody>
                        @foreach($schedule->statusHistory as $history)
                            <tr><td>{{ $history->from_status ?: '—' }}</td><td>{{ $history->to_status }}</td><td>{{ $history->note ?: '—' }}</td><td>{{ $history->changedBy?->name ?: 'System' }}</td><td>{{ $history->created_at?->format('Y-m-d H:i') }}</td></tr>
                        @endforeach
                    </tbody></table>
                </div>
            </div>
        </div>
    @endif
@endsection
