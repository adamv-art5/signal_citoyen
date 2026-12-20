<?php

use App\Http\Controllers\Api\SignalementMapController;
use Illuminate\Support\Facades\Route;

Route::get('/signalements', [SignalementMapController::class, 'index'])->name('api.signalements');