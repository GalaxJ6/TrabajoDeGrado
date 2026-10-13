<?php

use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ResearchDashboardController;
use App\Http\Controllers\VocationalAssessmentController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/cerrar-sesion', [AuthController::class, 'logout'])->name('logout');
    Route::get('/panel', [VocationalAssessmentController::class, 'dashboard'])->name('dashboard');
    Route::get('/datos-recopilados', [ResearchDashboardController::class, 'index'])->name('research.index');
    Route::get('/test-vocacional', [VocationalAssessmentController::class, 'create'])->name('assessments.create');
    Route::post('/test-vocacional', [VocationalAssessmentController::class, 'store'])->name('assessments.store');
    Route::get('/resultados/{assessment}', [VocationalAssessmentController::class, 'show'])->name('assessments.show');

    Route::middleware('can:manage-students')->prefix('administracion')->name('admin.')->group(function (): void {
        Route::get('/estudiantes', [StudentController::class, 'index'])->name('students.index');
        Route::get('/estudiantes/{student}', [StudentController::class, 'show'])->name('students.show');
    });
});
