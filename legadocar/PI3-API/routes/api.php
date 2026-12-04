<?php

use Illuminate\Support\Facades\Route;

// Controladores Globais / Autenticação
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\PublicSettingController;

// Controladores do App
use App\Http\Controllers\App\MaintenanceAlertController;
use App\Http\Controllers\App\MaintenanceAttachmentController;
use App\Http\Controllers\App\MaintenanceController;
use App\Http\Controllers\App\OtpController;
use App\Http\Controllers\App\ServiceTypeController as AppServiceTypeController;
use App\Http\Controllers\App\VehicleController;
use App\Http\Controllers\App\VehicleTransferController;
use App\Http\Controllers\App\InviteController;


// Controladores do Painel Administrativo
use App\Http\Controllers\Admin\InternalUsersController;
use App\Http\Controllers\Admin\ServiceTypeController as AdminServiceTypeController;
use App\Http\Controllers\Admin\ServiceTypeFieldController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\Admin\VehicleController as AdminVehicleController;
use App\Http\Controllers\Admin\VehicleTransferController as AdminVehicleTransferController;


/*
|--------------------------------------------------------------------------
| 1. Rotas Públicas (Autenticação, Recuperação & Configurações)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    // Pré-cadastro & Verificação de E-mail
    Route::post('pre-register', [EmailVerificationController::class, 'preRegister'])
        ->middleware('throttle:5,1');
    Route::post('validate-email', [EmailVerificationController::class, 'validateCode'])
        ->middleware('throttle:6,1');

    // Autenticação
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1');

    // Recuperação de Senha
    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:3,1');
    Route::post('validate-reset-code', [AuthController::class, 'validateResetCode'])
        ->middleware('throttle:5,1');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1');
});

Route::prefix('settings')->group(function () {
    Route::get('legal', [PublicSettingController::class, 'legal']);
    Route::get('{key}', [PublicSettingController::class, 'show']);
});

/*
|--------------------------------------------------------------------------
| 2. Rotas Protegidas (auth:api)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:api')->group(function () {

    // --- Sessão & Perfil do Usuário ---
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
    });

    Route::get('me', [AuthController::class, 'me']);
    Route::patch('me', [AuthController::class, 'updateEmail'])
        ->middleware('ensure.otp:email_change');
    Route::delete('me', [AuthController::class, 'destroy'])
        ->middleware('ensure.otp:account_deletion');

    // --- Módulo OTP ---
    Route::prefix('otp')->group(function () {
        Route::post('request', [OtpController::class, 'request'])
            ->middleware('throttle:3,1');
        Route::post('validate', [OtpController::class, 'validateOtp'])
            ->middleware('throttle:5,1');
    });

    // --- Tipos de Serviços (App) ---
    Route::prefix('service-types')->group(function () {
        Route::get('/', [AppServiceTypeController::class, 'index']);
        Route::get('{service_type}/fields', [AppServiceTypeController::class, 'fields']);
    });

    // --- Veículos ---
    Route::apiResource('vehicles', VehicleController::class)
        ->only(['index', 'show', 'store', 'update']);

    Route::delete('vehicles/{vehicle}', [VehicleController::class, 'destroy'])
        ->middleware('ensure.otp:vehicle_deletion');

    Route::prefix('vehicles/{vehicle}')->group(function () {
        // Ações diretas do veículo
        Route::post('change-plate', [VehicleController::class, 'changePlateType'])
            ->middleware('ensure.otp:change_plate_type');
        Route::post('transfers', [VehicleTransferController::class, 'startByOwner']);
        Route::get('maintenances', [MaintenanceController::class, 'byVehicle']);

        // Alertas de Manutenção do Veículo
        Route::get('maintenance-alerts', [MaintenanceAlertController::class, 'byVehicle']);
        Route::apiResource('maintenance-alerts', MaintenanceAlertController::class)
            ->only(['store', 'show', 'update', 'destroy'])
            ->scoped();
    });

    // --- Transferências de Veículos ---
    Route::prefix('transfers')->group(function () {
        Route::get('/', [VehicleTransferController::class, 'index']);
        Route::get('{transfer}', [VehicleTransferController::class, 'show']);
        Route::post('start-by-buyer', [VehicleTransferController::class, 'startByBuyer']);
        Route::post('validate', [VehicleTransferController::class, 'validateCode'])
            ->middleware('throttle:5,1');

        Route::delete('{transfer}', [VehicleTransferController::class, 'cancel']);
    });

    // --- Manutenções & Anexos ---
    Route::apiResource('maintenances', MaintenanceController::class)
        ->only(['index', 'store', 'show']);

    Route::prefix('maintenances')->group(function () {
        Route::post('{maintenance}/attachments', [MaintenanceAttachmentController::class, 'store']);
        Route::get('attachments/{attachment}/download', [MaintenanceAttachmentController::class, 'download'])
            ->name('maintenances.attachments.download');
        Route::delete('attachments/{attachment}', [MaintenanceAttachmentController::class, 'destroy']);
    });

    Route::prefix('invite')->group(function () {
        Route::post('send', [InviteController::class, 'send']);
        Route::post('accept', [InviteController::class, 'accept']);
    });

    // --- Painel Administrativo ---
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::apiResource('internal-users', InternalUsersController::class);
        Route::apiResource('service-types', AdminServiceTypeController::class);

        // --- Configurações do Sistema (Admin) ---
        Route::prefix('settings')->group(function () {
            // Listar em lote (por ?group=legal ou ?keys[]=terms_of_use&keys[]=privacy_policy)
            Route::get('/', [AdminSettingController::class, 'index']);

            // Atualizar múltiplas configurações em lote (PUT /api/admin/settings/batch)
            Route::put('/batch', [AdminSettingController::class, 'batchUpdate']);
        });

        Route::prefix('service-types/{service_type}/fields')->scopeBindings()->group(function () {
            Route::get('/', [ServiceTypeFieldController::class, 'index']);
            Route::post('/', [ServiceTypeFieldController::class, 'batchStore']);
            Route::put('/', [ServiceTypeFieldController::class, 'batchUpdate']);
            Route::patch('{field}/disable', [ServiceTypeFieldController::class, 'disable']);
            Route::patch('{field}/enable', [ServiceTypeFieldController::class, 'enable']);
        });

        Route::prefix('audit-logs')->group(function () {
            Route::get('/', [AuditLogController::class, 'index']);
            Route::get('{audit_log}', [AuditLogController::class, 'show']);
        });

        Route::prefix('users')->group(function () {
            Route::get('/', [UsersController::class, 'index']);
            Route::get('{user}', [UsersController::class, 'show']);
        });

        Route::prefix('vehicles')->group(function () {
            Route::get('/', [AdminVehicleController::class, 'index']);
            Route::get('{vehicle}', [AdminVehicleController::class, 'show']);
        });

        Route::prefix('transfers')->group(function () {
            Route::get('/', [AdminVehicleTransferController::class, 'index']);
            Route::get('{transfer}', [AdminVehicleTransferController::class, 'show']);
            Route::post('{transfer}/mediate-complete', [AdminVehicleTransferController::class, 'mediateComplete']);
        });
    });
});
