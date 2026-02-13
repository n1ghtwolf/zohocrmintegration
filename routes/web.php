<?php

use App\Http\Controllers\Api\CrmController;
use App\Http\Controllers\Crm\OAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('crm');
});

Route::prefix('crm/auth')->group(function () {
    Route::get('redirect', [OAuthController::class, 'redirect'])->name('crm.auth.redirect');
    Route::get('callback', [OAuthController::class, 'callback'])->name('crm.auth.callback');
});

Route::prefix('crm')->group(function () {
    Route::post('deals', [CrmController::class, 'store'])->name('crm.deals.store');
    Route::get('deal-stages', [CrmController::class, 'dealStages'])->name('crm.deal-stages');
    Route::get('auth-status', [CrmController::class, 'authStatus'])->name('crm.auth-status');
});
