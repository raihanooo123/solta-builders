<?php

use App\Http\Controllers\Admin\LeadAttachmentController;
use App\Http\Controllers\Dev\DesignSystemController;
use App\Http\Controllers\Site\AreaController;
use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\CoverageCheckController;
use App\Http\Controllers\Site\EstimateController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\PlaceholderPageController;
use App\Http\Controllers\Site\QuoteController;
use App\Http\Controllers\Site\SeoFilesController;
use App\Http\Controllers\Site\ServiceController;
use App\Http\Middleware\PlaceholderPage;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('robots.txt', [SeoFilesController::class, 'robots'])->name('robots');
Route::get('sitemap.xml', [SeoFilesController::class, 'sitemap'])->name('sitemap');

Route::get('_design', DesignSystemController::class)->name('dev.design-system');

Route::get('services', [ServiceController::class, 'index'])->name('services.index');
Route::get('services/{service:slug}', [ServiceController::class, 'show'])->name('services.show');
Route::get('areas', [AreaController::class, 'index'])->name('areas.index');
Route::get('areas/{area:slug}', [AreaController::class, 'show'])->name('areas.show');

Route::post('coverage-check', CoverageCheckController::class)->middleware('throttle:coverage')->name('coverage.check');
Route::get('estimate', [EstimateController::class, 'show'])->name('estimate.show');
Route::post('estimate', [EstimateController::class, 'calculate'])->middleware('throttle:estimate')->name('estimate.calculate');
Route::get('quote', [QuoteController::class, 'create'])->name('quote.create');
Route::post('quote', [QuoteController::class, 'store'])
    ->middleware([HandlePrecognitiveRequests::class, 'throttle:quote'])
    ->name('quote.store');
Route::get('quote/thanks', [QuoteController::class, 'thanks'])->name('quote.thanks');
Route::get('contact', ContactController::class)->name('contact');

// Lead files from the new-lead email: signed link plus a signed-in admin.
Route::get('admin/lead-attachments/{media}', LeadAttachmentController::class)->name('admin.lead-attachments.show');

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
    });

// Keep last: legal and content pages live at the root (e.g. /privacy-notice).
Route::get('{page:slug}', PageController::class)
    ->where('page', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('pages.show');
