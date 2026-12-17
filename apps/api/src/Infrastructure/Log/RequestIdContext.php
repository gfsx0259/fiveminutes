<?php

declare(strict_types=1);

namespace App\Infrastructure\Log;

use Yiisoft\Log\ContextProvider\ContextProviderInterface;

final readonly class RequestIdContext implements ContextProviderInterface
{
    public function __construct(private RequestId $requestId) {}

    public function getContext(): array
    {
        $value = $this->requestId->value();

        return $value === null ? [] : ['request_id' => $value];
    }
}
