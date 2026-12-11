<?php

declare(strict_types=1);

namespace App\Context\User;

use Psr\Http\Message\ServerRequestInterface;

/**
 * The address of the person behind the proxy. Only the last hop of X-Forwarded-For is believed: it is the one
 * the edge proxy added itself, everything before it came from the client and may be made up.
 */
final readonly class ClientAddress
{
    public function of(ServerRequestInterface $request): string
    {
        $hops = array_values(array_filter(array_map('trim', explode(',', $request->getHeaderLine('X-Forwarded-For')))));
        $last = $hops === [] ? '' : $hops[count($hops) - 1];
        if (filter_var($last, FILTER_VALIDATE_IP) !== false) {
            return $last;
        }
        $direct = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? '');

        return filter_var($direct, FILTER_VALIDATE_IP) !== false ? $direct : '';
    }
}
