<?php

use App\Http\Controllers\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::get('/schedule', [ScheduleController::class, 'index']);
Route::get('/activities', [ScheduleController::class, 'activities']);
