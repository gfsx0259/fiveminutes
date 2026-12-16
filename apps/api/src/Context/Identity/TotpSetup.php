<?php

declare(strict_types=1);

namespace App\Context\Identity;

use Ory\Client\Model\SettingsFlow;

/**
 * What a settings flow says about the authenticator app.
 * While the factor is off the flow carries a fresh secret and its QR picture; once it is on, only the way to remove it.
 */
final readonly class TotpSetup
{
    private const string GROUP = 'totp';

    private bool $enabled;
    private ?string $qr;
    private ?string $secret;

    public function __construct(SettingsFlow $flow)
    {
        $enabled = false;
        $qr = null;
        $secret = null;

        foreach ($flow->getUi()?->getNodes() ?? [] as $node) {
            if ($node->getGroup() !== self::GROUP) {
                continue;
            }
            $attributes = $node->getAttributes();
            if ($attributes->getName() === 'totp_unlink') {
                $enabled = true;
            }
            if ($attributes->getId() === 'totp_qr') {
                $qr = $attributes->getSrc();
            }
            if ($attributes->getId() === 'totp_secret_key') {
                $secret = $attributes->getText()?->getText();
            }
        }

        $this->enabled = $enabled;
        $this->qr = $qr;
        $this->secret = $secret;
    }

    /**
     * @return array{enabled: bool, qr: string|null, secret: string|null}
     */
    public function toArray(): array
    {
        return ['enabled' => $this->enabled, 'qr' => $this->qr, 'secret' => $this->secret];
    }
}
