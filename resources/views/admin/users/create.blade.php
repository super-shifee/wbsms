@extends('layouts.app')

@section('title', 'Add user · '.config('app.name'))

@section('content')
    <div class="row justify-content-center"><div class="col-lg-9"><h1 class="h3 mb-3">Add user</h1>@include('admin.partials.errors')
        <div class="card border-0 shadow-sm"><div class="card-body p-4"><form method="POST" action="{{ route('dashboard.administrator.users.store') }}">@csrf
            @include('admin.users.form', ['user' => null, 'departments' => $departments, 'sections' => $sections])
        </form></div></div>
    </div></div>
@endsection
