<?php

declare(strict_types=1);

namespace App\Context\Postback;

use JsonException;

/**
 * Text with macros: `{lead.email}` or `{{lead.email}}`.
 */
final readonly class PostbackTemplate
{
    private const string PATTERN = '/\{\{\s*([a-z_]+\.[a-z_]+)\s*\}\}|\{([a-z_]+\.[a-z_]+)\}/';

    /**
     * @return list<string>
     */
    public function macros(string $template): array
    {
        preg_match_all(self::PATTERN, $template, $found, PREG_SET_ORDER);
        $names = [];
        foreach ($found as $match) {
            $names[] = $this->name($match);
        }

        return array_values(array_unique($names));
    }

    public function render(string $template, PostbackPayload $payload, TemplateTarget $target): string
    {
        return (string) preg_replace_callback(
            self::PATTERN,
            fn (array $match): string => $this->encode($payload->get($this->name($match)), $target),
            $template,
        );
    }

    /**
     * @param array<int, string> $match
     */
    private function name(array $match): string
    {
        return ($match[2] ?? '') !== '' ? $match[2] : $match[1];
    }

    private function encode(string $value, TemplateTarget $target): string
    {
        return match ($target) {
            TemplateTarget::Url => rawurlencode($value),
            TemplateTarget::Json => $this->jsonText($value),
            TemplateTarget::Plain => str_replace(["\r", "\n"], ' ', $value),
        };
    }

    private function jsonText(string $value): string
    {
        try {
            return substr(json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1);
        } catch (JsonException) {
            return '';
        }
    }
}
