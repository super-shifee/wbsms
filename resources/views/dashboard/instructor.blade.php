@extends('layouts.app')

@section('title', 'Instructor dashboard · '.config('app.name'))

@section('content')
    <div class="mb-4">
        <p class="page-heading fw-semibold mb-1">Lecturer</p>
        <h1 class="h3 mb-0">Welcome, {{ auth()->user()->name }}</h1>
    </div>
    <div class="row g-3">
        <div class="col-md-4"><a class="card border-0 text-decoration-none h-100" href="{{ route('dashboard.instructor.schedules.index') }}"><div class="card-body p-4"><span class="text-secondary">Published schedules</span><div class="h2 mb-0 text-dark mt-2">{{ $publishedScheduleCount }}</div></div></a></div>
        <div class="col-md-4"><a class="card border-0 text-decoration-none h-100" href="{{ route('dashboard.instructor.availability.index') }}"><div class="card-body p-4"><span class="text-secondary">Pending availability</span><div class="h2 mb-0 text-dark mt-2">{{ $pendingAvailabilityCount }}</div></div></a></div>
        <div class="col-md-4"><a class="card border-0 text-decoration-none h-100" href="{{ route('dashboard.instructor.change-requests.index') }}"><div class="card-body p-4"><span class="text-secondary">Pending change requests</span><div class="h2 mb-0 text-dark mt-2">{{ $pendingChangeRequestCount }}</div></div></a></div>
    </div>
@endsection
