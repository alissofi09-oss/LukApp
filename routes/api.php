<?php

use App\Http\Controllers\Api\Admin\SystemController;
use App\Http\Controllers\Api\Admin\TeamController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\GoalController;
use App\Http\Controllers\Api\MovementController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PasswordRecoveryController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\StatisticsController;
use App\Http\Controllers\Api\TrashController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API REST de LukApp  (prefijo /api)
|--------------------------------------------------------------------------
| Autenticación: Laravel Sanctum (cookie de sesión para el frontend web,
| token Bearer para clientes externos como Postman).
*/

// ---------- Públicas (con limitación de intentos) ----------
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:auth')->name('api.auth.register');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:auth')->name('api.auth.login');
    Route::post('restore-account', [AuthController::class, 'restoreAccount'])->middleware('throttle:auth')->name('api.auth.restore');
    Route::post('restore-account/confirm', [AuthController::class, 'confirmRestore'])->middleware('throttle:password')->name('api.auth.restore.confirm');
    Route::post('forgot-password', [PasswordRecoveryController::class, 'forgot'])->middleware('throttle:password')->name('api.auth.forgot');
    Route::post('reset-password', [PasswordRecoveryController::class, 'reset'])->middleware('throttle:password')->name('api.auth.reset');
});

// ---------- Protegidas ----------
Route::middleware(['auth:sanctum', 'active'])->group(function () {

    Route::post('auth/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
    Route::get('auth/me', [AuthController::class, 'me'])->name('api.auth.me');

    // Perfil y preferencias (cualquier rol)
    Route::get('profile', [ProfileController::class, 'show']);
    Route::put('profile', [ProfileController::class, 'update']);
    Route::post('profile/avatar', [ProfileController::class, 'updateAvatar']);
    Route::put('profile/password', [ProfileController::class, 'updatePassword']);
    Route::delete('profile', [ProfileController::class, 'destroy']);

    Route::get('settings', [SettingsController::class, 'show']);
    Route::put('settings', [SettingsController::class, 'update']);

    // Notificaciones
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::put('notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::put('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->whereUuid('id');
    Route::delete('notifications/{id}', [NotificationController::class, 'destroy'])->whereUuid('id');
    Route::delete('notifications', [NotificationController::class, 'destroyAll']);

    // Módulos financieros: cualquier cuenta (también un administrador usa sus propias finanzas)
    Route::middleware('role:user,admin')->group(function () {
        Route::get('dashboard', DashboardController::class);
        Route::get('statistics', StatisticsController::class);
        Route::get('categories', [CategoryController::class, 'index']);

        Route::get('movements/export', [MovementController::class, 'export']);
        Route::delete('movements', [MovementController::class, 'bulkDestroy']);
        Route::apiResource('movements', MovementController::class)->whereNumber('movement');

        Route::get('goals/{goal}/contributions', [GoalController::class, 'contributions'])->whereNumber('goal');
        Route::post('goals/{goal}/contributions', [GoalController::class, 'contribute'])->whereNumber('goal');
        Route::apiResource('goals', GoalController::class)->whereNumber('goal');

        // Papelera de movimientos y metas (30 días)
        Route::get('trash', [TrashController::class, 'index']);
        Route::delete('trash', [TrashController::class, 'empty']);
        Route::put('trash/{type}/{id}/restore', [TrashController::class, 'restore'])->whereIn('type', ['movements', 'goals'])->whereNumber('id');
        Route::delete('trash/{type}/{id}', [TrashController::class, 'destroy'])->whereIn('type', ['movements', 'goals'])->whereNumber('id');
    });

    // Panel de administración: cada ruta pide un permiso según el rol (App\Support\AdminRoles)
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::get('kpis', [SystemController::class, 'kpis'])->middleware('admin.can:dashboard.view');
        Route::get('stats', [SystemController::class, 'stats'])->middleware('admin.can:stats.view');
        Route::get('system', [SystemController::class, 'system'])->middleware('admin.can:system.view');

        Route::get('users', [AdminUserController::class, 'index'])->middleware('admin.can:users.view');
        Route::get('users/summary', [AdminUserController::class, 'summary'])->middleware('admin.can:users.view');
        Route::get('users/{user}', [AdminUserController::class, 'show'])->whereNumber('user')->middleware('admin.can:users.view');
        Route::put('users/{user}/restore', [AdminUserController::class, 'restore'])->whereNumber('user')->withTrashed()->middleware('admin.can:users.restore');
        Route::delete('users/{user}/force', [AdminUserController::class, 'forceDestroy'])->whereNumber('user')->withTrashed()->middleware('admin.can:users.force_delete');
        Route::put('users/{user}/block', [AdminUserController::class, 'updateBlock'])->whereNumber('user')->middleware('admin.can:users.block');
        Route::put('users/{user}/password', [AdminUserController::class, 'resetPassword'])->whereNumber('user')->middleware('admin.can:users.reset_password');
        Route::delete('users/{user}/data', [AdminUserController::class, 'resetData'])->whereNumber('user')->middleware('admin.can:users.reset_data');
        Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->whereNumber('user')->middleware('admin.can:users.delete');

        // Equipo de administración (solo el administrador supremo)
        Route::get('team', [TeamController::class, 'index'])->middleware('admin.can:admins.manage');
        Route::put('team', [TeamController::class, 'update'])->middleware('admin.can:admins.manage');
    });
});

// Cualquier otra ruta /api/* → 404 en JSON
Route::fallback(fn () => response()->json(['message' => 'Endpoint no encontrado.'], 404));
