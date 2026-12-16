<?php

declare(strict_types=1);

use App\Api\Admin\CapReviewController;
use App\Api\Admin\DeliveryController;
use App\Api\Admin\WalletReviewController;
use Yiisoft\Router\Route;

return [
    Route::post('/admin/caps/{id:[0-9a-f-]{36}}/decide')->action([CapReviewController::class, 'decide'])->name('admin-cap-decide'),
    Route::post('/admin/caps/{id:[0-9a-f-]{36}}/undo')->action([CapReviewController::class, 'undo'])->name('admin-cap-undo'),
    Route::post('/admin/wallets/{id:[0-9a-f-]{36}}/decide')->action([WalletReviewController::class, 'decide'])->name('admin-wallet-decide'),
    Route::post('/admin/wallets/{id:[0-9a-f-]{36}}/suspicious')->action([WalletReviewController::class, 'suspicious'])->name('admin-wallet-suspicious'),
    Route::get('/admin/deliveries')->action([DeliveryController::class, 'index'])->name('admin-deliveries'),
    Route::post('/admin/deliveries/resend')->action([DeliveryController::class, 'resend'])->name('admin-deliveries-resend'),
    Route::post('/admin/companies/{id:[0-9a-f-]{36}}/crm')->action([DeliveryController::class, 'pause'])->name('admin-company-crm'),
];
