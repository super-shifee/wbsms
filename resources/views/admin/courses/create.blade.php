@extends('layouts.app')

@section('title', 'Add Course · '.config('app.name'))

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <h1 class="h3 mb-3">Add Course</h1>
            @include('admin.partials.errors')

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('dashboard.administrator.courses.store') }}">
                        @csrf
                        @include('admin.courses.form', ['course' => null, 'departments' => $departments, 'lecturers' => $lecturers])
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
