<?php

use App\Http\Controllers\LaboratoriumController;
use App\Http\Controllers\KomputerController;
use App\Http\Controllers\JadwalPenggunaanController;
use Illuminate\Support\Facades\Route;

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