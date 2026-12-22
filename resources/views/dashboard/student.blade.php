@extends('layouts.app')

@section('title', 'Student dashboard · '.config('app.name'))

@section('content')
    <div class="mb-4">
        <p class="page-heading fw-semibold mb-1">Student</p>
        <h1 class="h3 mb-0">Welcome, {{ auth()->user()->name }}</h1>
    </div>
    <div class="row g-3">
        <div class="col-md-4"><a class="card border-0 text-decoration-none h-100" href="{{ route('dashboard.student.schedule.index') }}"><div class="card-body p-4"><span class="text-secondary">Published classes</span><div class="h2 mb-0 text-dark mt-2">{{ $publishedScheduleCount }}</div></div></a></div>
    </div>
@endsection
