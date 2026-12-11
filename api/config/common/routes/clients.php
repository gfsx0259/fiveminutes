<?php

declare(strict_types=1);

use App\Api\Admin\CompanyCheckController;
use App\Api\Admin\CompanyController;
use App\Api\Admin\ManagerController;
use App\Api\Admin\PipelineController;
use Yiisoft\Router\Route;

return [
    Route::get('/admin/companies')->action([CompanyController::class, 'index'])->name('admin-companies'),
    Route::post('/admin/companies')->action([CompanyController::class, 'create'])->name('admin-company-create'),
    Route::post('/admin/companies/{id:[0-9a-f-]{36}}/invite')->action([CompanyController::class, 'invite'])->name('admin-company-invite'),
    Route::patch('/admin/companies/{id:[0-9a-f-]{36}}')->action([CompanyController::class, 'change'])->name('admin-company-change'),
    Route::post('/admin/companies/{id:[0-9a-f-]{36}}/status')->action([CompanyController::class, 'status'])->name('admin-company-status'),
    Route::post('/admin/companies/{id:[0-9a-f-]{36}}/stage')->action([CompanyController::class, 'stage'])->name('admin-company-stage'),
    Route::post('/admin/companies/{id:[0-9a-f-]{36}}/agreements')->action([CompanyController::class, 'agreement'])->name('admin-company-agreement'),
    Route::post('/admin/companies/{id:[0-9a-f-]{36}}/adjust')->action([CompanyController::class, 'adjust'])->name('admin-company-adjust'),
    Route::post('/admin/companies/{id:[0-9a-f-]{36}}/ask-top-up')->action([CompanyController::class, 'askTopUp'])->name('admin-company-ask-top-up'),
    Route::post('/admin/companies/{id:[0-9a-f-]{36}}/api-key')->action([CompanyController::class, 'issueKey'])->name('admin-company-api-key'),
    Route::delete('/admin/companies/{id:[0-9a-f-]{36}}/members/{member:[0-9a-f-]{36}}')->action([CompanyController::class, 'removeMember'])->name('admin-company-member-remove'),
    Route::post('/admin/companies/{id:[0-9a-f-]{36}}/members/{member:[0-9a-f-]{36}}/reset-2fa')->action([CompanyController::class, 'resetTwoFactor'])->name('admin-company-member-reset-2fa'),
    Route::put('/admin/pipelines/{role:partner|buyer}')->action([PipelineController::class, 'replace'])->name('admin-pipeline-replace'),
    Route::post('/admin/managers')->action([ManagerController::class, 'invite'])->name('admin-manager-invite'),
    Route::patch('/admin/managers/{id:[0-9a-f-]{36}}')->action([ManagerController::class, 'change'])->name('admin-manager-change'),
    Route::delete('/admin/managers/{id:[0-9a-f-]{36}}')->action([ManagerController::class, 'remove'])->name('admin-manager-remove'),
    Route::post('/admin/checks')->action([CompanyCheckController::class, 'mark'])->name('admin-check-mark'),
    Route::delete('/admin/checks/{key:[0-9a-f:-]{73}}')->action([CompanyCheckController::class, 'clear'])->name('admin-check-clear'),
];
