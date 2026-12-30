<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\DosenApiController;
use App\Http\Controllers\LeaveAttachmentController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthApiController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthApiController::class, 'me']);
    Route::post('/auth/password', [AuthApiController::class, 'updatePassword']);
    Route::post('/auth/fcm-token', [AuthApiController::class, 'updateFcmToken']);
    Route::post('/auth/logout', [AuthApiController::class, 'logout']);

    Route::middleware('role:dosen')->prefix('dosen')->group(function () {
        Route::get('/dashboard', [DosenApiController::class, 'dashboard']);
        Route::get('/live-lab', [DosenApiController::class, 'liveLab']);
        Route::get('/students', [DosenApiController::class, 'students']);
        Route::get('/pending-students', [DosenApiController::class, 'pendingStudents']);
        Route::post('/students/{student}/decide', [DosenApiController::class, 'decideStudent']);
        Route::get('/students/{student}/history', [DosenApiController::class, 'studentHistory']);
        Route::post('/students/{student}/stage', [DosenApiController::class, 'updateStage']);
        Route::post('/students/{student}/academic-status', [DosenApiController::class, 'updateAcademicStatus']);
        Route::post('/attendances/{attendance}/note', [DosenApiController::class, 'storeNote']);
        Route::get('/leaves', [DosenApiController::class, 'leaves']);
        Route::get('/leaves/{leave}/attachment', [LeaveAttachmentController::class, 'show'])->name('api.dosen.leaves.attachment');
        Route::post('/leaves/{leave}/decide', [DosenApiController::class, 'decideLeave']);
        Route::get('/notifications', [DosenApiController::class, 'notifications']);
        Route::get('/milestones', [DosenApiController::class, 'milestones']);
        Route::get('/reports', [DosenApiController::class, 'reports']);
    });
});
