<?php

use App\Http\Controllers\PurchasePlanPdfController;
use App\Http\Controllers\PurchaseRequestPacketController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard/purchase-requests/{purchaseRequest}/packet', PurchaseRequestPacketController::class)
    ->middleware('auth')
    ->name('purchase-requests.packet');

Route::get('/dashboard/purchase-plans/{purchasePlan}/pdf', PurchasePlanPdfController::class)
    ->middleware('auth')
    ->name('purchase-plans.pdf');
