<?php

declare(strict_types=1);

namespace App\Api;

use App\Context\Identity\InvitedAddresses;
use App\Context\Identity\KratosIdentities;
use App\Context\Team\TeamDesk;
use App\Context\User\IdentityAlreadyLinkedException;
use App\Context\User\InviteMissingException;
use App\Context\User\Registration;
use InvalidArgumentException;
use JsonException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;

final readonly class RegistrationController
{
    private const string SIGN_UP = 'registration';

    public function __construct(
        private Registration $registration,
        private TeamDesk $team,
        private KratosIdentities $identities,
        private InvitedAddresses $invited,
        private DataResponseFactoryInterface $responses,
        private ResponseFactoryInterface $raw,
        private RequestProviderInterface $requests,
    ) {}

    public function create(): ResponseInterface
    {
        $body = $this->requests->get()->getParsedBody();
        $userId = is_array($body) && is_string($body['userId'] ?? null) ? $body['userId'] : '';
        $email = is_array($body) && is_string($body['email'] ?? null) ? $body['email'] : '';
        $stage = is_array($body) && is_string($body['stage'] ?? null) ? $body['stage'] : '';

        if ($stage === self::SIGN_UP) {
            return $this->invited->has($email)
                ? $this->responses->createResponse(['status' => 'invited'])
                : $this->interrupt('There is no invitation for this e-mail address. Ask the person who invited you to send one.', 400);
        }

        $quiet = $stage !== '';

        try {
            if (!$this->identities->hasVerifiedEmail($userId, $email)) {
                return $quiet
                    ? $this->responses->createResponse(['status' => 'unverified'])
                    : $this->interrupt('Confirm your e-mail address with the code we sent you before your account is linked.', 403);
            }

            if ($this->team->join($userId, $email) === null) {
                $this->registration->accept($userId, $email);
            }
        } catch (InviteMissingException $exception) {
            return $quiet
                ? $this->responses->createResponse(['status' => 'skipped'])
                : $this->interrupt('There is no invitation for this e-mail address.', 400);
        } catch (IdentityAlreadyLinkedException $exception) {
            return $quiet
                ? $this->responses->createResponse(['status' => 'skipped'])
                : $this->interrupt($exception->getMessage(), 409);
        } catch (InvalidArgumentException $exception) {
            return $this->interrupt($exception->getMessage(), 400);
        }

        return $this->responses->createResponse(['status' => 'ok']);
    }

    private function interrupt(string $text, int $code): ResponseInterface
    {
        try {
            $payload = json_encode([
                'messages' => [[
                    'instance_ptr' => '#/',
                    'messages' => [[
                        'id' => 4000001,
                        'text' => $text,
                        'type' => 'error',
                    ]],
                ]],
            ], JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $payload = '{"messages":[]}';
        }

        $response = $this->raw->createResponse($code);
        $response->getBody()->write($payload);

        return $response->withHeader('Content-Type', 'application/json');
    }
}
