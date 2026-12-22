@extends('layouts.app')

@section('title', 'Rooms · '.config('app.name'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h3 mb-0">Rooms</h1>
        <a class="btn btn-primary" href="{{ route('dashboard.administrator.rooms.create') }}">Add room</a>
    </div>
    @include('admin.partials.status')
    @include('admin.partials.errors')

    <form class="row g-2 mb-3" method="GET" action="{{ route('dashboard.administrator.rooms.index') }}">
        <div class="col-md-5"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search code or name"></div>
        <div class="col-md-3"><select class="form-select" name="status"><option value="">All statuses</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select></div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.rooms.index') }}">Clear</a></div>
    </form>

    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Code</th><th>Name</th><th>Capacity</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        @forelse($rooms as $room)
            <tr><td class="fw-semibold">{{ $room->code }}</td><td>{{ $room->name }}</td><td>{{ $room->capacity }}</td><td><span class="badge {{ $room->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $room->is_active ? 'Active' : 'Inactive' }}</span></td><td class="text-end">
                <a class="btn btn-sm btn-outline-primary" href="{{ route('dashboard.administrator.rooms.edit', $room) }}">Edit</a>
                <form class="d-inline" method="POST" action="{{ $room->is_active ? route('dashboard.administrator.rooms.deactivate', $room) : route('dashboard.administrator.rooms.activate', $room) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $room->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}" type="submit">{{ $room->is_active ? 'Deactivate' : 'Activate' }}</button></form>
            </td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-secondary py-4">No rooms found.</td></tr>
        @endforelse
    </tbody></table></div></div>
    <div class="mt-3">{{ $rooms->links() }}</div>
@endsection
