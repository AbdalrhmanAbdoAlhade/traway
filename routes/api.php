<?php

use App\Http\Controllers\Api\V1\ActivationController;
use App\Http\Controllers\Api\V1\Admin\PartnerRequestController as AdminPartnerRequestController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\PartnerRequestController;
use App\Http\Controllers\Api\V1\PasswordController;
use App\Http\Controllers\Api\V1\Admin\EmployeeController as AdminEmployeeController;
use App\Http\Controllers\Api\V1\Admin\EmployeeRoleController as AdminEmployeeRoleController;
use App\Http\Controllers\Api\V1\EmployeeController as PartnerEmployeeController;
use App\Http\Controllers\Api\V1\EmployeeRoleController as PartnerEmployeeRoleController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
        Route::post('forgot-password', [PasswordController::class, 'forgot'])->middleware('throttle:5,1');
        Route::post('reset-password', [PasswordController::class, 'reset'])->middleware('throttle:5,1');

        Route::get('activate/{token}', [ActivationController::class, 'show']);
        Route::post('activate', [ActivationController::class, 'activate'])->middleware('throttle:10,1');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
        });
    });

    Route::post('partner-requests', [PartnerRequestController::class, 'store'])->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
        Route::get('partner-requests', [AdminPartnerRequestController::class, 'index']);
        Route::get('partner-requests/{partnerRequest}', [AdminPartnerRequestController::class, 'show']);
        Route::post('partner-requests/{partnerRequest}/approve', [AdminPartnerRequestController::class, 'approve']);
        Route::post('partner-requests/{partnerRequest}/reject', [AdminPartnerRequestController::class, 'reject']);
    });

    Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('employees', [AdminEmployeeController::class, 'index'])->middleware('permission:employees,view');
    Route::post('employees', [AdminEmployeeController::class, 'store'])->middleware('permission:employees,add');
    Route::get('employees/{employee}', [AdminEmployeeController::class, 'show'])->middleware('permission:employees,view');
    Route::put('employees/{employee}', [AdminEmployeeController::class, 'update'])->middleware('permission:employees,edit');
    Route::post('employees/{employee}/suspend', [AdminEmployeeController::class, 'suspend'])->middleware('permission:employees,edit');
    Route::post('employees/{employee}/activate', [AdminEmployeeController::class, 'activate'])->middleware('permission:employees,edit');
    Route::post('employees/{employee}/resend-invitation', [AdminEmployeeController::class, 'resendInvitation']);
    Route::delete('employees/{employee}', [AdminEmployeeController::class, 'destroy'])->middleware('permission:employees,delete');

    Route::get('roles', [AdminEmployeeRoleController::class, 'index'])->middleware('permission:roles,view');
    Route::post('roles', [AdminEmployeeRoleController::class, 'store'])->middleware('permission:roles,add');
    Route::get('roles/{employeeRole}', [AdminEmployeeRoleController::class, 'show'])->middleware('permission:roles,view');
    Route::put('roles/{employeeRole}', [AdminEmployeeRoleController::class, 'update'])->middleware('permission:roles,edit');
    Route::delete('roles/{employeeRole}', [AdminEmployeeRoleController::class, 'destroy'])->middleware('permission:roles,delete');
});

Route::middleware(['auth:sanctum', 'role:company_owner,hotel_owner'])->prefix('partner')->group(function () {
    Route::get('employees', [PartnerEmployeeController::class, 'index']);
    Route::post('employees', [PartnerEmployeeController::class, 'store']);
    Route::get('employees/{employee}', [PartnerEmployeeController::class, 'show']);
    Route::put('employees/{employee}', [PartnerEmployeeController::class, 'update']);
    Route::post('employees/{employee}/suspend', [PartnerEmployeeController::class, 'suspend']);
    Route::post('employees/{employee}/activate', [PartnerEmployeeController::class, 'activate']);
    Route::post('employees/{employee}/resend-invitation', [PartnerEmployeeController::class, 'resendInvitation']);
    Route::delete('employees/{employee}', [PartnerEmployeeController::class, 'destroy']);

    Route::get('roles', [PartnerEmployeeRoleController::class, 'index']);
    Route::post('roles', [PartnerEmployeeRoleController::class, 'store']);
    Route::get('roles/{employeeRole}', [PartnerEmployeeRoleController::class, 'show']);
    Route::put('roles/{employeeRole}', [PartnerEmployeeRoleController::class, 'update']);
    Route::delete('roles/{employeeRole}', [PartnerEmployeeRoleController::class, 'destroy']);
});

});
