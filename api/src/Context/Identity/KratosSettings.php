<?php

declare(strict_types=1);

namespace App\Context\Identity;

use Ory\Client\Api\FrontendApi;
use Ory\Client\ApiException;
use Ory\Client\Model\ErrorBrowserLocationChangeRequired;
use Ory\Client\Model\ModelInterface;
use Ory\Client\Model\Session;
use Ory\Client\Model\SettingsFlow;
use Ory\Client\Model\UpdateSettingsFlowWithPasswordMethod;
use Ory\Client\Model\UpdateSettingsFlowWithTotpMethod;

final readonly class KratosSettings
{
    private const string SAVED = 'success';
    /** Kratos changes security settings only shortly after a sign-in and answers 403 to an older session. */
    private const int SIGN_IN_AGAIN = 403;

    public function __construct(
        private FrontendApi $ory,
        private KratosSessions $sessions,
    ) {}

    /**
     * @return array{flowId: string, csrfToken: string, totp: array{enabled: bool, qr: string|null, secret: string|null}, state?: string}
     */
    public function beginFlow(string $cookie, ?string $returnTo = null): array
    {
        $this->sessions->read($cookie);

        try {
            $flow = $this->ory->createBrowserSettingsFlow($returnTo, $cookie);
        } catch (ApiException $exception) {
            throw $this->map($exception);
        }

        if (!$flow instanceof SettingsFlow) {
            throw new IdentitySettingsException('Settings flow unavailable');
        }

        return $this->presentFlow($flow);
    }

    /**
     * The flow a person left to sign in again. It keeps its secret, so the QR code already scanned still fits.
     * A flow that is gone gives way to a new one.
     *
     * @return array{flowId: string, csrfToken: string, totp: array{enabled: bool, qr: string|null, secret: string|null}, state?: string}
     */
    public function resumeFlow(string $cookie, string $flowId, ?string $returnTo = null): array
    {
        $this->sessions->read($cookie);

        try {
            $flow = $this->ory->getSettingsFlow($flowId, null, $cookie);
        } catch (ApiException) {
            $flow = null;
        }

        return $flow instanceof SettingsFlow ? $this->presentFlow($flow) : $this->beginFlow($cookie, $returnTo);
    }

    /**
     * @return array{flowId: string, csrfToken: string, totp: array{enabled: bool, qr: string|null, secret: string|null}, state?: string}
     */
    public function updatePassword(string $cookie, string $flowId, string $csrfToken, string $password): array
    {
        $body = new UpdateSettingsFlowWithPasswordMethod();
        $body->setMethod('password');
        $body->setCsrfToken($csrfToken);
        $body->setPassword($password);

        return $this->submit($cookie, $flowId, $body, 'Password update failed');
    }

    /**
     * Turns the second factor on: the code proves the authenticator app holds the secret of this flow.
     *
     * @return array{flowId: string, csrfToken: string, totp: array{enabled: bool, qr: string|null, secret: string|null}, state?: string}
     */
    public function confirmTotp(string $cookie, string $flowId, string $csrfToken, string $code): array
    {
        $body = new UpdateSettingsFlowWithTotpMethod();
        $body->setMethod('totp');
        $body->setCsrfToken($csrfToken);
        $body->setTotpCode($code);

        return $this->submit($cookie, $flowId, $body, 'Two-factor authentication was not turned on');
    }

    /**
     * @return array{flowId: string, csrfToken: string, totp: array{enabled: bool, qr: string|null, secret: string|null}, state?: string}
     */
    public function unlinkTotp(string $cookie, string $flowId, string $csrfToken): array
    {
        $body = new UpdateSettingsFlowWithTotpMethod();
        $body->setMethod('totp');
        $body->setCsrfToken($csrfToken);
        $body->setTotpUnlink(true);

        return $this->submit($cookie, $flowId, $body, 'Two-factor authentication was not turned off');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listSessions(string $cookie): array
    {
        $current = $this->sessions->read($cookie);
        $currentId = (string) $current->getId();

        try {
            $sessions = $this->ory->listMySessions(null, null, null, null, null, $cookie);
        } catch (ApiException $exception) {
            throw $this->map($exception);
        }

        if (!is_array($sessions)) {
            return [];
        }

        $items = [];
        foreach ($sessions as $session) {
            if (!$session instanceof Session) {
                continue;
            }
            $items[] = IdentitySessionRow::fromKratos($session, $session->getId() === $currentId);
        }

        usort(
            $items,
            static fn (array $left, array $right): int => ($right['current'] <=> $left['current'])
                ?: strcmp((string) $right['lastActive'], (string) $left['lastActive']),
        );

        return $items;
    }

    public function revokeSession(string $cookie, string $sessionId): void
    {
        $this->sessions->read($cookie);

        try {
            $this->ory->disableMySession($sessionId, null, $cookie);
        } catch (ApiException $exception) {
            throw $this->map($exception);
        }
    }

    public function revokeOtherSessions(string $cookie): int
    {
        $this->sessions->read($cookie);

        try {
            $result = $this->ory->disableMyOtherSessions(null, $cookie);
        } catch (ApiException $exception) {
            throw $this->map($exception);
        }

        return (int) ($result?->getCount() ?? 0);
    }

    /**
     * @return array{flowId: string, csrfToken: string, totp: array{enabled: bool, qr: string|null, secret: string|null}, state?: string}
     */
    private function submit(string $cookie, string $flowId, ModelInterface $body, string $failure): array
    {
        $this->sessions->read($cookie);

        try {
            [$answer, $status] = $this->ory->updateSettingsFlowWithHttpInfo($flowId, $body, null, $cookie);
        } catch (ApiException $exception) {
            throw $this->map($exception);
        }

        // The HTTP client does not throw on 4xx. A refused form comes back as the same flow with a complaint on it,
        // any other refusal as an error object that keeps no Kratos error id, so the status tells them apart.
        if ($answer instanceof SettingsFlow) {
            if ($answer->getState() !== self::SAVED) {
                throw new IdentitySettingsException($this->complaintOf($answer) ?? $failure);
            }

            return $this->presentFlow($answer);
        }
        if ($answer instanceof ErrorBrowserLocationChangeRequired) {
            throw new IdentitySettingsException($failure, $answer->getRedirectBrowserTo());
        }
        if ($status === self::SIGN_IN_AGAIN) {
            throw new IdentitySettingsException('Sign in again to change security settings', reauth: true);
        }

        throw new IdentitySettingsException($failure);
    }

    private function complaintOf(SettingsFlow $flow): ?string
    {
        $ui = json_decode((string) json_encode($flow->getUi()), true);

        return is_array($ui) ? $this->firstUiMessage($ui) : null;
    }

    /**
     * @return array{flowId: string, csrfToken: string, totp: array{enabled: bool, qr: string|null, secret: string|null}, state?: string}
     */
    private function presentFlow(SettingsFlow $flow): array
    {
        $state = $flow->getState();
        $payload = [
            'flowId' => (string) $flow->getId(),
            'csrfToken' => $this->csrfFromFlow($flow),
            'totp' => (new TotpSetup($flow))->toArray(),
        ];
        if (is_string($state) && $state !== '') {
            $payload['state'] = $state;
        }

        return $payload;
    }

    private function csrfFromFlow(SettingsFlow $flow): string
    {
        $ui = $flow->getUi();
        if ($ui === null) {
            return '';
        }

        $nodes = $ui->getNodes();
        if (!is_array($nodes)) {
            return '';
        }

        foreach ($nodes as $node) {
            $attrs = $node?->getAttributes();
            $name = $attrs?->getName();
            if ($name === 'csrf_token') {
                $value = $attrs->getValue();
                return is_string($value) ? $value : '';
            }
        }

        return '';
    }

    private function map(ApiException $exception): IdentitySettingsException
    {
        if (!in_array($exception->getCode(), [400, 401, 403, 410, 422], true)) {
            return new IdentitySettingsException('Identity request failed', previous: $exception);
        }

        $raw = (string) $exception->getResponseBody();
        $decoded = json_decode($raw, true);
        $message = 'Request failed';
        $redirect = null;

        if (is_array($decoded)) {
            if (isset($decoded['error']['message']) && is_string($decoded['error']['message'])) {
                $message = $decoded['error']['message'];
            }
            if (isset($decoded['redirect_browser_to']) && is_string($decoded['redirect_browser_to'])) {
                $redirect = $decoded['redirect_browser_to'];
            }
            if ($redirect === null && isset($decoded['ui']) && is_array($decoded['ui'])) {
                $message = $this->firstUiMessage($decoded['ui']) ?? $message;
            }
        }

        return new IdentitySettingsException($message, $redirect, $exception);
    }

    /**
     * Kratos puts a complaint either on the form or on the field it is about, a wrong code for one.
     *
     * @param array<string, mixed> $ui
     */
    private function firstUiMessage(array $ui): ?string
    {
        $groups = [$ui['messages'] ?? []];
        foreach (is_array($ui['nodes'] ?? null) ? $ui['nodes'] : [] as $node) {
            $groups[] = is_array($node) ? ($node['messages'] ?? []) : [];
        }

        foreach ($groups as $messages) {
            foreach (is_array($messages) ? $messages : [] as $entry) {
                if (is_array($entry) && isset($entry['text']) && is_string($entry['text'])) {
                    return $entry['text'];
                }
            }
        }

        return null;
    }
}