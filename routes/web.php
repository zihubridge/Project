<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\Web\SwapPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SwapPageController::class, 'index'])->name('home');
Route::get('/swap', [SwapPageController::class, 'index'])->name('swap.index');
Route::get('/history', [SwapPageController::class, 'history'])->name('swap.history');
Route::get('/pairs', [SwapPageController::class, 'pairs'])->name('swap.pairs');
// Pair landing pages like /swap/btc-to-usdt. A swap UUID is hex, so it never contains "-to-".
Route::get('/swap/{pair}', [SwapPageController::class, 'pair'])
    ->where('pair', '[a-z0-9]+(?:-[a-z0-9]+)*-to-[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('swap.pair');
Route::get('/swap/{uuid}', [SwapPageController::class, 'show'])->name('swap.show');

Route::view('/privacy', 'pages.privacy')->name('privacy');
Route::view('/terms', 'pages.terms')->name('terms');
Route::view('/about', 'pages.about')->name('about');
Route::view('/contact', 'pages.contact')->name('contact');

Route::post('/contact', [ContactController::class, 'send'])
    ->middleware('throttle:contact-form')
    ->name('contact.send');

Route::get('/sitemap.xml', function () {
    $pages = [
        ['url' => url('/'), 'freq' => 'daily', 'priority' => '1.0'],
        ['url' => route('about'), 'freq' => 'monthly', 'priority' => '0.7'],
        ['url' => route('contact'), 'freq' => 'monthly', 'priority' => '0.6'],
        ['url' => route('whitepaper'), 'freq' => 'monthly', 'priority' => '0.6'],
        ['url' => route('privacy'), 'freq' => 'yearly', 'priority' => '0.3'],
        ['url' => route('terms'), 'freq' => 'yearly', 'priority' => '0.3'],
        ['url' => route('swap.pairs'), 'freq' => 'weekly', 'priority' => '0.7'],
    ];
    // Only pairs that can be quoted right now. Pairs hit by a provider outage (e.g. XLM while
    // NEAR Intents is down) drop out and come back automatically when the provider is up again.
    foreach (app(\App\Services\Swap\SwapPairCatalog::class)->available() as $pair) {
        $pages[] = ['url' => $pair['url'], 'freq' => 'daily', 'priority' => '0.8'];
    }
    $lastmod = now()->toDateString();

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($pages as $p) {
        $xml .= '  <url><loc>' . e($p['url']) . '</loc><lastmod>' . $lastmod . '</lastmod>'
            . '<changefreq>' . $p['freq'] . '</changefreq><priority>' . $p['priority'] . '</priority></url>' . "\n";
    }
    $xml .= '</urlset>' . "\n";

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8'])
        ->header('Cache-Control', 'public, max-age=3600');
})->name('sitemap');

Route::view('/whitepaper', 'pages.whitepaper')->name('whitepaper');

/* ==========================================================================
   Admin Operations Console Routes
   ========================================================================== */

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminBlockchainController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminFeeController;
use App\Http\Controllers\Admin\AdminListingController;
use App\Http\Controllers\Admin\AdminRevenueController;
use App\Http\Controllers\Admin\AdminRoutingController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminSwapController;
use App\Http\Controllers\Admin\AdminTokenController;

Route::prefix('admin')->name('admin.')->group(function () {
    // Unauthenticated OTP Authentication
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'sendOtp'])->middleware('throttle:10,1')->name('login.send');
    Route::get('/login/verify', [AdminAuthController::class, 'showVerifyForm'])->name('login.verify');
    Route::post('/login/verify', [AdminAuthController::class, 'verifyOtp'])->middleware('throttle:15,1')->name('login.verify.post');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    // Protected Operations Console
    Route::middleware('admin.auth')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Swap Management
        Route::get('/swaps', [AdminSwapController::class, 'index'])->name('swaps.index');
        Route::get('/swaps/{uuid}', [AdminSwapController::class, 'show'])->name('swaps.show');

        // Revenue Accounting
        Route::get('/revenue', [AdminRevenueController::class, 'index'])->name('revenue.index');
        Route::get('/revenue/export', [AdminRevenueController::class, 'export'])->name('revenue.export');

        // Platform Fees
        Route::get('/platform-fees', [AdminFeeController::class, 'index'])->name('fees.index');
        Route::post('/platform-fees', [AdminFeeController::class, 'update'])->name('fees.update');

        // Blockchains
        Route::get('/blockchains', [AdminBlockchainController::class, 'index'])->name('blockchains.index');
        Route::get('/blockchains/{id}/edit', [AdminBlockchainController::class, 'edit'])->name('blockchains.edit');
        Route::put('/blockchains/{id}', [AdminBlockchainController::class, 'update'])->name('blockchains.update');

        // Token Catalog
        Route::get('/tokens', [AdminTokenController::class, 'index'])->name('tokens.index');
        Route::get('/tokens/create', [AdminTokenController::class, 'create'])->name('tokens.create');
        Route::post('/tokens', [AdminTokenController::class, 'store'])->name('tokens.store');
        Route::get('/tokens/{id}/edit', [AdminTokenController::class, 'edit'])->name('tokens.edit');
        Route::put('/tokens/{id}', [AdminTokenController::class, 'update'])->name('tokens.update');

        // Token Listing Pipeline
        Route::get('/listings', [AdminListingController::class, 'index'])->name('listings.index');
        Route::get('/listings/{id}', [AdminListingController::class, 'show'])->name('listings.show');
        Route::put('/listings/{id}/status', [AdminListingController::class, 'updateStatus'])->name('listings.updateStatus');

        // Universal Fallback Routing Engine
        Route::get('/routing', [AdminRoutingController::class, 'index'])->name('routing.index');
        Route::get('/routing/create', [AdminRoutingController::class, 'create'])->name('routing.create');
        Route::post('/routing', [AdminRoutingController::class, 'store'])->name('routing.store');
        Route::get('/routing/{id}/edit', [AdminRoutingController::class, 'edit'])->name('routing.edit');
        Route::put('/routing/{id}', [AdminRoutingController::class, 'update'])->name('routing.update');
        Route::post('/routing/{id}/toggle', [AdminRoutingController::class, 'toggle'])->name('routing.toggle');
        Route::delete('/routing/{id}', [AdminRoutingController::class, 'destroy'])->name('routing.destroy');

        // System Settings & Governance
        Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings/admins', [AdminSettingsController::class, 'storeAdmin'])->name('settings.storeAdmin');
        Route::post('/settings/admins/{id}/toggle', [AdminSettingsController::class, 'toggleAdminStatus'])->name('settings.toggleAdmin');
    });
});
