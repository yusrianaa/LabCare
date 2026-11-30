<?php

use App\Http\Controllers\Api\LabComputerController;
use App\Http\Controllers\Api\LabController;
use App\Http\Controllers\Api\LabScheduleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JadwalPenggunaanController;
use App\Http\Controllers\KomputerController;
use App\Http\Controllers\LaboratoriumController;
use Illuminate\Support\Facades\Route;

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