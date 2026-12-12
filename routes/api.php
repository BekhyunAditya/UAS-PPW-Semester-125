<?php

use App\Http\Controllers\Api\FocusSessionApiController;
use App\Http\Controllers\Api\ScheduleApiController;
use App\Http\Controllers\Api\TaskApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// KuyFokus - Task API
Route::get('/tasks', [TaskApiController::class, 'index']);
Route::post('/tasks', [TaskApiController::class, 'store']);
Route::patch('/tasks/{id}', [TaskApiController::class, 'update']);
Route::delete('/tasks/{id}', [TaskApiController::class, 'destroy']);

Route::get('/schedule', [ScheduleApiController::class, 'index']);
Route::post('/schedule/rebuild', [ScheduleApiController::class, 'rebuild']);

// KuyFokus - Focus Sessions API
Route::get('/focus-sessions', [FocusSessionApiController::class, 'index']);
Route::post('/focus-sessions', [FocusSessionApiController::class, 'store']);
Route::patch('/focus-sessions/{id}/finish', [FocusSessionApiController::class, 'finish']);
