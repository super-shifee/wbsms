<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = request()->user();

    return $user
        ? redirect()->route($user->dashboardRouteName())
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', function () {
        return redirect()->route(request()->user()->dashboardRouteName());
    })->name('dashboard');

    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::view('/administrator', 'dashboard.administrator')
            ->middleware('role:administrator')
            ->name('administrator');
        Route::view('/department-head', 'dashboard.department-head')
            ->middleware('role:department_head')
            ->name('department-head');
        Route::view('/instructor', 'dashboard.instructor')
            ->middleware('role:instructor')
            ->name('instructor');
        Route::view('/student', 'dashboard.student')
            ->middleware('role:student')
            ->name('student');
    });
});
