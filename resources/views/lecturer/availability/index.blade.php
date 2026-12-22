@extends('layouts.app')

@section('title', 'My Availability · '.config('app.name'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3"><h1 class="h3 mb-0">My Availability</h1></div>
    @include('admin.partials.status') @include('admin.partials.errors')

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm"><div class="card-body p-4">
                <h2 class="h5 section-title mb-3">Submit availability</h2>
                <form method="POST" action="{{ route('dashboard.instructor.availability.store') }}">
                    @csrf
                    <div class="mb-3"><label class="form-label" for="weekday">Day</label><select id="weekday" class="form-select" name="weekday" required><option value="">Select day</option>@foreach([1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'] as $number=>$day)<option value="{{ $number }}" @selected(old('weekday')==$number)>{{ $day }}</option>@endforeach</select></div>
                    <div class="row g-2 mb-3"><div class="col-6"><label class="form-label" for="start_time">Start</label><input id="start_time" class="form-control" name="start_time" type="time" value="{{ old('start_time') }}" required></div><div class="col-6"><label class="form-label" for="end_time">End</label><input id="end_time" class="form-control" name="end_time" type="time" value="{{ old('end_time') }}" required></div></div>
                    <button class="btn btn-primary w-100" type="submit">Submit availability</button>
                </form>
            </div></div>
        </div>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Day</th><th>Time period</th><th>Status</th><th>Review note</th></tr></thead><tbody>
                @php $days = [1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday']; @endphp
                @forelse($availability as $entry)<tr><td>{{ $days[$entry->weekday] }}</td><td>{{ \Illuminate\Support\Carbon::parse($entry->start_time)->format('H:i') }}–{{ \Illuminate\Support\Carbon::parse($entry->end_time)->format('H:i') }}</td><td><span class="badge {{ $entry->status==='approved'?'text-bg-success':($entry->status==='rejected'?'text-bg-danger':'text-bg-warning text-dark') }}">{{ ucwords($entry->status) }}</span></td><td>{{ $entry->review_note ?: '—' }}</td></tr>@empty<tr><td colspan="4" class="text-center text-secondary py-4">No availability submissions yet.</td></tr>@endforelse
            </tbody></table></div></div>
        </div>
    </div>
@endsection
