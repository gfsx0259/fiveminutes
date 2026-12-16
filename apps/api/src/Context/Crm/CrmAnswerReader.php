<?php

declare(strict_types=1);

namespace App\Context\Crm;

/**
 * Reads the answer of a CRM by the `response` part of a push schema.
 * The lead is accepted when the status is 2xx and the `ok` condition holds (no `ok` means 2xx is enough).
 */
final readonly class CrmAnswerReader
{
    /**
     * @param array<string, mixed> $response
     */
    public function read(array $response, ?int $status, string $body): CrmAnswer
    {
        $tree = json_decode($body, true);
        $tree = is_array($tree) ? $tree : [];
        $ok = $response['ok'] ?? null;
        $accepted = $status !== null && $status >= 200 && $status < 300
            && (!is_array($ok) || CrmPath::holds($tree, $ok));

        return new CrmAnswer(
            $accepted,
            $this->text($tree, $response['external_id'] ?? null),
            $this->text($tree, $response['autologin'] ?? null),
            $this->text($tree, $response['error'] ?? null) ?? '',
        );
    }

    private function text(mixed $tree, mixed $path): ?string
    {
        return is_string($path) && $path !== '' ? CrmPath::text($tree, $path) : null;
    }
}
