@extends('layouts.app')

@section('title', 'Schedule Notifications · '.config('app.name'))

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1">Schedule Notifications</h1>
            <p class="text-secondary mb-0">{{ $unreadCount }} unread</p>
        </div>
        @if($unreadCount > 0)
            <form method="post" action="{{ route('dashboard.student.notifications.read-all') }}">
                @csrf
                @method('PATCH')
                <button class="btn btn-outline-primary" type="submit">Mark all as read</button>
            </form>
        @endif
    </div>
    @include('admin.partials.status')

    <nav class="nav nav-pills mb-3" aria-label="Notification filters">
        <a class="nav-link {{ $status === 'all' ? 'active' : '' }}" href="{{ route('dashboard.student.notifications.index', ['status' => 'all']) }}">All</a>
        <a class="nav-link {{ $status === 'unread' ? 'active' : '' }}" href="{{ route('dashboard.student.notifications.index', ['status' => 'unread']) }}">Unread</a>
        <a class="nav-link {{ $status === 'read' ? 'active' : '' }}" href="{{ route('dashboard.student.notifications.index', ['status' => 'read']) }}">Read</a>
    </nav>

    <div class="d-grid gap-3">
        @forelse($notifications as $notification)
            @php($data = $notification->data)
            <article class="card border-0 {{ $notification->read_at ? '' : 'border-start border-4 border-primary' }}">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h2 class="h5 mb-0">{{ $data['title'] ?? 'Schedule notification' }}</h2>
                                @unless($notification->read_at)
                                    <span class="badge text-bg-primary">Unread</span>
                                @endunless
                            </div>
                            <div class="small text-secondary">{{ $notification->created_at?->format('M j, Y H:i') }}</div>
                        </div>
                        @if(! $notification->read_at)
                            <form method="post" action="{{ route('dashboard.student.notifications.read', $notification->id) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm btn-outline-primary" type="submit">Mark as read</button>
                            </form>
                        @endif
                    </div>
                    <p class="my-3">{{ $data['message'] ?? '' }}</p>
                    @if($data['course_code'] ?? false)
                        <div class="small text-secondary">
                            {{ $data['course_code'] }}@if($data['course_title'] ?? false) · {{ $data['course_title'] }}@endif
                            @if($data['section'] ?? false) · {{ $data['section'] }}@endif
                            @if($data['room'] ?? false) · Classroom: {{ $data['room'] }}@endif
                            @if($data['weekday_name'] ?? false) · {{ $data['weekday_name'] }}@endif
                            @if($data['start_time'] ?? false) · {{ $data['start_time'] }}–{{ $data['end_time'] }}@endif
                        </div>
                    @endif
                    @if($data['url'] ?? false)
                        <a class="small d-inline-block mt-2" href="{{ $data['url'] }}">View timetable</a>
                    @endif
                </div>
            </article>
        @empty
            <div class="card border-0"><div class="card-body p-4 text-secondary">No schedule notifications to show.</div></div>
        @endforelse
    </div>
    <div class="mt-3">{{ $notifications->links() }}</div>
@endsection
