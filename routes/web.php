<?php

use App\Http\Controllers\Dev\DesignSystemController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'home')->name('home');

Route::get('_design', DesignSystemController::class)->name('dev.design-system');
