@extends('layouts.app')

@section('title', 'Department head dashboard · '.config('app.name'))

@section('content')
    <div class="mb-4">
        <p class="page-heading fw-semibold mb-1">Department Head</p>
        <h1 class="h3 mb-0">Welcome, {{ auth()->user()->name }}</h1>
    </div>
    <section class="card border-0">
        <div class="card-body p-4">
            <h2 class="h5 section-title mb-3">Department Schedule</h2>
            <p class="text-secondary mb-0">Department-specific course and schedule tools will be available here.</p>
        </div>
    </section>
@endsection
