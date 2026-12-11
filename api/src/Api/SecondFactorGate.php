<?php

declare(strict_types=1);

namespace App\Api;

use App\Context\Identity\CurrentUser;
use App\Context\Identity\KratosSessions;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Context\Identity\SecondFactor;
use App\Context\User\SignInTrace;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;

/**
 * Stops a person who owes a second factor before the cabinet routes.
 * The session and the identity settings stay outside the gate: that is where the factor is turned on.
 * A request with no session passes: the route answers it the way it always did.
 */
final readonly class SecondFactorGate implements MiddlewareInterface
{
    public function __construct(
        private KratosSessions $sessions,
        private CurrentUser $currentUser,
        private SecondFactor $secondFactor,
        private SignInTrace $trace,
        private DataResponseFactoryInterface $responses,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $cookie = $request->getHeaderLine('Cookie');

        try {
            $session = $this->sessions->read($cookie);
            $this->trace->note($session, $request);
            if ($this->secondFactor->isPassed($session)) {
                return $handler->handle($request);
            }
            $seat = $this->currentUser->seatOf($session, $cookie);
        } catch (NoSessionException|NoAccountException) {
            return $handler->handle($request);
        }

        if ($this->secondFactor->isMandatoryFor($seat)) {
            return $this->responses->createResponse(
                ['error' => 'Turn on two-factor authentication to continue', 'secondFactorOwed' => true],
                403,
            );
        }

        return $handler->handle($request);
    }
}
