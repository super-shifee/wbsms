@extends('layouts.app')

@section('title', 'Courses · '.config('app.name'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h3 mb-0">Courses</h1>
        <a class="btn btn-primary" href="{{ route('dashboard.administrator.courses.create') }}">Add Course</a>
    </div>

    @include('admin.partials.status')
    @include('admin.partials.errors')

    <form class="row g-2 mb-3" method="GET" action="{{ route('dashboard.administrator.courses.index') }}">
        <div class="col-md-6">
            <input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search course code or title">
        </div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.courses.index') }}">Clear</a></div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Course title</th>
                        <th>Department</th>
                        <th>Assigned instructors</th>
                        <th>Credits</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($courses as $course)
                        <tr>
                            <td class="fw-semibold">{{ $course->code }}</td>
                            <td>{{ $course->title }}</td>
                            <td>{{ $course->department?->name ?: '—' }}</td>
                            <td>
                                @forelse($course->instructors as $instructor)
                                    <span class="badge text-bg-light border me-1 mb-1">{{ $instructor->name }}</span>
                                @empty
                                    <span class="text-secondary">Not assigned</span>
                                @endforelse
                            </td>
                            <td>{{ $course->credits }}</td>
                            <td>
                                <span class="badge {{ $course->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $course->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('dashboard.administrator.courses.edit', $course) }}">Edit</a>
                                <form class="d-inline" method="POST" action="{{ route('dashboard.administrator.courses.destroy', $course) }}" onsubmit="return confirm('Delete this course?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">No courses found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $courses->links() }}</div>
@endsection
