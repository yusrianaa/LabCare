<?php

use App\Http\Controllers\JadwalPenggunaanController;
use App\Http\Controllers\KomputerController;
use App\Http\Controllers\LaboratoriumController;
use Illuminate\Support\Facades\Route;

Route::apiResource('laboratorium', LaboratoriumController::class);
Route::apiResource('komputer', KomputerController::class);
Route::get('jadwal-penggunaan/riwayat', [JadwalPenggunaanController::class, 'history']);
Route::apiResource('jadwal-penggunaan', JadwalPenggunaanController::class);
