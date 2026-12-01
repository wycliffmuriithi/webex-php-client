<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\MeetingController;
use App\Http\Middleware\AdminOnly;
use Illuminate\Support\Facades\Route;

// Note: no "/api/..." routes here; that prefix is Vercel's api/ folder.

// Public: attendees without Webex accounts browse meetings and register.
Route::get('/', [MeetingController::class, 'index'])->name('meetings.index');
Route::get('/meetings/{meetingId}', [MeetingController::class, 'show'])->name('meetings.show');
Route::post('/meetings/{meetingId}/register', [MeetingController::class, 'register'])
    ->middleware('throttle:5,1')
    ->name('meetings.register');

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'laravel' => app()->version(),
    'php' => PHP_VERSION,
]));

// Admin: behind ADMIN_PASSWORD.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminController::class, 'loginForm'])->name('login');
    Route::post('/login', [AdminController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/logout', [AdminController::class, 'logout'])->name('logout');

    Route::middleware(AdminOnly::class)->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::get('/webex/connect', [AdminController::class, 'connect'])->name('webex.connect');
        Route::get('/webex/callback', [AdminController::class, 'callback'])->name('webex.callback');
        Route::get('/meetings/{meetingId}/registrants', [AdminController::class, 'registrants'])->name('registrants');
        Route::get('/meetings/{meetingId}/attendance', [AdminController::class, 'attendance'])->name('attendance');
    });
});
