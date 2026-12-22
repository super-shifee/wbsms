@extends('layouts.app')

@section('title', 'Add room · '.config('app.name'))

@section('content')
    <div class="row justify-content-center"><div class="col-lg-8"><h1 class="h3 mb-3">Add room</h1>@include('admin.partials.errors')
        <div class="card border-0 shadow-sm"><div class="card-body p-4"><form method="POST" action="{{ route('dashboard.administrator.rooms.store') }}">@csrf
            <div class="row g-3"><div class="col-md-4"><label class="form-label" for="code">Code</label><input id="code" class="form-control" name="code" value="{{ old('code') }}" maxlength="30" required></div><div class="col-md-5"><label class="form-label" for="name">Name</label><input id="name" class="form-control" name="name" value="{{ old('name') }}" maxlength="120" required></div><div class="col-md-3"><label class="form-label" for="capacity">Capacity</label><input id="capacity" class="form-control" name="capacity" type="number" min="1" value="{{ old('capacity') }}" required></div><div class="col-12"><label class="form-label" for="is_active">Status</label><select id="is_active" class="form-select" name="is_active"><option value="1" @selected(old('is_active', '1') === '1')>Active</option><option value="0" @selected(old('is_active') === '0')>Inactive</option></select></div></div>
            <div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit">Create room</button><a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.rooms.index') }}">Cancel</a></div>
        </form></div></div>
    </div></div>
@endsection
