<?php

use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::get('/user', function (Request $request) {
    return new UserResource($request->user()->load('roles'));
})->middleware(['auth:sanctum', 'active']);

Route::prefix('v1')->group(function () {
    Route::post('register', [AuthController::class, 'register'])
        ->middleware('throttle:6,1');
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('me',      [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);

        Route::put('profile',          [ProfileController::class, 'update']);
        Route::put('profile/password', [ProfileController::class, 'updatePassword']);

        Route::get('notifications',           [NotificationController::class, 'index']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::post('notifications/{id}/read',[NotificationController::class, 'markAsRead']);

        Route::apiResource('applications', ApplicationController::class);
        Route::post('applications/{application}/submit',   [ApplicationController::class, 'submit']);
        Route::post('applications/{application}/documents',[DocumentController::class, 'store'])
            ->middleware('throttle:uploads');

        Route::middleware('role:penilai')->group(function () {
            Route::post('applications/{application}/review', [ReviewController::class, 'store']);
            Route::get('reviews/history',                    [ReviewController::class, 'history']);
        });

        Route::get('dashboard/summary', [DashboardController::class, 'summary'])
            ->middleware('permission:dashboard.view');

        Route::middleware(['permission:export.data', 'throttle:exports'])->group(function () {
            Route::get('export/applications', [ExportController::class, 'applications']);
        });

        Route::prefix('admin')->middleware('role:admin')->group(function () {
            Route::get('users', [AdminUserController::class, 'index'])
                ->middleware('permission:users.view');
            Route::post('users', [AdminUserController::class, 'store'])
                ->middleware('permission:users.manage');
            Route::patch('users/{user}', [AdminUserController::class, 'update'])
                ->middleware('permission:users.manage');
            Route::post('users/{user}/reset-password', [AdminUserController::class, 'resetPassword'])
                ->middleware('permission:users.manage');
        });
    });
});
