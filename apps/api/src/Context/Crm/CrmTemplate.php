<?php

declare(strict_types=1);

namespace App\Context\Crm;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberUtil;

/**
 * Text with macros: `{{lead.email}}`, `{{static.API_URL}}`, `{{poll.from}}` and filters: `{{lead.phone | digits}}`.
 */
final readonly class CrmTemplate
{
    public const array FILTERS = ['digits', 'national', 'dial_code', 'upper', 'lower'];

    private const string PATTERN = '/\{\{\s*([a-z]+\.[A-Za-z0-9_]+)((?:\s*\|\s*[a-z_]+)*)\s*\}\}/';

    /**
     * @return list<array{name: string, filters: list<string>}>
     */
    public function uses(string $template): array
    {
        preg_match_all(self::PATTERN, $template, $found, PREG_SET_ORDER);
        $uses = [];
        foreach ($found as $match) {
            $uses[] = ['name' => $match[1], 'filters' => $this->filters($match[2])];
        }

        return $uses;
    }

    /**
     * @param callable(string): string $value Gives the value of a macro
     */
    public function render(string $template, callable $value, CrmTarget $target = CrmTarget::Plain): string
    {
        return (string) preg_replace_callback(
            self::PATTERN,
            function (array $match) use ($value, $target): string {
                $text = $value($match[1]);
                foreach ($this->filters($match[2]) as $filter) {
                    $text = $this->filter($filter, $text);
                }

                return $this->encode($text, $target, str_starts_with($match[1], 'static.'));
            },
            $template,
        );
    }

    /**
     * Renders every string inside a structure, other values stay as they are.
     *
     * @param callable(string): string $value
     */
    public function renderTree(mixed $tree, callable $value): mixed
    {
        if (is_string($tree)) {
            return $this->render($tree, $value);
        }
        if (is_array($tree)) {
            return array_map(fn (mixed $item): mixed => $this->renderTree($item, $value), $tree);
        }

        return $tree;
    }

    /**
     * @return list<string>
     */
    private function filters(string $chain): array
    {
        if (trim($chain) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode('|', $chain)), static fn (string $item): bool => $item !== ''));
    }

    private function filter(string $filter, string $text): string
    {
        return match ($filter) {
            'digits' => (string) preg_replace('/\D+/', '', $text),
            'upper' => mb_strtoupper($text),
            'lower' => mb_strtolower($text),
            'dial_code' => $this->phone($text, true),
            'national' => $this->phone($text, false),
            default => $text,
        };
    }

    private function phone(string $text, bool $dialCode): string
    {
        try {
            $number = PhoneNumberUtil::getInstance()->parse($text, null);
        } catch (NumberParseException) {
            return '';
        }

        return $dialCode ? (string) $number->getCountryCode() : (string) $number->getNationalNumber();
    }

    /**
     * In a URL, the values of a lead and of a poll are encoded; what the partner typed (`static`) goes in as it is,
     * because it is the address itself or a token the partner already wrote the way the CRM wants it.
     */
    private function encode(string $text, CrmTarget $target, bool $typed): string
    {
        return match ($target) {
            CrmTarget::Url => $typed ? $text : rawurlencode($text),
            CrmTarget::Header => str_replace(["\r", "\n"], ' ', $text),
            CrmTarget::Plain => $text,
        };
    }
}
