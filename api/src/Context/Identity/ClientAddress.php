<?php

declare(strict_types=1);

namespace App\Context\Identity;

use Psr\Http\Message\ServerRequestInterface;

final readonly class ClientAddress
{
    public function of(ServerRequestInterface $request): ?string
    {
        $forwarded = trim(explode(',', $request->getHeaderLine('X-Forwarded-For'))[0]);
        $remote = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? '');
        foreach ([$forwarded, $remote] as $candidate) {
            if (filter_var($candidate, FILTER_VALIDATE_IP) !== false) {
                return $candidate;
            }
        }

        return null;
    }
}
