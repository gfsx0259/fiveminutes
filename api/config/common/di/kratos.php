<?php

declare(strict_types=1);

use Ory\Client\Api\FrontendApi;
use Ory\Client\Api\IdentityApi;
use Ory\Client\Configuration;

$config = Configuration::getDefaultConfiguration()->setHost($_ENV['RIDER_KRATOS_PUBLIC']);

$admin = (new Configuration())->setHost(($_ENV['RIDER_KRATOS_ADMIN'] ?? '') !== '' ? $_ENV['RIDER_KRATOS_ADMIN'] : 'http://rider-kratos:4434');

return [
    IdentityApi::class => [
        '__construct()' => [
            'config' => $admin,
        ],
    ],
    FrontendApi::class => [
        '__construct()' => [
            'config' => $config,
        ],
    ],
];
