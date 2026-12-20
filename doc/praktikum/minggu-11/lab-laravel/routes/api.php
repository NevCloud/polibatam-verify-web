<?php

use Illuminate\Support\Facades\Route;
use Lab\LabController;

// LAB ONLY - jangan dipasang di aplikasi produksi
Route::get('/lab/vulnerable-search', [LabController::class, 'vulnerableSearch']);
Route::get('/lab/safe-search', [LabController::class, 'safeSearch']);
Route::get('/lab/builder-search', [LabController::class, 'builderSearch']);
Route::get('/lab/eloquent-search', [LabController::class, 'eloquentSearch']);
Route::get('/lab/whereraw-search', [LabController::class, 'whereRawSearch']);
