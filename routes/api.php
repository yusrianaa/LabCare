<?php

use App\Http\Controllers\LaboratoriumController;
use App\Http\Controllers\KomputerController;
use Illuminate\Support\Facades\Route;

Route::apiResource('laboratorium', LaboratoriumController::class);
Route::apiResource('komputer', KomputerController::class);
