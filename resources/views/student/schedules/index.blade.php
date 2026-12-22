@extends('layouts.app')

@section('title', 'My Schedule · '.config('app.name'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3"><h1 class="h3 mb-0">My Published Class Timetable</h1></div>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Day</th><th>Time</th><th>Course</th><th>Lecturer</th><th>Classroom</th></tr></thead><tbody>
        @php $days=[1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday']; @endphp
        @forelse($schedules as $schedule)<tr><td>{{ $days[$schedule->weekday] ?? '—' }}</td><td>{{ \Illuminate\Support\Carbon::parse($schedule->start_time)->format('H:i') }}–{{ \Illuminate\Support\Carbon::parse($schedule->end_time)->format('H:i') }}</td><td><strong>{{ $schedule->course?->code }}</strong><div class="small text-secondary">{{ $schedule->course?->title }}</div></td><td>{{ $schedule->instructor?->name ?: '—' }}</td><td>{{ $schedule->room?->name }}</td></tr>@empty<tr><td colspan="5" class="text-center text-secondary py-4">No published timetable entries for your section.</td></tr>@endforelse
    </tbody></table></div></div>
@endsection
