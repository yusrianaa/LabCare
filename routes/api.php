<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LabComputerController;
use App\Http\Controllers\Api\LabController;
use App\Http\Controllers\Api\LabScheduleController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ReportExportController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JadwalPenggunaanController;
use App\Http\Controllers\KomputerController;
use App\Http\Controllers\LaboratoriumController;
use Illuminate\Support\Facades\Route;

// Endpoint autentikasi publik
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:5,1');
Route::post('/reset-password', [PasswordResetController::class, 'reset']);

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    // Logout (semua role yang terautentikasi)
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/password', [AuthController::class, 'updatePassword']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);

    // Rute baca (GET) untuk semua role terautentikasi
    Route::middleware('role:admin,petugas_lab,dosen,mahasiswa')->group(function () {
        Route::get('dashboard/statistik', [DashboardController::class, 'statistics']);
        Route::get('dashboard/rekap', [DashboardController::class, 'reports']);

        Route::get('reservations', [ReservationController::class, 'index']);
        Route::get('reservations/{id}', [ReservationController::class, 'show']);

        Route::get('jadwal-penggunaan/riwayat', [JadwalPenggunaanController::class, 'history']);
        Route::get('jadwal-penggunaan', [JadwalPenggunaanController::class, 'index']);
        Route::get('jadwal-penggunaan/{usage_schedule}', [JadwalPenggunaanController::class, 'show']);

        Route::get('laboratorium', [LaboratoriumController::class, 'index']);
        Route::get('laboratorium/{laboratory}', [LaboratoriumController::class, 'show']);

        Route::get('komputer', [KomputerController::class, 'index']);
        Route::get('komputer/{computer}', [KomputerController::class, 'show']);

        Route::get('labs', [LabController::class, 'index']);
        Route::get('labs/{lab}', [LabController::class, 'show']);

        Route::get('lab-computers', [LabComputerController::class, 'index']);
        Route::get('lab-computers/{lab_computer}', [LabComputerController::class, 'show']);

        Route::get('lab-schedules', [LabScheduleController::class, 'index']);
        Route::get('lab-schedules/{lab_schedule}', [LabScheduleController::class, 'show']);
    });

    // Pengajuan reservasi dan jadwal penggunaan (admin, petugas_lab, dosen, mahasiswa)
    Route::middleware('role:admin,petugas_lab,dosen,mahasiswa')->group(function () {
        Route::post('reservations', [ReservationController::class, 'store']);
        Route::post('jadwal-penggunaan', [JadwalPenggunaanController::class, 'store']);
    });

    // Persetujuan reservasi & pengelolaan operasional jadwal/perangkat (admin, petugas_lab)
    Route::middleware('role:admin,petugas_lab')->group(function () {
        Route::get('dashboard/rekap/export/pdf', [ReportExportController::class, 'pdf']);
        Route::get('dashboard/rekap/export/xlsx', [ReportExportController::class, 'xlsx']);
        Route::patch('reservations/{id}/approve', [ReservationController::class, 'approve']);
        Route::patch('reservations/{id}/reject', [ReservationController::class, 'reject']);
        Route::patch('reservations/{id}/complete', [ReservationController::class, 'complete']);

        Route::match(['put', 'patch'], 'jadwal-penggunaan/{usage_schedule}', [JadwalPenggunaanController::class, 'update']);
        Route::delete('jadwal-penggunaan/{usage_schedule}', [JadwalPenggunaanController::class, 'destroy']);

        Route::post('komputer', [KomputerController::class, 'store']);
        Route::match(['put', 'patch'], 'komputer/{computer}', [KomputerController::class, 'update']);
        Route::delete('komputer/{computer}', [KomputerController::class, 'destroy']);

        Route::post('lab-computers', [LabComputerController::class, 'store']);
        Route::match(['put', 'patch'], 'lab-computers/{lab_computer}', [LabComputerController::class, 'update']);
        Route::delete('lab-computers/{lab_computer}', [LabComputerController::class, 'destroy']);

        Route::post('lab-schedules', [LabScheduleController::class, 'store']);
        Route::match(['put', 'patch'], 'lab-schedules/{lab_schedule}', [LabScheduleController::class, 'update']);
        Route::delete('lab-schedules/{lab_schedule}', [LabScheduleController::class, 'destroy']);
    });

    // Manajemen master laboratorium (khusus admin)
    Route::middleware('role:admin')->group(function () {
        Route::get('users', [UserController::class, 'index']);
        Route::post('users', [UserController::class, 'store']);
        Route::put('users/{user}', [UserController::class, 'update']);
        Route::put('users/{user}/reset-password', [UserController::class, 'resetPassword']);

        Route::post('laboratorium', [LaboratoriumController::class, 'store']);
        Route::match(['put', 'patch'], 'laboratorium/{laboratory}', [LaboratoriumController::class, 'update']);
        Route::delete('laboratorium/{laboratory}', [LaboratoriumController::class, 'destroy']);

        Route::post('labs', [LabController::class, 'store']);
        Route::match(['put', 'patch'], 'labs/{lab}', [LabController::class, 'update']);
        Route::delete('labs/{lab}', [LabController::class, 'destroy']);
    });
});