<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PrincipalQueueController;
use App\Http\Controllers\TeacherEntryController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/', fn () => redirect()->route(auth()->user()->isPrincipal() ? 'principal.queue' : 'teacher.entries'))->name('home');

    Route::middleware('role:TEACHER')->prefix('teacher')->group(function () {
        Route::get('/entries', [TeacherEntryController::class, 'index'])->name('teacher.entries');
        Route::get('/entries/{attendanceEntry}/correction', [TeacherEntryController::class, 'create'])->name('teacher.correction.create');
        Route::post('/entries/{attendanceEntry}/correction', [TeacherEntryController::class, 'store'])->name('teacher.correction.store');
    });

    Route::middleware('role:PRINCIPAL')->prefix('principal')->group(function () {
        Route::get('/requests', [PrincipalQueueController::class, 'index'])->name('principal.queue');
        Route::post('/requests/{correctionRequest}/approve', [PrincipalQueueController::class, 'approve'])->name('principal.approve');
        Route::post('/requests/{correctionRequest}/reject', [PrincipalQueueController::class, 'reject'])->name('principal.reject');
    });
});
