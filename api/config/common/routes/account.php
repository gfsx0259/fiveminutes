<?php

declare(strict_types=1);

use App\Api\MarketController;
use App\Api\NotificationController;
use App\Api\ProfileController;
use Yiisoft\Router\Route;

return [
    Route::get('/notifications')->action([NotificationController::class, 'index'])->name('notifications'),
    Route::post('/notifications/read')->action([NotificationController::class, 'read'])->name('notifications-read'),
    Route::get('/profile')->action([ProfileController::class, 'show'])->name('profile'),
    Route::put('/profile')->action([ProfileController::class, 'update'])->name('profile-update'),
    Route::put('/presets/{id:[0-9a-f-]{36}}')->action([MarketController::class, 'updatePreset'])->name('preset-update'),
    Route::post('/presets/{id:[0-9a-f-]{36}}/archive')->action([MarketController::class, 'archivePreset'])->name('preset-archive'),
    Route::post('/presets/{id:[0-9a-f-]{36}}/restore')->action([MarketController::class, 'restorePreset'])->name('preset-restore'),
    Route::patch('/orders/{id:[0-9a-f-]{36}}')->action([MarketController::class, 'editOrder'])->name('order-edit'),
    Route::post('/offers/{id:[0-9a-f-]{36}}/cancel')->action([MarketController::class, 'cancelOffer'])->name('offer-cancel'),
];
