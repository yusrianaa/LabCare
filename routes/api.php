<?php

use App\Http\Controllers\Api\LabComputerController;
use App\Http\Controllers\Api\LabController;
use App\Http\Controllers\Api\LabScheduleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JadwalPenggunaanController;
use App\Http\Controllers\KomputerController;
use App\Http\Controllers\LaboratoriumController;
Use App\Http\Controllers\Api\ReservationController;
use Illuminate\Support\Facades\Route;

Route::get('reservations', [ReservationController::class, 'index']);
Route::post('reservations', [ReservationController::class, 'store']);
Route::get('reservations/{id}', [ReservationController::class, 'show']);
Route::patch('reservations/{id}/approve', [ReservationController::class, 'approve']);
Route::patch('reservations/{id}/reject', [ReservationController::class, 'reject']);
Route::patch('reservations/{id}/complete', [ReservationController::class, 'complete']);

// Statistik dan rekap dashboard
Route::get('dashboard/statistik', [DashboardController::class, 'statistics']);
Route::get('dashboard/rekap', [DashboardController::class, 'reports']);

// CRUD Laboratorium
Route::apiResource('laboratorium', LaboratoriumController::class);

// CRUD Komputer
Route::apiResource('komputer', KomputerController::class);

// Riwayat Jadwal Penggunaan
Route::get(
    'jadwal-penggunaan/riwayat',
    [JadwalPenggunaanController::class, 'history']
);

// CRUD Jadwal Penggunaan
Route::apiResource('jadwal-penggunaan', JadwalPenggunaanController::class);

// Giliran 2: CRUD Entitas Master (Api)
Route::apiResource('labs', LabController::class);
Route::apiResource('lab-computers', LabComputerController::class);
Route::apiResource('lab-schedules', LabScheduleController::class);