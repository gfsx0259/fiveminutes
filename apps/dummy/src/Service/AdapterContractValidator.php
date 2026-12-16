<?php

declare(strict_types=1);

namespace App\Service;

use App\AdapterSlug;
use App\RequestPath;
use App\ValueObject\AdapterContract;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AdapterContractValidator
{
    /**
     * @param array<string, mixed> $payload
     * @return array{missing_headers: list<string>, missing_fields: list<string>, missing_query: list<string>}|null
     */
    public function validate(
        ?AdapterContract $contract,
        array $payload,
        ServerRequestInterface $request,
        string $side = 'ingest',
    ): ?array {
        if ($contract === null) {
            return null;
        }

        $queryTemplate = match ($side) {
            'status' => $contract->statusPath,
            'deposit' => $contract->depositPath,
            default => $contract->ingestPath,
        };
        $missingHeaders = $this->missingHeaders($contract, $request, $side, $queryTemplate);
        $missingFields = $side === 'ingest' ? $this->missingFields($contract, $payload) : [];
        $missingQuery = $this->missingQuery($queryTemplate, $request);

        if ($missingHeaders === [] && $missingFields === [] && $missingQuery === []) {
            return null;
        }

        return [
            'missing_headers' => $missingHeaders,
            'missing_fields' => $missingFields,
            'missing_query' => $missingQuery,
        ];
    }

    /**
     * @return list<string>
     */
    private function missingHeaders(
        AdapterContract $contract,
        ServerRequestInterface $request,
        string $side,
        ?string $queryTemplate,
    ): array {
        // Query-token poll (Elnopy api_token=any) does not send ingest headers.
        // Extra exact keys (type=4, filter=ftd) still require header auth (Trackbox).
        if ($side !== 'ingest' && $this->hasWildcardQueryToken($queryTemplate)) {
            return [];
        }

        $missing = [];
        foreach ($contract->requiredHeaders as $header) {
            if ($header === AdapterSlug::HEADER) {
                continue;
            }
            if (trim($request->getHeaderLine($header)) === '') {
                $missing[] = $header;
            }
        }

        return $missing;
    }

    /**
     * @param array<string, mixed> $payload
     * @return list<string>
     */
    private function missingFields(AdapterContract $contract, array $payload): array
    {
        $missing = [];
        foreach ($contract->requiredFields as $path) {
            if (!$this->hasValue($payload, $path)) {
                $missing[] = $path;
            }
        }

        return $missing;
    }

    /**
     * @return list<string>
     */
    private function missingQuery(?string $template, ServerRequestInterface $request): array
    {
        $missing = [];
        $actual = RequestPath::paramBag($request);

        foreach (RequestPath::queryMap($template) as $key => $expected) {
            $value = $actual[$key] ?? '';

            if ($value === '') {
                $missing[] = $key;
                continue;
            }

            if (!RequestPath::isWildcardQueryValue($expected) && $value !== $expected) {
                $missing[] = $key;
            }
        }

        return $missing;
    }

    private function hasWildcardQueryToken(?string $template): bool
    {
        foreach (RequestPath::queryMap($template) as $expected) {
            if (RequestPath::isWildcardQueryValue($expected)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function hasValue(array $payload, string $path): bool
    {
        $current = $payload;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return false;
            }
            $current = $current[$segment];
        }

        return $current !== null && $current !== '';
    }
}
