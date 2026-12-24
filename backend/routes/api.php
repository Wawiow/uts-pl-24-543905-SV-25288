<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MotorController;
use App\Http\Controllers\RentalRequestController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        return response()->json($request->user());
    });

    // Motor dapat dilihat oleh admin dan user
    Route::get('/motors', [MotorController::class, 'index']);
    Route::get('/motors/{motor}', [MotorController::class, 'show']);

    // Pengajuan milik user yang sedang login
    Route::get('/rental-requests', [RentalRequestController::class, 'index']);
    Route::post('/rental-requests', [RentalRequestController::class, 'store']);

    // Khusus admin
    Route::middleware('admin')->group(function () {

        // CRUD motor
        Route::post('/motors', [MotorController::class, 'store']);
        Route::put('/motors/{motor}', [MotorController::class, 'update']);
        Route::patch('/motors/{motor}', [MotorController::class, 'update']);
        Route::delete('/motors/{motor}', [MotorController::class, 'destroy']);

        // Pengelolaan pengajuan sewa
        Route::get('/admin/rental-requests', [RentalRequestController::class, 'adminIndex']);
        Route::patch('/admin/rental-requests/{rentalRequest}/approve', [RentalRequestController::class, 'approve']);
        Route::patch('/admin/rental-requests/{rentalRequest}/reject', [RentalRequestController::class, 'reject']);
    });
});