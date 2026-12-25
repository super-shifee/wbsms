@extends('layouts.app')

@section('title', 'Schedule Announcements · '.config('app.name'))

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h1 class="h3 mb-0">Schedule Announcements</h1>
        <a class="btn btn-primary" href="{{ route('dashboard.administrator.announcements.create') }}">New announcement</a>
    </div>
    @include('admin.partials.status')

    <div class="card border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Announcement</th><th>Audience</th><th>Published</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse($announcements as $announcement)
                        <tr>
                            <td>
                                <strong>{{ $announcement->title }}</strong>
                                <div class="small text-secondary">{{ $announcement->body }}</div>
                                @if($announcement->course)
                                    <div class="small text-secondary">{{ $announcement->course->code }} · {{ $announcement->section?->name }}</div>
                                @endif
                                <div class="small text-secondary">By {{ $announcement->creator?->name ?? 'Administrator' }}</div>
                            </td>
                            <td>
                                @if($announcement->audience['all'] ?? false)
                                    All students
                                @elseif($announcement->audience)
                                    Selected student groups
                                @elseif($announcement->department_id)
                                    {{ $announcement->department?->name ?? 'Selected department' }}
                                @else
                                    Existing announcement
                                @endif
                            </td>
                            <td>{{ $announcement->published_at?->format('M j, Y H:i') ?? '—' }}</td>
                            <td><span class="badge {{ $announcement->status === 'published' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($announcement->status) }}</span></td>
                            <td class="text-end">
                                @if($announcement->status === 'published')
                                    <form method="post" action="{{ route('dashboard.administrator.announcements.archive', $announcement) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Archive</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">No schedule announcements yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $announcements->links() }}</div>
    </div>
@endsection
