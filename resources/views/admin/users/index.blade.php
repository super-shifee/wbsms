@extends('layouts.app')

@section('title', 'Users · '.config('app.name'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3"><h1 class="h3 mb-0">Users</h1><a class="btn btn-primary" href="{{ route('dashboard.administrator.users.create') }}">Add user</a></div>
    @include('admin.partials.status') @include('admin.partials.errors')

    <form class="row g-2 mb-3" method="GET" action="{{ route('dashboard.administrator.users.index') }}">
        <div class="col-md-4"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search name, username, or email"></div>
        <div class="col-md-3"><select class="form-select" name="role"><option value="">All roles</option>@foreach(\App\Models\User::ROLES as $role)<option value="{{ $role }}" @selected(request('role') === $role)>{{ ucwords(str_replace('_', ' ', $role)) }}</option>@endforeach</select></div>
        <div class="col-md-2"><select class="form-select" name="status"><option value="">All statuses</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select></div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.users.index') }}">Clear</a></div>
    </form>

    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Department</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        @forelse($users as $user)
            <tr><td>{{ $user->name }}</td><td class="font-monospace">{{ $user->username }}</td><td>{{ ucwords(str_replace('_', ' ', $user->role)) }}</td><td>{{ $user->department?->name ?: '—' }}</td><td><span class="badge {{ $user->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('dashboard.administrator.users.edit', $user) }}">Edit</a>
                @if(!auth()->user()->is($user))<form class="d-inline" method="POST" action="{{ $user->is_active ? route('dashboard.administrator.users.deactivate', $user) : route('dashboard.administrator.users.activate', $user) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $user->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}" type="submit">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button></form>@endif
            </td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-secondary py-4">No users found.</td></tr>
        @endforelse
    </tbody></table></div></div>
    <div class="mt-3">{{ $users->links() }}</div>
@endsection
