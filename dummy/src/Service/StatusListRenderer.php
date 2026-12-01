<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Turns a contract JSON template into a partner-shaped status list.
 *
 * The first array in the template whose items contain `{{lead.*}}` is expanded
 * once per lead. A value that is exactly `{{lead.id}}` stays a number.
 */
final class StatusListRenderer
{
    public const array DEFAULT_TEMPLATE = [
        'success' => true,
        'data' => [
            [
                'id' => '{{lead.id}}',
                'link_id' => '{{lead.link_id}}',
                'registration_date' => '{{lead.created_at}}',
                'status' => '{{lead.status}}',
                'acq' => '{{lead.acq}}',
            ],
        ],
    ];

    public const array DEFAULT_INGEST_TEMPLATE = [
        'success' => true,
        'id' => '{{lead.id}}',
        'autologin' => '{{lead.login_url}}',
    ];

    private const string PLACEHOLDER = '/\{\{\s*lead\.([a-zA-Z0-9_]+(?:\.[a-zA-Z0-9_]+)*)\s*\}\}/';

    /**
     * @param array<string, mixed>|list<mixed>|null $template
     * @param list<array<string, mixed>> $leads
     */
    public function render(?array $template, array $leads): array|object
    {
        $rendered = $this->walk($template ?? self::DEFAULT_TEMPLATE, $leads, null);

        return is_array($rendered) || is_object($rendered) ? $rendered : ['value' => $rendered];
    }

    /**
     * Partner-shaped ingest body for one stored lead.
     *
     * @param array<string, mixed>|list<mixed>|null $template
     * @param array<string, mixed> $lead
     */
    public function renderOne(?array $template, array $lead): array|object
    {
        $rendered = $this->walk($template ?? self::DEFAULT_INGEST_TEMPLATE, [], $lead);

        return is_array($rendered) || is_object($rendered) ? $rendered : ['value' => $rendered];
    }

    /**
     * @param list<array<string, mixed>> $leads
     * @param array<string, mixed>|null $lead
     */
    private function walk(mixed $node, array $leads, ?array $lead): mixed
    {
        if (is_string($node)) {
            return $this->interpolate($node, $lead);
        }

        if (!is_array($node)) {
            return $node;
        }

        if (
            $lead === null
            && array_is_list($node)
            && $node !== []
            && $this->containsLeadPlaceholder($node[0])
        ) {
            $items = [];
            foreach ($leads as $row) {
                $items[] = $this->walk($node[0], $leads, $row);
            }

            return $items;
        }

        $out = [];
        foreach ($node as $key => $value) {
            $out[$key] = $this->walk($value, $leads, $lead);
        }

        return $out;
    }

    /**
     * @param array<string, mixed>|null $lead
     */
    private function interpolate(string $template, ?array $lead): mixed
    {
        if ($lead === null) {
            return $template;
        }

        $trimmed = trim($template);
        if (preg_match('/^' . substr(self::PLACEHOLDER, 1, -1) . '$/', $trimmed, $match) === 1) {
            return $this->lookup($lead, $match[1]);
        }

        $replaced = preg_replace_callback(
            self::PLACEHOLDER,
            function (array $match) use ($lead): string {
                $value = $this->lookup($lead, $match[1]);

                return is_scalar($value) || $value === null ? (string) ($value ?? '') : '';
            },
            $template,
        );

        return $replaced ?? $template;
    }

    /**
     * @param array<string, mixed> $lead
     */
    private function lookup(array $lead, string $path): mixed
    {
        $current = $lead;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return '';
            }
            $current = $current[$segment];
        }

        return $current;
    }

    private function containsLeadPlaceholder(mixed $value): bool
    {
        if (is_string($value)) {
            return str_contains($value, '{{lead.');
        }

        if (!is_array($value)) {
            return false;
        }

        foreach ($value as $item) {
            if ($this->containsLeadPlaceholder($item)) {
                return true;
            }
        }

        return false;
    }
}
