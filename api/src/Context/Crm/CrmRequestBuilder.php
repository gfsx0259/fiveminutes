<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Context\Postback\PostbackRequest;

/**
 * Turns the request part of a push or pull schema into the HTTP request to send.
 */
final readonly class CrmRequestBuilder
{
    /**
     * @param array<string, mixed> $schema `method`, `url`, `encoding`, `headers`, `body`
     */
    public function build(array $schema, CrmContext $context): PostbackRequest
    {
        $method = strtoupper((string) ($schema['method'] ?? 'POST'));
        $encoding = $method === 'GET' ? 'query' : (string) ($schema['encoding'] ?? 'json');
        $url = $context->render((string) ($schema['url'] ?? ''), CrmTarget::Url);
        $headers = [];
        foreach ((array) ($schema['headers'] ?? []) as $name => $value) {
            $headers[(string) $name] = $context->render((string) $value, CrmTarget::Header);
        }
        $body = $context->tree($schema['body'] ?? []);
        $body = is_array($body) ? $body : [];
        $content = '';
        if ($encoding === 'query') {
            $url = $this->withQuery($url, $body);
        } elseif ($encoding === 'form') {
            $content = http_build_query($body, '', '&', PHP_QUERY_RFC3986);
            $headers = $this->contentType($headers, 'application/x-www-form-urlencoded');
        } else {
            $content = (string) json_encode($body === [] ? new \stdClass() : $body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            $headers = $this->contentType($headers, 'application/json');
        }

        return new PostbackRequest($method, $url, $headers, $method === 'GET' ? '' : $content);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function withQuery(string $url, array $body): string
    {
        $query = http_build_query($body, '', '&', PHP_QUERY_RFC3986);
        if ($query === '') {
            return $url;
        }

        return $url . (str_contains($url, '?') ? '&' : '?') . $query;
    }

    /**
     * @param array<string, string> $headers
     * @return array<string, string>
     */
    private function contentType(array $headers, string $type): array
    {
        if (!array_key_exists('content-type', array_change_key_case($headers))) {
            $headers['Content-Type'] = $type;
        }

        return $headers;
    }
}
