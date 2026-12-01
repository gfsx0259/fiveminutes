<?php

declare(strict_types=1);

use App\Api;
use App\Middleware\LogRequestMiddleware;
use Yiisoft\DataResponse\Middleware\HtmlDataResponseMiddleware;
use Yiisoft\DataResponse\Middleware\JsonDataResponseMiddleware;
use Yiisoft\Http\Method;
use Yiisoft\Router\Group;
use Yiisoft\Router\Route;
use Yiisoft\Yii\Swagger\Action\SwaggerJson;
use Yiisoft\Yii\Swagger\Action\SwaggerUi;

return [
    Group::create('/v1')
        ->middleware(LogRequestMiddleware::class)
        ->routes(
            Route::get('/adapter-contract')
                ->action(Api\ListAdapterContractsAction::class),
            Route::put('/adapter-contract/{slug}')
                ->action(Api\UpsertAdapterContractAction::class),
            Route::put('/leads/{id:\d+}/status')
                ->action(Api\UpdateLeadStatusAction::class),
            Route::put('/leads/{id:\d+}/deposited')
                ->action(Api\UpdateLeadDepositedAction::class),
        ),

    Route::get('/leads')
        ->middleware(LogRequestMiddleware::class)
        ->action(Api\ListLeadsAction::class),

    Group::create('/swagger')
        ->routes(
            Route::get('')
                ->middleware(HtmlDataResponseMiddleware::class)
                ->action(fn (SwaggerUi $swaggerUi) => $swaggerUi->withJsonUrl('/swagger/json-url')),
            Route::get('/json-url')
                ->middleware(JsonDataResponseMiddleware::class)
                ->action(fn (SwaggerJson $swaggerJson) => $swaggerJson->withPaths('@src')),
        ),

    Route::methods([Method::GET, Method::POST], '/{path:.+}')
        ->middleware(LogRequestMiddleware::class)
        ->action(Api\PartnerCatchAllAction::class),
];
