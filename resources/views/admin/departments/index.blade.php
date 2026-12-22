@extends('layouts.app')

@section('title', 'Departments · '.config('app.name'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h3 mb-0">Departments</h1>
        <a class="btn btn-primary" href="{{ route('dashboard.administrator.departments.create') }}">Add department</a>
    </div>

    @include('admin.partials.status')

    <form class="row g-2 mb-3" method="GET" action="{{ route('dashboard.administrator.departments.index') }}">
        <div class="col-md-6">
            <input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search code or name">
        </div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.departments.index') }}">Clear</a></div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Code</th><th>Name</th><th>Description</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse($departments as $department)
                        <tr>
                            <td class="fw-semibold">{{ $department->code }}</td>
                            <td>{{ $department->name }}</td>
                            <td>{{ $department->description ?: '—' }}</td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('dashboard.administrator.departments.edit', $department) }}">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-4">No departments found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $departments->links() }}</div>
@endsection
