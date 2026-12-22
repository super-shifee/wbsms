@extends('layouts.app')

@section('title', 'Edit user · '.config('app.name'))

@section('content')
    <div class="row justify-content-center"><div class="col-lg-9"><h1 class="h3 mb-3">Edit user</h1>@include('admin.partials.status') @include('admin.partials.errors')
        <div class="card border-0 shadow-sm"><div class="card-body p-4"><form method="POST" action="{{ route('dashboard.administrator.users.update', $user) }}">@csrf @method('PATCH')@include('admin.users.form', ['user' => $user, 'departments' => $departments, 'sections' => $sections])</form></div></div>

        <div class="card border-0 shadow-sm mt-3"><div class="card-body p-4"><h2 class="h5">Reset password</h2><form method="POST" action="{{ route('dashboard.administrator.users.password', $user) }}">@csrf @method('PATCH')<div class="row g-3"><div class="col-md-6"><label class="form-label" for="reset_password">New password</label><input id="reset_password" class="form-control" name="password" type="password" minlength="12" required></div><div class="col-md-6"><label class="form-label" for="reset_password_confirmation">Confirm new password</label><input id="reset_password_confirmation" class="form-control" name="password_confirmation" type="password" minlength="12" required></div></div><button class="btn btn-outline-primary mt-3" type="submit">Reset password</button></form></div></div>
    </div></div>
@endsection
