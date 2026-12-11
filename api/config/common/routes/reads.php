<?php

declare(strict_types=1);

use App\Api\Admin\ReadController;
use Yiisoft\Router\Route;

return [
    Route::get('/admin/days')->action([ReadController::class, 'days'])->name('admin-days'),
    Route::get('/admin/ledger')->action([ReadController::class, 'ledger'])->name('admin-ledger'),
    Route::get('/admin/stock')->action([ReadController::class, 'stock'])->name('admin-stock'),
    Route::post('/admin/stock/{lot:[0-9a-f]{24}}/sale')->action([ReadController::class, 'sell'])->name('admin-stock-sale'),
    Route::post('/admin/stock/{lot:[0-9a-f]{24}}/expire')->action([ReadController::class, 'expire'])->name('admin-stock-expire'),
    Route::get('/admin/activity')->action([ReadController::class, 'activity'])->name('admin-activity'),
    Route::post('/admin/activity/export')->action([ReadController::class, 'export'])->name('admin-activity-export'),
    Route::get('/admin/report')->action([ReadController::class, 'report'])->name('admin-report'),
];
