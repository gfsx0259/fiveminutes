<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Context\Postback\PostbackRequest;

/**
 * Hides the secret values of a connection in text that is shown or stored: a request, an answer, a journal row.
 */
final readonly class CrmMasker
{
    /**
     * @param list<string> $secrets
     */
    public function text(string $text, array $secrets): string
    {
        foreach ($secrets as $secret) {
            if (mb_strlen($secret) < 4) {
                continue;
            }
            $json = json_encode($secret, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $forms = [$secret, rawurlencode($secret), urlencode($secret), is_string($json) ? substr($json, 1, -1) : $secret];
            $text = str_replace(array_values(array_unique($forms)), CrmVault::MASK, $text);
        }

        return $text;
    }

    /**
     * @param list<string> $secrets
     */
    public function request(PostbackRequest $request, array $secrets): PostbackRequest
    {
        return new PostbackRequest(
            $request->method,
            $this->text($request->url, $secrets),
            array_map(fn (string $value): string => $this->text($value, $secrets), $request->headers),
            $this->text($request->body, $secrets),
        );
    }
}
