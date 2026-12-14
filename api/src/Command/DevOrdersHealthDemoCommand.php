<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Organization\OrganizationRepository;
use Cycle\Database\DatabaseProviderInterface;
use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Restages today's day orders into Attention / Watch / On track / Wait / Paused
 * so the Orders tree traffic lights can be demoed (dev/stage only).
 */
#[AsCommand('dev:orders-health', 'Restage today\'s day orders into traffic-light demo windows (dev/stage only)')]
final class DevOrdersHealthDemoCommand extends Command
{
    public function __construct(
        private readonly OrganizationRepository $organizations,
        private readonly DatabaseProviderInterface $db,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('apex', null, InputOption::VALUE_REQUIRED, 'Organization apex', 'chase.io');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $apex = trim((string) $input->getOption('apex'));
        $org = $this->organizations->findByApex($apex);
        if ($org === null) {
            $output->writeln(sprintf('<error>No organization for apex %s</error>', $apex));

            return Command::FAILURE;
        }

        $database = $this->db->database();
        $rows = $database->query(
            "SELECT id::text AS id, timezone
             FROM orders
             WHERE organization_id = ?
               AND stock = false
               AND service_on = CURRENT_DATE
             ORDER BY created_at ASC",
            [$org->getId()],
        )->fetchAll();

        if ($rows === []) {
            $output->writeln(sprintf('No day orders for today under %s.', $apex));

            return Command::SUCCESS;
        }

        /** @var list<array{label: string, volume: int, supplied: int, open: string, close: string, status: string, pause: ?string}> $stages */
        $stages = [
            ['label' => 'attention', 'volume' => 10, 'supplied' => 2, 'open' => '-4 hours', 'close' => '+40 minutes', 'status' => 'in_progress', 'pause' => null],
            ['label' => 'attention', 'volume' => 8, 'supplied' => 0, 'open' => '-2 hours', 'close' => '+25 minutes', 'status' => 'in_progress', 'pause' => null],
            ['label' => 'watch', 'volume' => 10, 'supplied' => 2, 'open' => '-5 hours', 'close' => '+2 hours', 'status' => 'in_progress', 'pause' => null],
            ['label' => 'watch', 'volume' => 10, 'supplied' => 3, 'open' => '-3 hours', 'close' => '+150 minutes', 'status' => 'in_progress', 'pause' => null],
            ['label' => 'on-track-fill', 'volume' => 10, 'supplied' => 8, 'open' => '-6 hours', 'close' => '+6 hours', 'status' => 'in_progress', 'pause' => null],
            ['label' => 'on-track-runway', 'volume' => 10, 'supplied' => 3, 'open' => '00:00', 'close' => '23:59', 'status' => 'in_progress', 'pause' => null],
            ['label' => 'wait', 'volume' => 10, 'supplied' => 0, 'open' => '+4 hours', 'close' => '23:59', 'status' => 'in_progress', 'pause' => null],
            ['label' => 'paused', 'volume' => 4, 'supplied' => 0, 'open' => '-1 hours', 'close' => '+3 hours', 'status' => 'paused', 'pause' => 'manual'],
        ];

        foreach ($rows as $index => $row) {
            $stage = $stages[$index] ?? $stages[array_key_last($stages)];
            $zone = new DateTimeZone((string) ($row['timezone'] ?: 'Europe/Moscow'));
            $now = new DateTimeImmutable('now', $zone);
            $opens = $this->wallTime($now, $stage['open']);
            $closes = $this->wallTime($now, $stage['close']);
            if ($opens >= $closes) {
                $opens = $now->modify('-2 hours')->format('H:i:s');
                $closes = $now->modify('+1 hour')->format('H:i:s');
            }

            $database->execute(
                'UPDATE orders
                 SET volume = ?,
                     supplied_count = ?,
                     opens_at = ?::time,
                     closes_at = ?::time,
                     status = ?::order_status,
                     pause_reason = ?,
                     updated_at = NOW()
                 WHERE id = ?::uuid',
                [
                    $stage['volume'],
                    $stage['supplied'],
                    $opens,
                    $closes,
                    $stage['status'],
                    $stage['pause'],
                    $row['id'],
                ],
            );

            $output->writeln(sprintf(
                '%s → %s  %d/%d  %s–%s  %s',
                substr((string) $row['id'], 0, 8),
                $stage['label'],
                $stage['supplied'],
                $stage['volume'],
                substr($opens, 0, 5),
                substr($closes, 0, 5),
                $stage['status'],
            ));
        }

        $output->writeln(sprintf('Restaged %d day order(s) for %s. Refresh Orders tree.', count($rows), $apex));

        return Command::SUCCESS;
    }

    private function wallTime(DateTimeImmutable $now, string $spec): string
    {
        if (preg_match('/^\d{2}:\d{2}$/', $spec) === 1) {
            return $spec . ':00';
        }
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $spec) === 1) {
            return $spec;
        }

        return $now->modify($spec)->format('H:i:s');
    }
}
