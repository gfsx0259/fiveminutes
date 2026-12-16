<?php

declare(strict_types=1);

use App\Context\Postback\PostbackUrlGuard;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;

return [
    PostbackUrlGuard::class => static fn (): PostbackUrlGuard => new PostbackUrlGuard(($_ENV['RIDER_POSTBACK_ALLOW_PRIVATE'] ?? '') === '1'),
    ClientInterface::class => static fn (): ClientInterface => new Client([
        'timeout' => 5,
        'connect_timeout' => 3,
        'allow_redirects' => false,
        'http_errors' => false,
    ]),
];
