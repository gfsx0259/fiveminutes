<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use Ory\Client\Api\FrontendApi;
use Ory\Client\Api\IdentityApi;
use Ory\Client\Configuration;

$config = Configuration::getDefaultConfiguration()->setHost($_ENV['RIDER_KRATOS_PUBLIC']);

$admin = (new Configuration())->setHost(($_ENV['RIDER_KRATOS_ADMIN'] ?? '') !== '' ? $_ENV['RIDER_KRATOS_ADMIN'] : 'http://rider-kratos:4434');

$client = new Client(['timeout' => 5, 'connect_timeout' => 2]);

return [
    IdentityApi::class => [
        '__construct()' => [
            'client' => $client,
            'config' => $admin,
        ],
    ],
    FrontendApi::class => [
        '__construct()' => [
            'client' => $client,
            'config' => $config,
        ],
    ],
];
