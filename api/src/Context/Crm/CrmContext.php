<?php

declare(strict_types=1);

namespace App\Context\Crm;

/**
 * Values behind the macros of one request: the lead, the connection fields (`static`) and the poll window.
 * A field the partner left empty falls back to the default of the adapter; a default may itself use `{{lead.*}}`.
 */
final readonly class CrmContext
{
    /**
     * @param array<string, string> $lead
     * @param array<string, string> $static Field key => value
     * @param array<string, string> $poll
     */
    private function __construct(
        private CrmTemplate $template,
        private array $lead,
        private array $static,
        private array $poll,
    ) {}

    /**
     * @param list<array{key: string, secret: bool, required: bool, default: ?string}> $fields
     * @param array<string, string> $lead
     * @param array<string, string> $values What the partner typed
     * @param array<string, string> $poll
     */
    public static function of(array $fields, array $lead, array $values, array $poll = []): self
    {
        $template = new CrmTemplate();
        $static = [];
        foreach ($fields as $field) {
            $value = trim($values[$field['key']] ?? '');
            $text = $value !== '' ? $value : (string) ($field['default'] ?? '');
            $static[$field['key']] = $template->render($text, static fn (string $name): string => $lead[$name] ?? '');
        }

        return new self($template, $lead, $static, $poll);
    }

    public function value(string $name): string
    {
        [$group, $key] = array_pad(explode('.', $name, 2), 2, '');

        return match ($group) {
            'lead' => $this->lead[$name] ?? '',
            'static' => $this->static[$key] ?? '',
            'poll' => $this->poll[$key] ?? '',
            default => '',
        };
    }

    public function render(string $text, CrmTarget $target = CrmTarget::Plain): string
    {
        return $this->template->render($text, $this->value(...), $target);
    }

    public function tree(mixed $tree): mixed
    {
        return $this->template->renderTree($tree, $this->value(...));
    }

    /**
     * @param array<string, string> $poll
     */
    public function withPoll(array $poll): self
    {
        return new self($this->template, $this->lead, $this->static, $poll);
    }
}
