@extends('layouts.app')

@section('title', 'Lecturer Availability · '.config('app.name'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h3 mb-0">Lecturer Availability</h1>
    </div>
    @include('admin.partials.status')
    @include('admin.partials.errors')

    <form class="row g-2 mb-3" method="GET" action="{{ route('dashboard.administrator.availability.index') }}">
        <div class="col-md-3">
            <select class="form-select" name="status">
                <option value="">All statuses</option>
                @foreach(['pending', 'approved', 'rejected'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucwords($status) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Filter</button></div>
        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.availability.index') }}">Clear</a></div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Lecturer</th><th>Department</th><th>Day</th><th>Time period</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @php $days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday']; @endphp
                    @forelse($availability as $entry)
                        <tr>
                            <td>{{ $entry->lecturer?->name }}</td>
                            <td>{{ $entry->lecturer?->department?->name ?: '—' }}</td>
                            <td>{{ $days[$entry->weekday] ?? $entry->weekday }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($entry->start_time)->format('H:i') }}–{{ \Illuminate\Support\Carbon::parse($entry->end_time)->format('H:i') }}</td>
                            <td><span class="badge {{ $entry->status === 'approved' ? 'text-bg-success' : ($entry->status === 'rejected' ? 'text-bg-danger' : 'text-bg-warning text-dark') }}">{{ ucwords($entry->status) }}</span></td>
                            <td class="text-end">
                                @if($entry->status === 'pending')
                                    <form class="d-inline" method="POST" action="{{ route('dashboard.administrator.availability.approve', $entry) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-success" type="submit">Approve</button></form>
                                    <form class="d-inline" method="POST" action="{{ route('dashboard.administrator.availability.reject', $entry) }}">@csrf @method('PATCH')<input type="hidden" name="review_note" value="Availability does not meet scheduling requirements."><button class="btn btn-sm btn-outline-danger" type="submit">Reject</button></form>
                                @elseif($entry->review_note)
                                    <span class="small text-secondary">{{ $entry->review_note }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">No availability submissions found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $availability->links() }}</div>
@endsection
