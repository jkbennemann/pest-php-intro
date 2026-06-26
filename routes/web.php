<?php

declare(strict_types=1);

use App\Http\Controllers\PlanController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/plans'));

Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
