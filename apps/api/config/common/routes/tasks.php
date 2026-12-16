<?php

declare(strict_types=1);

use App\Api\Admin\TaskController;
use Yiisoft\Router\Route;

return [
    Route::get('/admin/tasks')->action([TaskController::class, 'index'])->name('admin-tasks'),
    Route::post('/admin/tasks/{id:[0-9a-f-]{36}}/take')->action([TaskController::class, 'take'])->name('admin-task-take'),
    Route::post('/admin/tasks/{id:[0-9a-f-]{36}}/finish')->action([TaskController::class, 'finish'])->name('admin-task-finish'),
    Route::post('/admin/tasks/{id:[0-9a-f-]{36}}/hand-over')->action([TaskController::class, 'handOver'])->name('admin-task-hand-over'),
];
