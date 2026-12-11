<?php

declare(strict_types=1);

namespace App\Context\User;

use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use Ory\Client\Model\Session;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Redis;
use RedisException;
use Throwable;

final readonly class SignInTrace
{
    private const int DAY = 90000;

    public function __construct(
        private Redis $redis,
        private CurrentUser $currentUser,
        private AccountTraces $traces,
        private ClientAddress $addresses,
        private LoggerInterface $logger,
    ) {}

    public function note(Session $session, ServerRequestInterface $request): void
    {
        $ip = $this->addresses->of($request);
        $identityId = (string) $session->getIdentity()?->getId();
        if ($ip === '' || $identityId === '' || !$this->firstToday($identityId, $ip)) {
            return;
        }
        try {
            $seat = $this->currentUser->seatOf($session, $request->getHeaderLine('Cookie'));
            if ($seat->getImpersonator() === null) {
                $this->traces->seen($seat->getAccount(), $ip);
            }
        } catch (NoAccountException) {
            return;
        } catch (Throwable $exception) {
            $this->logger->warning('Sign-in trace was not saved', ['error' => $exception->getMessage()]);
        }
    }

    private function firstToday(string $identityId, string $ip): bool
    {
        try {
            return $this->redis->set('trace:' . $identityId . ':' . $ip . ':' . gmdate('Ymd'), '1', ['nx', 'ex' => self::DAY]) === true;
        } catch (RedisException) {
            return true;
        }
    }
}
