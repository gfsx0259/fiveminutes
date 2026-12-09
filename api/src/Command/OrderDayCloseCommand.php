<?php

declare(strict_types=1);

namespace App\Command;

use App\Clock;
use App\Context\Lead\LiveDayInjectStore;
use App\Context\Market\Order;
use App\Context\Market\OrderRepository;
use App\Context\Tree\OrderPool;
use Cycle\ORM\EntityManagerInterface;
use DateTimeZone;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Closes day orders whose service date is before "today" in the order timezone:
 * in_progress / paused → finished (even if volume was not filled).
 *
 * Stock orders are excluded. Idempotent — safe hourly via Ofelia (covers multi-TZ midnights).
 */
#[AsCommand(
    name: 'cron:orders:sync',
    description: 'Expire day orders: finish incomplete past-date in_progress/paused',
)]
final class OrderDayCloseCommand extends Command
{
    public function __construct(
        private readonly Clock $clock,
        private readonly OrderRepository $orders,
        private readonly EntityManagerInterface $entityManager,
        private readonly OrderPool $pool,
        private readonly LiveDayInjectStore $liveDayInjectStore,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $now = $this->clock->now();
        $finished = 0;

        foreach ($this->orders->findOpenDayOrders() as $order) {
            if (!$order instanceof Order) {
                continue;
            }
            $serviceOn = $order->getServiceOn();
            if ($serviceOn === null) {
                continue;
            }

            $today = $now->setTimezone(new DateTimeZone($order->getTimezone()))->format('Y-m-d');
            $day = $serviceOn->format('Y-m-d');
            if ($day >= $today) {
                continue;
            }

            $order->finish($now);
            $this->entityManager->persist($order);
            $this->entityManager->run();
            $this->pool->publish($order, $now->setTimezone(new DateTimeZone('UTC')));
            $this->liveDayInjectStore->cancelScheduledForOrder($order->getId());
            $finished++;

            $io->writeln(sprintf(
                'Finished order %s (service_on=%s, today=%s %s)',
                $order->getId(),
                $day,
                $today,
                $order->getTimezone(),
            ));
        }

        $io->success(sprintf('Order day close done: finished=%d', $finished));

        return Command::SUCCESS;
    }
}
