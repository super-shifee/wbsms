@extends('layouts.app')

@section('title', 'Administrator dashboard · '.config('app.name'))

@section('content')
    <section class="card border-0 shadow-sm">
        <div class="card-body p-4 p-md-5">
            <p class="text-primary fw-semibold mb-2">Administrator</p>
            <h1 class="h3">Welcome, {{ auth()->user()->name }}</h1>
            <p class="text-secondary mb-0">
                Your administrator dashboard is ready. Account, department, room, and reporting tools will be added in later steps.
            </p>
        </div>
    </section>
@endsection
