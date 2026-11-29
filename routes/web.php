<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DayController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\PlanSeriesController;
use App\Http\Controllers\PlanTaskController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TimerController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', [DayController::class, 'show'])->name('day');

    Route::post('/timer/start', [TimerController::class, 'start'])->name('timer.start');
    Route::post('/timer/stop', [TimerController::class, 'stop'])->name('timer.stop');

    Route::post('/entries', [EntryController::class, 'store'])->name('entries.store');
    Route::delete('/entries/{entry}', [EntryController::class, 'destroy'])->whereNumber('entry')->name('entries.destroy');

    Route::get('/plan', [PlanController::class, 'show'])->name('plan');
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar');
    Route::post('/plan/tasks', [PlanTaskController::class, 'store'])->name('plan-tasks.store');
    Route::put('/plan/tasks/{task}', [PlanTaskController::class, 'update'])->whereNumber('task')->name('plan-tasks.update');
    Route::patch('/plan/tasks/{task}/status', [PlanTaskController::class, 'status'])->whereNumber('task')->name('plan-tasks.status');
    Route::delete('/plan/tasks/{task}', [PlanTaskController::class, 'destroy'])->whereNumber('task')->name('plan-tasks.destroy');

    Route::get('/plan/repeating', [PlanSeriesController::class, 'index'])->name('plan-series.index');
    Route::post('/plan/repeating', [PlanSeriesController::class, 'store'])->name('plan-series.store');
    Route::put('/plan/repeating/{series}', [PlanSeriesController::class, 'update'])->whereNumber('series')->name('plan-series.update');
    Route::post('/plan/repeating/{series}/stop', [PlanSeriesController::class, 'stop'])->whereNumber('series')->name('plan-series.stop');
    Route::delete('/plan/repeating/{series}', [PlanSeriesController::class, 'destroy'])->whereNumber('series')->name('plan-series.destroy');

    Route::get('/review', [ReviewController::class, 'show'])->name('review');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->whereNumber('category')->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->whereNumber('category')->name('categories.destroy');
});
