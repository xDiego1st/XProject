<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BaseController;
use App\Http\Controllers\Api\FormController;
use App\Http\Controllers\Api\GeocodeController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\Security\CspViolationReportController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('csp-violations', CspViolationReportController::class)->middleware('throttle:60,1');
Route::post('login', action: [AuthController::class, 'login']);
Route::get('geocode/reverse', [GeocodeController::class, 'reverse']);

Route::prefix('forms')
    ->middleware('feature:module.dynamic_forms')
    ->group(function () {
        Route::get('{slug}', [FormController::class, 'schema']);
    });

Route::middleware(['check.token', 'feature:module.dynamic_forms'])  // hanya bisa diakses jika token benar & dynamic_forms aktif
    ->withoutMiddleware(['throttle:api'])
    ->group(function () {
        Route::get('{slug}/data/all', [FormController::class, 'listAnswersAll']);
        Route::get('{slug}/summary', [FormController::class, 'summary']);
    });

Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::group(['prefix' => 'profile'], function () {
        Route::get(uri: '/detail', action: [AuthController::class, 'detail']);
        Route::post('/changePassword', [AuthController::class, 'changePassword']);
        Route::post('/updateProfile', [AuthController::class, 'updateProfile']);
        Route::post('/deleteProfilePhoto', [AuthController::class, 'deleteProfilePhoto']);
    });

    Route::prefix('forms')
        ->middleware('feature:module.dynamic_forms')
        ->withoutMiddleware(['throttle:api'])
        ->group(function () {
            Route::post('{slug}/create', [FormController::class, 'submitAnswer']);  // (create)
            Route::get('{slug}/detail/{answerId}', [FormController::class, 'showAnswer'])->whereNumber('answerId');
            Route::post('{slug}/update/{answerId}', action: [FormController::class, 'updateAnswer'])->whereNumber('answerId');  // (update)
            Route::delete('{slug}/delete/{answerId}', [FormController::class, 'deleteAnswer'])->whereNumber('answerId');
            Route::get('{slug}/data/list', [FormController::class, 'listAnswersUser']);
        });

    // =========================
    // ACCOUNT (USER MANAGEMENT)
    // =========================
    Route::prefix('account')->group(function () {
        // List users (scoped by role)
        Route::get('users', [UserController::class, 'index']);
        Route::get('users/{id}', [UserController::class, 'show'])->whereNumber('id');
        Route::post('users', [UserController::class, 'store']);
        Route::post('users/delete', [UserController::class, 'destroy']);
        Route::post('users/force-delete', [UserController::class, 'forceDelete']);
        Route::post('users/restore', [UserController::class, 'restore']);
        Route::post('users/{id}', [UserController::class, 'update'])->whereNumber('id');
        Route::post('users/{id}/toggle-status', [UserController::class, 'toggleStatus'])->whereNumber('id');
        Route::post('users/{id}/change-password', [UserController::class, 'changePassword'])->whereNumber('id');
        Route::get('roles', [RoleController::class, 'listRoles']);
        Route::get('users/role/{role}', [RoleController::class, 'usersByRole']);
    });

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications', [NotificationController::class, 'testStoreDummy']);

    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);

    Route::post('/notifications/read/{notification}', [NotificationController::class, 'markAsRead']);
    Route::delete('/notifications/delete/{notification}', [NotificationController::class, 'destroy']);
    Route::get('{slug}/notifikasi', action: [UserController::class, 'notifikasi']);
});

Route::fallback([BaseController::class, 'apiNotFound']);
