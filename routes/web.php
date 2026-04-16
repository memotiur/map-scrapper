<?php

use App\Http\Controllers\DataTestController;
use App\Http\Controllers\MapScraperController;
use App\Http\Controllers\LeadsController;
use App\Http\Controllers\ScraperController;
use App\Http\Controllers\WebsitePerformancesController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - LeadGen Pro
|--------------------------------------------------------------------------
*/

// --- SECTION 1: SCRAPER (Search & Live View) ---
// Ei page-e search hobe ebong Google Maps theke data scrap shuru hobe
Route::get('/', [MapScraperController::class, 'index'])->name('scraper.index');

// Scraping shuru korar post request
Route::any('/scrape/start', [MapScraperController::class, 'startScraping'])->name('scrape.start');


// --- SECTION 2: LEADS MANAGEMENT (Filter, Paginate & Deep Sync) ---
Route::prefix('leads')->group(function () {

    // Lead management page jekhane filter ebong pagination thakbe
    Route::get('/manage', [LeadsController::class, 'index'])->name('leads.manage');

    // AJAX diye live data fetch korar jonno (Live stream-er jonno lagbe)
    Route::get('/fetch', [LeadsController::class, 'fetch'])->name('leads.fetch');

    // Website theke Email/Social link extract korar Deep Sync route
    Route::post('/deep-sync/{id}', [LeadsController::class, 'deepSync'])->name('leads.deep-sync');

    // Data CSV hishebe download korar jonno
    Route::get('/export', [LeadsController::class, 'exportCSV'])->name('leads.export');

    Route::get('/view/{id}', [LeadsController::class, 'show'])->name('leads.view');
});



//WEBSITE PERFORMANCE AUDIT TESTING ROUTE (For Development Purpose Only)
// রিপোর্ট ভিউ করার জন্য নতুন রাউট
Route::get('/report/generate', [WebsitePerformancesController::class, 'reportInput'])->name('website.report.input');
Route::post('/report/process', [WebsitePerformancesController::class, 'processReport'])->name('website.report.process');
Route::get('/report/view/{id}', [WebsitePerformancesController::class, 'viewReport'])->name('website.report.view');



Route::get('/test', [DataTestController::class, 'starstScraping']);
Route::any('/analyze', [ScraperController::class, 'analyzeUrl'])->name('website.analyze');
