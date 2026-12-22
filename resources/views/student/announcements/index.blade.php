@extends('layouts.app')

@section('title', 'Announcements · '.config('app.name'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3"><h1 class="h3 mb-0">Announcements</h1></div>
    <div class="row g-3">
        @forelse($announcements as $announcement)
            <div class="col-12"><article class="card border-0"><div class="card-body p-4"><h2 class="h5 section-title mb-2">{{ $announcement->title }}</h2><div class="text-secondary small mb-2">Published {{ \Illuminate\Support\Carbon::parse($announcement->published_at)->format('M j, Y') }}</div><p class="mb-0">{{ $announcement->body }}</p></div></article></div>
        @empty
            <div class="col-12"><div class="card border-0"><div class="card-body p-4 text-secondary">No published announcements.</div></div></div>
        @endforelse
    </div>
@endsection
