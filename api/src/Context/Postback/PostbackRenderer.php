<?php

declare(strict_types=1);

namespace App\Context\Postback;

use JsonException;

final readonly class PostbackRenderer
{
    public function __construct(private PostbackTemplate $template) {}

    public function render(Postback $postback, PostbackPayload $payload): PostbackRequest
    {
        $headers = [];
        foreach ($postback->getHeaders() as $name => $value) {
            $headers[$name] = $this->template->render($value, $payload, TemplateTarget::Plain);
        }
        $body = '';
        if ($postback->getMethod() === 'POST') {
            $body = trim($postback->getBody()) === ''
                ? $this->defaultBody($payload)
                : $this->template->render($postback->getBody(), $payload, TemplateTarget::Json);
            if (!array_key_exists('content-type', array_change_key_case($headers))) {
                $headers['Content-Type'] = 'application/json';
            }
        }

        return new PostbackRequest(
            $postback->getMethod(),
            $this->template->render($postback->getUrl(), $payload, TemplateTarget::Url),
            $headers,
            $body,
        );
    }

    /**
     * Macros that the postback uses but the event never fills in.
     *
     * @return list<string>
     */
    public function unknownMacros(Postback $postback): array
    {
        $known = $postback->getEvent()->macros();
        $used = [];
        foreach ([$postback->getUrl(), $postback->getBody(), ...array_values($postback->getHeaders())] as $text) {
            $used = [...$used, ...$this->template->macros($text)];
        }

        return array_values(array_diff(array_unique($used), $known));
    }

    private function defaultBody(PostbackPayload $payload): string
    {
        $tree = [];
        foreach ($payload->values() as $key => $value) {
            [$group, $name] = explode('.', $key, 2);
            $tree[$group][$name] = $value;
        }
        try {
            return json_encode($tree, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        } catch (JsonException) {
            return '{}';
        }
    }
}
