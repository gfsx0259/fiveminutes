<?php

declare(strict_types=1);

use App\Api\ApiKeyController;
use App\Api\CrmAdapterController;
use App\Api\CrmConnectionController;
use App\Api\FundsController;
use App\Api\HealthController;
use App\Api\IdentityController;
use App\Api\ImpersonationController;
use App\Api\IntegrationController;
use App\Api\LeadController;
use App\Api\MarketController;
use App\Api\OrganizationController;
use App\Api\PostbackController;
use App\Api\RegistrationController;
use App\Api\SecondFactorGate;
use App\Api\SessionController;
use App\Api\TeamController;
use App\Api\UserController;
use App\Api\WalletController;
use Yiisoft\Router\Group;
use Yiisoft\Router\Route;

return [
    Group::create()->routes(
        Route::get('/health')->action([HealthController::class, 'index'])->name('health'),
        Route::get('/ready')->action([HealthController::class, 'ready'])->name('ready'),
        Route::post('/user/registration')->action([RegistrationController::class, 'create'])->name('user-registration'),
        Route::get('/session')->action([SessionController::class, 'show'])->name('session'),
        Route::get('/identity/settings-flow')->action([IdentityController::class, 'settingsFlow'])->name('identity-settings-flow'),
        Route::post('/identity/settings')->action([IdentityController::class, 'updateSettings'])->name('identity-settings-update'),
        Route::get('/identity/sessions')->action([IdentityController::class, 'sessions'])->name('identity-sessions'),
        Route::delete('/identity/sessions/others')->action([IdentityController::class, 'revokeOtherSessions'])->name('identity-sessions-others'),
        Route::delete('/identity/sessions/{id}')->action([IdentityController::class, 'revokeSession'])->name('identity-session-revoke'),
        Route::post('/v1/lead')->action([LeadController::class, 'create'])->name('lead-create'),
        Route::get('/v1/lead')->action([LeadController::class, 'postback'])->name('lead-postback'),
        Route::post('/v1/leads/csv')->action([LeadController::class, 'importCsv'])->name('lead-csv'),
    ),
    // The cabinet. A person who owes a second factor gets no further than the session and the profile above.
    Group::create()->middleware(SecondFactorGate::class)->routes(
        Route::get('/users')->action([UserController::class, 'index'])->name('users'),
        Route::get('/team')->action([TeamController::class, 'index'])->name('team'),
        Route::get('/team/events')->action([TeamController::class, 'events'])->name('team-events'),
        Route::post('/team/owner')->action([TeamController::class, 'handOver'])->name('team-owner'),
        Route::post('/team')->action([TeamController::class, 'invite'])->name('team-invite'),
        Route::post('/team/{id:[0-9a-f-]{36}}/renew')->action([TeamController::class, 'renew'])->name('team-renew'),
        Route::put('/team/{id:[0-9a-f-]{36}}')->action([TeamController::class, 'update'])->name('team-update'),
        Route::delete('/team/{id:[0-9a-f-]{36}}')->action([TeamController::class, 'remove'])->name('team-remove'),
        Route::post('/team/units')->action([TeamController::class, 'createUnit'])->name('team-unit-create'),
        Route::patch('/team/units/{id:[0-9a-f-]{36}}')->action([TeamController::class, 'renameUnit'])->name('team-unit-rename'),
        Route::put('/team/units/{id:[0-9a-f-]{36}}/parent')->action([TeamController::class, 'moveUnit'])->name('team-unit-move'),
        Route::delete('/team/units/{id:[0-9a-f-]{36}}')->action([TeamController::class, 'removeUnit'])->name('team-unit-remove'),
        Route::put('/team/units/{id:[0-9a-f-]{36}}/budget')->action([TeamController::class, 'limitBudget'])->name('team-unit-budget'),
        Route::get('/team/units/{id:[0-9a-f-]{36}}/budget')->action([TeamController::class, 'budgetHistory'])->name('team-unit-budget-history'),
        Route::put('/team/orders/{id:[0-9a-f-]{36}}')->action([TeamController::class, 'moveOrder'])->name('team-order-move'),
        Route::post('/exports')->action([TeamController::class, 'export'])->name('export'),
        Route::get('/users/{id:[0-9a-f-]{36}}/team')->action([TeamController::class, 'partnerTeam'])->name('user-team'),
        Route::delete('/users/{id:[0-9a-f-]{36}}/team/{member:[0-9a-f-]{36}}')->action([TeamController::class, 'removePartnerMember'])->name('user-team-remove'),
        Route::post('/impersonate')->action([ImpersonationController::class, 'start'])->name('impersonate-start'),
        Route::delete('/impersonate')->action([ImpersonationController::class, 'stop'])->name('impersonate-stop'),
        Route::post('/organization/markup')->action([OrganizationController::class, 'setMarkup'])->name('organization-markup'),
        Route::get('/organization/shelf-age-policy')->action([OrganizationController::class, 'shelfAgePolicy'])->name('organization-shelf-age-policy'),
        Route::post('/organization/shelf-age-policy')->action([OrganizationController::class, 'setShelfAgePolicy'])->name('organization-shelf-age-policy-set'),
        Route::patch('/organization/shelf-age-policy')->action([OrganizationController::class, 'setShelfAgePolicy'])->name('organization-shelf-age-policy-patch'),
        Route::get('/organization/rotation')->action([OrganizationController::class, 'rotation'])->name('organization-rotation'),
        Route::post('/organization/rotation')->action([OrganizationController::class, 'setRotation'])->name('organization-rotation-set'),
        Route::get('/wallet/transactions')->action([WalletController::class, 'transactions'])->name('wallet-transactions'),
        Route::get('/wallet/funds')->action([WalletController::class, 'funds'])->name('wallet-funds'),
        Route::post('/wallet/funds/deposit')->action([WalletController::class, 'deposit'])->name('wallet-funds-deposit'),
        Route::post('/wallet/funds/withdraw')->action([WalletController::class, 'withdraw'])->name('wallet-funds-withdraw'),
        Route::post('/wallet/funds/{id:[0-9a-f-]{36}}/cancel')->action([WalletController::class, 'cancel'])->name('wallet-funds-cancel'),
        Route::get('/funds')->action([FundsController::class, 'index'])->name('funds'),
        Route::put('/funds/details')->action([FundsController::class, 'setDetails'])->name('funds-details'),
        Route::post('/funds/{id:[0-9a-f-]{36}}/approve')->action([FundsController::class, 'approve'])->name('funds-approve'),
        Route::post('/funds/{id:[0-9a-f-]{36}}/paid')->action([FundsController::class, 'paid'])->name('funds-paid'),
        Route::post('/funds/{id:[0-9a-f-]{36}}/reject')->action([FundsController::class, 'reject'])->name('funds-reject'),
        Route::get('/leads')->action([LeadController::class, 'index'])->name('leads'),
        Route::post('/leads/bulk/cancel-inject')->action([LeadController::class, 'bulkCancelInject'])->name('leads-bulk-cancel-inject'),
        Route::post('/leads/bulk/hide-stock')->action([LeadController::class, 'bulkHideStock'])->name('leads-bulk-hide-stock'),
        Route::get('/leads/{uuid:[0-9a-f-]{36}}')->action([LeadController::class, 'show'])->name('lead-show'),
        Route::post('/leads/{uuid:[0-9a-f-]{36}}/approve')->action([LeadController::class, 'approve'])->name('lead-approve'),
        Route::post('/leads/{uuid:[0-9a-f-]{36}}/reject')->action([LeadController::class, 'reject'])->name('lead-reject'),
        Route::get('/integration')->action([IntegrationController::class, 'show'])->name('integration'),
        Route::get('/integration/test-lead')->action([IntegrationController::class, 'testLead'])->name('integration-test-lead'),
        Route::get('/postbacks')->action([PostbackController::class, 'index'])->name('postbacks'),
        Route::post('/postbacks')->action([PostbackController::class, 'create'])->name('postback-create'),
        Route::put('/postbacks/{id:[0-9a-f-]{36}}')->action([PostbackController::class, 'update'])->name('postback-update'),
        Route::patch('/postbacks/{id:[0-9a-f-]{36}}')->action([PostbackController::class, 'switch'])->name('postback-switch'),
        Route::delete('/postbacks/{id:[0-9a-f-]{36}}')->action([PostbackController::class, 'delete'])->name('postback-delete'),
        Route::post('/postbacks/{id:[0-9a-f-]{36}}/test')->action([PostbackController::class, 'test'])->name('postback-test'),
        Route::post('/postback-deliveries/{delivery:[0-9a-f-]{36}}/resend')->action([PostbackController::class, 'resend'])->name('postback-resend'),
        Route::get('/crm-adapters')->action([CrmAdapterController::class, 'index'])->name('crm-adapters'),
        Route::post('/crm-adapters')->action([CrmAdapterController::class, 'create'])->name('crm-adapter-create'),
        Route::post('/crm-adapters/preview')->action([CrmAdapterController::class, 'preview'])->name('crm-adapter-preview'),
        Route::post('/crm-adapters/test')->action([CrmAdapterController::class, 'test'])->name('crm-adapter-test'),
        Route::put('/crm-adapters/{id:[0-9a-f-]{36}}')->action([CrmAdapterController::class, 'update'])->name('crm-adapter-update'),
        Route::delete('/crm-adapters/{id:[0-9a-f-]{36}}')->action([CrmAdapterController::class, 'delete'])->name('crm-adapter-delete'),
        Route::get('/crm-connections')->action([CrmConnectionController::class, 'index'])->name('crm-connections'),
        Route::post('/crm-connections')->action([CrmConnectionController::class, 'create'])->name('crm-connection-create'),
        Route::put('/crm-connections/{id:[0-9a-f-]{36}}')->action([CrmConnectionController::class, 'update'])->name('crm-connection-update'),
        Route::patch('/crm-connections/{id:[0-9a-f-]{36}}')->action([CrmConnectionController::class, 'switch'])->name('crm-connection-switch'),
        Route::delete('/crm-connections/{id:[0-9a-f-]{36}}')->action([CrmConnectionController::class, 'delete'])->name('crm-connection-delete'),
        Route::post('/crm-connections/{id:[0-9a-f-]{36}}/test')->action([CrmConnectionController::class, 'test'])->name('crm-connection-test'),
        Route::post('/crm-connections/{id:[0-9a-f-]{36}}/pull')->action([CrmConnectionController::class, 'pull'])->name('crm-connection-pull'),
        Route::get('/api-key')->action([ApiKeyController::class, 'show'])->name('api-key'),
        Route::post('/api-key')->action([ApiKeyController::class, 'create'])->name('api-key-create'),
        Route::get('/presets')->action([MarketController::class, 'presets'])->name('presets'),
        Route::post('/presets')->action([MarketController::class, 'openPreset'])->name('preset-create'),
        Route::post('/presets/from-review')->action([MarketController::class, 'openPresetFromReview'])->name('preset-create-from-review'),
        Route::delete('/presets/{id}')->action([MarketController::class, 'deletePreset'])->name('preset-delete'),
        Route::get('/orders')->action([MarketController::class, 'orders'])->name('orders'),
        Route::post('/orders')->action([MarketController::class, 'openOrder'])->name('order-create'),
        Route::post('/orders/{id}/pause')->action([MarketController::class, 'pauseOrder'])->name('order-pause'),
        Route::post('/orders/{id}/resume')->action([MarketController::class, 'resumeOrder'])->name('order-resume'),
        Route::post('/orders/{id}/finish')->action([MarketController::class, 'finishOrder'])->name('order-finish'),
        Route::get('/warehouse')->action([MarketController::class, 'warehouse'])->name('warehouse'),
        Route::get('/warehouse/stock/quote')->action([MarketController::class, 'stockQuote'])->name('warehouse-stock-quote'),
        Route::get('/caps')->action([MarketController::class, 'caps'])->name('caps'),
        Route::get('/offers')->action([MarketController::class, 'offers'])->name('offers'),
        Route::post('/offers')->action([MarketController::class, 'openOffer'])->name('offer-create'),
        Route::post('/offers/{id}/approve')->action([MarketController::class, 'approveOffer'])->name('offer-approve'),
        Route::post('/offers/{id}/reject')->action([MarketController::class, 'rejectOffer'])->name('offer-reject'),
        Route::get('/approvals/caps')->action([MarketController::class, 'approvalCaps'])->name('approvals-caps'),
        Route::get('/admin/stock')->action([MarketController::class, 'adminStock'])->name('admin-stock'),
        Route::post('/admin/stock/sale')->action([MarketController::class, 'adminStockSale'])->name('admin-stock-sale'),
        Route::post('/admin/stock/remove-old')->action([MarketController::class, 'adminStockRemoveOld'])->name('admin-stock-remove-old'),
        ...require __DIR__ . '/routes/clients.php',
        ...require __DIR__ . '/routes/control.php',
        ...require __DIR__ . '/routes/tasks.php',
        ...require __DIR__ . '/routes/reads.php',
        ...require __DIR__ . '/routes/money.php',
        ...require __DIR__ . '/routes/account.php',
    ),
];