<?php

declare(strict_types=1);

use App\Api\Admin\FailedMessageController;
use App\Api\LeadController;
use Yiisoft\Router\Route;

return [
    Route::post('/leads/{uuid:[0-9a-f-]{36}}/reopen')->action([LeadController::class, 'reopen'])->name('lead-reopen'),
    Route::get('/admin/failed-messages')->action([FailedMessageController::class, 'index'])->name('admin-failed-messages'),
    Route::post('/admin/failed-messages/{id:[0-9a-f-]{36}}/retry')->action([FailedMessageController::class, 'retry'])->name('admin-failed-message-retry'),
];
