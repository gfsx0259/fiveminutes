<?php

declare(strict_types=1);

namespace App\Command;

use App\Clock;
use App\Context\Market\Offer;
use App\Context\Market\OfferRepository;
use App\Context\Market\OfferStatus;
use Cycle\ORM\EntityManagerInterface;
use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Closes day offers whose service date is before UTC today:
 * - pending → rejected (never approved)
 * - approved → finished (even if volume was not filled)
 *
 * Stock offers are excluded. Idempotent — safe hourly via Ofelia (covers UTC midnight).
 */
#[AsCommand(
    name: 'cron:offers:sync',
    description: 'Expire day offers: reject stale pending, finish incomplete approved',
)]
final class OfferDayCloseCommand extends Command
{
    public function __construct(
        private readonly Clock $clock,
        private readonly OfferRepository $offers,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $today = $this->utcToday();

        $rejected = 0;
        $finished = 0;

        foreach ($this->offers->findExpiredOpenDayOffers($today) as $offer) {
            if (!$offer instanceof Offer) {
                continue;
            }
            $before = $offer->getStatus();
            $offer->expire($this->clock->now());
            $this->entityManager->persist($offer);
            $this->entityManager->run();

            if ($before === OfferStatus::Pending) {
                $rejected++;
            } else {
                $finished++;
            }
            $io->writeln(sprintf(
                'Closed offer %s (%s → %s, service_on=%s)',
                $offer->getId(),
                $before->value,
                $offer->getStatus()->value,
                $offer->getServiceOn()?->format('Y-m-d') ?? '',
            ));
        }

        $io->success(sprintf(
            'Offer day close done: rejected=%d, finished=%d, today_utc=%s',
            $rejected,
            $finished,
            $today->format('Y-m-d'),
        ));

        return Command::SUCCESS;
    }

    private function utcToday(): DateTimeImmutable
    {
        $now = $this->clock->now()->setTimezone(new DateTimeZone('UTC'));

        return $now->setTime(0, 0);
    }
}
