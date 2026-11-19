<?php

use App\Http\Controllers\Dev\DesignSystemController;
use App\Http\Controllers\Site\AreaController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PlaceholderPageController;
use App\Http\Controllers\Site\ServiceController;
use App\Http\Middleware\PlaceholderPage;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('_design', DesignSystemController::class)->name('dev.design-system');

Route::get('services', [ServiceController::class, 'index'])->name('services.index');
Route::get('services/{service:slug}', [ServiceController::class, 'show'])->name('services.show');
Route::get('areas', [AreaController::class, 'index'])->name('areas.index');
Route::get('areas/{area:slug}', [AreaController::class, 'show'])->name('areas.show');

/*
| Placeholder pages: real URLs for the menus, served as noindex placeholders
| (and 404 in production) until each page is built. Move a route out of this
| group when its real controller replaces the placeholder.
*/
Route::middleware(PlaceholderPage::class)
    ->controller(PlaceholderPageController::class)
    ->group(function (): void {
        Route::get('projects', 'projects')->name('projects.index');
        Route::get('projects/{project:slug}', 'project')->name('projects.show');
        Route::get('quote', 'quote')->name('quote.create');
        Route::get('contact', 'contact')->name('contact');

        // Keep last: legal and content pages live at the root (e.g. /privacy-notice).
        Route::get('{page:slug}', 'page')
            ->where('page', '[a-z0-9]+(?:-[a-z0-9]+)*')
            ->name('pages.show');
    });
