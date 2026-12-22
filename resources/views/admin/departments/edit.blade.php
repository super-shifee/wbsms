@extends('layouts.app')

@section('title', 'Edit department · '.config('app.name'))

@section('content')
    <div class="row justify-content-center"><div class="col-lg-8">
        <h1 class="h3 mb-3">Edit department</h1>
        @include('admin.partials.errors')
        <div class="card border-0 shadow-sm"><div class="card-body p-4">
            <form method="POST" action="{{ route('dashboard.administrator.departments.update', $department) }}">
                @csrf @method('PATCH')
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label" for="code">Code</label><input id="code" class="form-control" name="code" value="{{ old('code', $department->code) }}" maxlength="20" required></div>
                    <div class="col-md-8"><label class="form-label" for="name">Name</label><input id="name" class="form-control" name="name" value="{{ old('name', $department->name) }}" maxlength="150" required></div>
                    <div class="col-12"><label class="form-label" for="description">Description</label><textarea id="description" class="form-control" name="description" maxlength="500" rows="3">{{ old('description', $department->description) }}</textarea></div>
                </div>
                <div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit">Save changes</button><a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.departments.index') }}">Cancel</a></div>
            </form>
        </div></div>
    </div></div>
@endsection
