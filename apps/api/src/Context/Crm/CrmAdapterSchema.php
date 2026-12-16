<?php

declare(strict_types=1);

namespace App\Context\Crm;

use InvalidArgumentException;

/**
 * Checks and cleans the three parts of an adapter: `fields`, `push_schema` and `pull_schema`.
 * Whatever is not part of the format is dropped, so a stored schema never carries stray keys.
 */
final readonly class CrmAdapterSchema
{
    public const array ENCODINGS = ['json', 'form', 'query'];
    public const array METHODS = ['GET', 'POST'];
    public const array MATCHES = ['external_id', 'lead_id'];
    private const int MAX_FIELDS = 40;
    private const int MAX_HEADERS = 20;
    private const int MAX_RULES = 10;
    private const array POLL = ['poll.from', 'poll.to', 'poll.page'];

    public function __construct(private CrmTemplate $template = new CrmTemplate()) {}

    /**
     * @param array<mixed, mixed> $fields
     * @param array<mixed, mixed> $push
     * @param array<mixed, mixed>|null $pull
     * @return array{fields: list<array{key: string, secret: bool, required: bool, default: ?string}>, push: array<string, mixed>, pull: array<string, mixed>|null}
     */
    public function check(array $fields, array $push, ?array $pull): array
    {
        $fields = $this->fields($fields);
        $keys = array_column($fields, 'key');
        foreach ($fields as $field) {
            $this->macros((string) $field['default'], $this->leadNames(), 'Field ' . $field['key']);
        }

        return [
            'fields' => $fields,
            'push' => $this->push($push, $keys),
            'pull' => $pull === null || $pull === [] ? null : $this->pull($pull, $keys),
        ];
    }

    /**
     * @param array<mixed, mixed> $rows
     * @return list<array{key: string, secret: bool, required: bool, default: ?string}>
     */
    private function fields(array $rows): array
    {
        if (count($rows) > self::MAX_FIELDS) {
            throw new InvalidArgumentException('An adapter holds at most ' . self::MAX_FIELDS . ' fields');
        }
        $fields = [];
        $seen = [];
        foreach (array_values($rows) as $row) {
            if (!is_array($row)) {
                throw new InvalidArgumentException('Field must be an object');
            }
            $key = is_string($row['key'] ?? null) ? $row['key'] : '';
            if (preg_match('/^[A-Z][A-Z0-9_]{0,39}$/', $key) !== 1) {
                throw new InvalidArgumentException('Field key must be CAPITAL_LETTERS, digits and underscores: ' . $key);
            }
            if (isset($seen[$key])) {
                throw new InvalidArgumentException('Field key is used twice: ' . $key);
            }
            $seen[$key] = true;
            $default = $row['default'] ?? null;
            if ($default !== null && !is_string($default)) {
                throw new InvalidArgumentException('Default of ' . $key . ' must be text or null');
            }
            $fields[] = [
                'key' => $key,
                'secret' => ($row['secret'] ?? false) === true,
                'required' => ($row['required'] ?? false) === true,
                'default' => $default === '' ? null : $default,
            ];
        }

        return $fields;
    }

    /**
     * @param array<mixed, mixed> $push
     * @param list<string> $keys
     * @return array<string, mixed>
     */
    private function push(array $push, array $keys): array
    {
        $names = [...$this->leadNames(), ...$this->staticNames($keys)];
        $schema = $this->request($push, 'push_schema', $names);
        $response = $push['response'] ?? [];
        if (!is_array($response)) {
            throw new InvalidArgumentException('push_schema.response must be an object');
        }
        $schema['response'] = ['ok' => null, 'error' => null, 'external_id' => null, 'autologin' => null];
        $ok = $response['ok'] ?? null;
        if ($ok !== null) {
            if (!is_array($ok) || !CrmPath::valid($ok)) {
                throw new InvalidArgumentException('push_schema.response.ok needs a path and one of eq, not_empty or in');
            }
            $schema['response']['ok'] = $this->condition($ok);
        }
        foreach (['error', 'external_id', 'autologin'] as $name) {
            $path = $response[$name] ?? null;
            if ($path !== null && (!is_string($path) || trim($path) === '')) {
                throw new InvalidArgumentException('push_schema.response.' . $name . ' must be a path or null');
            }
            $schema['response'][$name] = $path === null ? null : trim($path);
        }

        return $schema;
    }

    /**
     * @param array<mixed, mixed> $pull
     * @param list<string> $keys
     * @return array<string, mixed>
     */
    private function pull(array $pull, array $keys): array
    {
        $names = [...$this->staticNames($keys), ...self::POLL];
        $schema = $this->request($pull, 'pull_schema', $names);
        $window = $pull['window_days'] ?? 7;
        if (!is_int($window) || $window < 1 || $window > 60) {
            throw new InvalidArgumentException('pull_schema.window_days must be from 1 to 60');
        }
        $format = $pull['date_format'] ?? 'Y-m-d';
        if (!is_string($format) || trim($format) === '') {
            throw new InvalidArgumentException('pull_schema.date_format must be a PHP date format');
        }
        $rows = $pull['rows'] ?? '';
        $id = $pull['id'] ?? '';
        if (!is_string($rows) || !is_string($id) || trim($id) === '') {
            throw new InvalidArgumentException('pull_schema.id is a required path and pull_schema.rows a path (empty when the answer is the list)');
        }
        $match = $pull['match'] ?? 'external_id';
        if (!in_array($match, self::MATCHES, true)) {
            throw new InvalidArgumentException('pull_schema.match must be external_id or lead_id');
        }
        $status = $pull['status'] ?? null;
        if ($status !== null && (!is_string($status) || trim($status) === '')) {
            throw new InvalidArgumentException('pull_schema.status must be a path or omitted');
        }
        $schema += [
            'window_days' => $window,
            'date_format' => $format,
            'paging' => $this->paging($pull['paging'] ?? null),
            'rows' => trim($rows),
            'id' => trim($id),
            'match' => $match,
            'deposit' => $this->deposit($pull['deposit'] ?? [], $names),
        ];
        if (is_string($status) && trim($status) !== '') {
            $schema['status'] = trim($status);
        }

        return $schema;
    }

    /**
     * @param array<mixed, mixed> $in
     * @param list<string> $names
     * @return array<string, mixed>
     */
    private function request(array $in, string $where, array $names): array
    {
        $method = strtoupper(is_string($in['method'] ?? null) ? $in['method'] : 'POST');
        if (!in_array($method, self::METHODS, true)) {
            throw new InvalidArgumentException($where . '.method must be GET or POST');
        }
        $encoding = $method === 'GET' ? 'query' : ($in['encoding'] ?? 'json');
        if (!in_array($encoding, self::ENCODINGS, true)) {
            throw new InvalidArgumentException($where . '.encoding must be json, form or query');
        }
        $url = is_string($in['url'] ?? null) ? trim($in['url']) : '';
        if ($url === '' || strlen($url) > 2000) {
            throw new InvalidArgumentException($where . '.url is required and at most 2000 characters');
        }
        $headers = $in['headers'] ?? [];
        if (!is_array($headers) || count($headers) > self::MAX_HEADERS) {
            throw new InvalidArgumentException($where . '.headers must be an object of at most ' . self::MAX_HEADERS . ' headers');
        }
        $clean = [];
        foreach ($headers as $name => $value) {
            if (preg_match('/^[A-Za-z0-9-]{1,64}$/', (string) $name) !== 1 || !is_string($value)) {
                throw new InvalidArgumentException($where . '.headers has an invalid header: ' . $name);
            }
            $clean[(string) $name] = $value;
        }
        $body = $in['body'] ?? [];
        if (!is_array($body)) {
            throw new InvalidArgumentException($where . '.body must be an object');
        }
        foreach ([$url, ...array_values($clean), ...$this->strings($body)] as $text) {
            $this->macros($text, $names, $where);
        }

        return ['method' => $method, 'url' => $url, 'encoding' => $encoding, 'headers' => $clean, 'body' => $body];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function paging(mixed $paging): ?array
    {
        if ($paging === null || $paging === []) {
            return null;
        }
        if (!is_array($paging) || array_keys($paging) === [] || count(array_diff(array_keys($paging), ['page', 'cursor'])) > 0 || count($paging) !== 1) {
            throw new InvalidArgumentException('pull_schema.paging must hold either "page" or "cursor"');
        }

        return $paging;
    }

    /**
     * @param list<string> $names
     * @return array{rules: list<array<string, mixed>>, request?: array<string, mixed>}
     */
    private function deposit(mixed $deposit, array $names): array
    {
        if (!is_array($deposit)) {
            throw new InvalidArgumentException('pull_schema.deposit must be an object');
        }
        $rules = $deposit['rules'] ?? [];
        if (!is_array($rules) || !array_is_list($rules) || count($rules) > self::MAX_RULES) {
            throw new InvalidArgumentException('pull_schema.deposit.rules must be a list of at most ' . self::MAX_RULES . ' conditions');
        }
        $clean = [];
        foreach ($rules as $rule) {
            if (!is_array($rule) || !CrmPath::valid($rule)) {
                throw new InvalidArgumentException('A deposit rule needs a path and one of eq, not_empty or in');
            }
            $clean[] = $this->condition($rule);
        }
        $result = ['rules' => $clean];
        $request = $deposit['request'] ?? null;
        if ($request !== null) {
            if (!is_array($request) || $request === [] || count(array_diff(array_keys($request), ['url', 'body', 'headers', 'rows', 'method', 'encoding'])) > 0) {
                throw new InvalidArgumentException('pull_schema.deposit.request may only override url, body, headers, rows, method and encoding');
            }
            foreach ($this->strings($request) as $text) {
                $this->macros($text, $names, 'pull_schema.deposit.request');
            }
            $result['request'] = $request;
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $condition
     * @return array<string, mixed>
     */
    private function condition(array $condition): array
    {
        return array_intersect_key($condition, array_flip(['path', 'eq', 'not_empty', 'in']));
    }

    /**
     * @param list<string> $names
     */
    private function macros(string $text, array $names, string $where): void
    {
        foreach ($this->template->uses($text) as $use) {
            if (!in_array($use['name'], $names, true)) {
                throw new InvalidArgumentException($where . ': {{' . $use['name'] . '}} is not available here');
            }
            foreach ($use['filters'] as $filter) {
                if (!in_array($filter, CrmTemplate::FILTERS, true)) {
                    throw new InvalidArgumentException($where . ': unknown filter "' . $filter . '"');
                }
            }
        }
    }

    /**
     * @return list<string>
     */
    private function leadNames(): array
    {
        return CrmLeadValues::NAMES;
    }

    /**
     * @param list<string> $keys
     * @return list<string>
     */
    private function staticNames(array $keys): array
    {
        return array_map(static fn (string $key): string => 'static.' . $key, $keys);
    }

    /**
     * @return list<string>
     */
    private function strings(mixed $tree): array
    {
        if (is_string($tree)) {
            return [$tree];
        }
        if (!is_array($tree)) {
            return [];
        }
        $found = [];
        foreach ($tree as $item) {
            $found = [...$found, ...$this->strings($item)];
        }

        return $found;
    }
}
