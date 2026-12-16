<?php

declare(strict_types=1);

use App\Infrastructure\Log\RequestId;
use App\Infrastructure\Log\RequestIdContext;
use Psr\Log\LoggerInterface;
use Yiisoft\Log\ContextProvider\CompositeContextProvider;
use Yiisoft\Log\ContextProvider\SystemContextProvider;
use Yiisoft\Log\Logger;
use Yiisoft\Log\StreamTarget;

return [
    LoggerInterface::class => static fn(RequestId $requestId): Logger => new Logger(
        [new StreamTarget()->setExportInterval(1)],
        new CompositeContextProvider(new SystemContextProvider(), new RequestIdContext($requestId)),
    )->setFlushInterval(1),
];
