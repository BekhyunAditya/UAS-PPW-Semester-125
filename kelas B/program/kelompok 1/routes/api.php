<?php

use App\Http\Controllers\AcademicScheduleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingRequestController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LecturerController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PJController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\ScheduleOccurrenceController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\CheckPasswordSession;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Route;

Route::get('csrf-token', [AuthController::class, 'csrfToken'])
    ->middleware('web');

Route::post('login', [AuthController::class, 'login'])
    ->middleware(['web', 'throttle:10,1']);

Route::post('forgot-password', [PasswordController::class, 'forgot'])->middleware(['web', 'throttle:5,1']);
Route::post('reset-password', [PasswordController::class, 'reset'])->middleware(['web', 'throttle:10,1']);

Route::prefix('public')->group(function () {
    Route::get('rooms', [PublicController::class, 'rooms']);
    Route::get('rooms/{roomCode}', [PublicController::class, 'room']);
    Route::get('occurrences', [PublicController::class, 'occurrences']);
    Route::get('occurrences/{occurrence}', [PublicController::class, 'occurrence'])->whereNumber('occurrence');
});

Route::middleware(['web', 'auth:web', CheckPasswordSession::class, 'role:ADMIN,PJ'])->group(function () {
    Route::post('change-password', [PasswordController::class, 'change'])->middleware('throttle:10,1');
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('dashboard', DashboardController::class);
    Route::get('occurrences', [ScheduleOccurrenceController::class, 'index']);
    Route::get('booking-requests', [BookingRequestController::class, 'index']);
    Route::get('booking-requests/{booking}', [BookingRequestController::class, 'show'])->whereNumber('booking');
});

Route::middleware(['web', 'auth:web', CheckPasswordSession::class, 'role:ADMIN'])->group(function () {
    Route::get('users', [UserController::class, 'index']);
    Route::post('users', [UserController::class, 'store']);
    Route::get('users/{userId}', [UserController::class, 'show'])
        ->whereNumber('userId');

    Route::patch('users/{userId}', [UserController::class, 'update'])
        ->whereNumber('userId');
    Route::delete('users/{userId}', [UserController::class, 'destroy'])
        ->whereNumber('userId');

    Route::post('subjects', [SubjectController::class, 'store']);

    Route::get('subjects/{subjectCode}', [SubjectController::class, 'show']);

    Route::get('subjects', [SubjectController::class, 'index']);

    Route::patch('subjects/{subjectCode}', [SubjectController::class, 'update']);

    Route::delete('subjects/{subjectCode}', [SubjectController::class, 'destroy']);

    Route::post('lecturers', [LecturerController::class, 'store']);

    Route::get('lecturers', [LecturerController::class, 'index']);
    Route::get('lecturers/{lecturerCode}', [LecturerController::class, 'show']);
    Route::patch('lecturers/{lecturerCode}', [LecturerController::class, 'update']);
    Route::delete('lecturers/{lecturerCode}', [LecturerController::class, 'destroy']);

    Route::get('rooms', [RoomController::class, 'index']);
    Route::post('rooms', [RoomController::class, 'store']);
    Route::get('rooms/{roomCode}', [RoomController::class, 'show']);
    Route::patch('rooms/{roomCode}', [RoomController::class, 'update']);
    Route::delete('rooms/{roomCode}', [RoomController::class, 'destroy']);

    Route::get('pjs', [PJController::class, 'index']);
    Route::post('pjs', [PJController::class, 'store']);
    Route::get('pjs/{pjCode}', [PJController::class, 'show']);
    Route::patch('pjs/{pjCode}', [PJController::class, 'update']);
    Route::delete('pjs/{pjCode}', [PJController::class, 'destroy']);

    Route::get('academic-schedules', [AcademicScheduleController::class, 'index']);
    Route::post('academic-schedules', [AcademicScheduleController::class, 'store']);
    Route::get('academic-schedules/{schedule}/cancellation', [AcademicScheduleController::class, 'cancellationPreview'])->whereNumber('schedule');
    Route::patch('academic-schedules/{schedule}/cancel', [AcademicScheduleController::class, 'cancel'])->whereNumber('schedule');
    Route::get('calendar', CalendarController::class);
    Route::get('audit-logs', fn () => response()->json(AuditLog::query()->latest('id')->paginate(25))->header('Cache-Control', 'no-store'));

    Route::patch('booking-requests/{booking}/approve', [BookingRequestController::class, 'approve'])
        ->whereNumber('booking');
    Route::patch('booking-requests/{booking}/reject', [BookingRequestController::class, 'reject'])
        ->whereNumber('booking');
});

Route::middleware(['web', 'auth:web', CheckPasswordSession::class, 'role:PJ'])->group(function () {
    Route::get('my-assignments', [PJController::class, 'mine']);
    Route::patch('occurrences/{occurrence}/confirm', [ScheduleOccurrenceController::class, 'confirm'])
        ->whereNumber('occurrence');
    Route::patch('occurrences/{occurrence}/release', [ScheduleOccurrenceController::class, 'release'])
        ->whereNumber('occurrence');
    Route::post('booking-requests', [BookingRequestController::class, 'store']);
    Route::patch('booking-requests/{booking}/cancel', [BookingRequestController::class, 'cancel'])->whereNumber('booking');
});
