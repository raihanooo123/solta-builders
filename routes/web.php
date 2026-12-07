<?php

use App\Http\Controllers\Admin\LeadAttachmentController;
use App\Http\Controllers\Admin\RevealPreviewController;
use App\Http\Controllers\Admin\ReviewPhotoController;
use App\Http\Controllers\Dev\DesignSystemController;
use App\Http\Controllers\Site\AreaController;
use App\Http\Controllers\Site\CallbackController;
use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\CoverageCheckController;
use App\Http\Controllers\Site\EstimateController;
use App\Http\Controllers\Site\GuideController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\InsuranceCertificateController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\ProjectController;
use App\Http\Controllers\Site\ProtectionController;
use App\Http\Controllers\Site\QuoteController;
use App\Http\Controllers\Site\ReviewController;
use App\Http\Controllers\Site\SeoFilesController;
use App\Http\Controllers\Site\ServiceController;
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
Route::post('estimate/email', [EstimateController::class, 'email'])->middleware('throttle:estimate-email')->name('estimate.email');
Route::get('quote', [QuoteController::class, 'create'])->name('quote.create');
Route::post('quote', [QuoteController::class, 'store'])
    ->middleware([HandlePrecognitiveRequests::class, 'throttle:quote'])
    ->name('quote.store');
Route::get('quote/thanks', [QuoteController::class, 'thanks'])->name('quote.thanks');
Route::get('contact', ContactController::class)->name('contact');
Route::post('callback', CallbackController::class)->middleware('throttle:callback')->name('callback.store');

// Lead files from the new-lead email: signed link plus a signed-in admin.
Route::get('admin/lead-attachments/{media}', LeadAttachmentController::class)->name('admin.lead-attachments.show');

// X-ray Reveal preview from the admin editor: signed link plus a signed-in admin.
Route::get('admin/x-ray-preview/{project}', RevealPreviewController::class)->name('admin.reveal-preview');

Route::get('admin/review-photos/{media}', ReviewPhotoController::class)->name('admin.review-photos.show');

Route::get('reviews', [ReviewController::class, 'index'])->name('reviews.index');
Route::get('review/thanks', [ReviewController::class, 'thanks'])->name('reviews.thanks');
Route::get('review/{token}', [ReviewController::class, 'create'])->middleware('throttle:review-link')->name('reviews.create');
Route::post('review/{token}', [ReviewController::class, 'store'])->middleware('throttle:review')->name('reviews.store');

Route::get('your-protection', ProtectionController::class)->name('protection.index');
// A current policy's certificate, only when the owner has made it public (served from the private disk).
Route::get('insurance/{policy}/certificate', InsuranceCertificateController::class)->whereNumber('policy')->name('insurance.certificate');

Route::get('guides', [GuideController::class, 'index'])->name('guides.index');
Route::get('guides/{guide:slug}', [GuideController::class, 'show'])->name('guides.show');

Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('projects/{project:slug}', [ProjectController::class, 'show'])->name('projects.show');

// Keep last: legal and content pages live at the root (e.g. /privacy-notice).
Route::get('{page:slug}', PageController::class)
    ->where('page', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('pages.show');
