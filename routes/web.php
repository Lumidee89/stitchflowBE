<?php

use App\Http\Controllers\Web\AdminAuthController;
use App\Http\Controllers\Web\AdminDashboardController;
use App\Http\Controllers\Web\MarketingController;
use App\Http\Controllers\Web\InvitationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MarketingController::class, 'home'])->name('home');
Route::get('/{page}', [MarketingController::class, 'legal'])->whereIn('page',['privacy','terms','data-retention','backup-recovery','support'])->name('legal');
Route::post('/support', [MarketingController::class, 'support'])->middleware('throttle:5,1')->name('support.submit');
Route::get('/invite/{token}', InvitationController::class)->name('invite.show');
Route::post('/subscribe', [MarketingController::class, 'subscribe'])->middleware('throttle:10,1')->name('subscribe');
Route::get('/subscription/callback', [MarketingController::class, 'callback'])->name('subscription.callback');
Route::post('/paystack/webhook', [MarketingController::class, 'webhook'])->name('paystack.webhook');

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AdminAuthController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [AdminAuthController::class, 'store'])->middleware('throttle:5,1');
});
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
});
