<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Organization\OrganizationRepository;
use Beeterty\ClickHouse\Client;
use Cycle\Database\DatabaseProviderInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Clears lead/order pipeline data for one org so the stack can refill cleanly.
 * Keeps users, organizations, presets, CRM adapters/connections, and teams.
 * Intended for chase.io (and other) test stacks — never a silent prod wipe.
 */
#[AsCommand('dev:wipe-pipeline', 'Wipe leads/orders/offers/settlements for one organization (test stacks)')]
final class WipePipelineCommand extends Command
{
    private const int CHUNK = 1000;

    /** @var list<string> */
    private const array CH_TABLES = [
        'leads',
        'lead_conversion_stats',
        'crm_deliveries',
        'postback_deliveries',
    ];

    public function __construct(
        private readonly OrganizationRepository $organizations,
        private readonly DatabaseProviderInterface $db,
        private readonly Client $clickhouse,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('apex', null, InputOption::VALUE_REQUIRED, 'Organization apex, e.g. chase.io')
            ->addOption('confirm', null, InputOption::VALUE_NONE, 'Required. Actually wipe.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $apex = trim((string) $input->getOption('apex'));
        if ($apex === '') {
            $output->writeln('Pass --apex, for example --apex=chase.io.');

            return Command::INVALID;
        }
        if (!$input->getOption('confirm')) {
            $output->writeln('Refusing without --confirm. Example: php yii dev:wipe-pipeline --apex=chase.io --confirm');

            return Command::INVALID;
        }

        $organization = $this->organizations->findByApex($apex);
        if ($organization === null) {
            $output->writeln('Organization ' . $apex . ' was not found.');

            return Command::FAILURE;
        }

        $orgId = $organization->getId();
        $database = $this->db->database();

        $database->execute('DELETE FROM live_day_inject_items WHERE organization_id = ?', [$orgId]);
        $output->writeln('pg live_day_inject_items');

        $database->execute(
            'DELETE FROM wallet_settlement_claims
             WHERE lead_uuid IN (SELECT lead_uuid FROM lead_placements WHERE order_id IN (SELECT id FROM orders WHERE organization_id = ?))
                OR lead_uuid IN (SELECT lead_uuid FROM wallet_transactions WHERE organization_id = ? AND lead_uuid IS NOT NULL)',
            [$orgId, $orgId],
        );
        $output->writeln('pg wallet_settlement_claims');

        $database->execute(
            'DELETE FROM lead_conversion_notes WHERE actor_id IN (SELECT id FROM users WHERE organization_id = ?)',
            [$orgId],
        );
        $output->writeln('pg lead_conversion_notes');

        $database->execute(
            'DELETE FROM wallet_transactions WHERE organization_id = ? AND lead_uuid IS NOT NULL',
            [$orgId],
        );
        $output->writeln('pg wallet_transactions (lead-tied)');

        $database->execute(
            "DELETE FROM team_assets
             WHERE kind = 'order'
               AND asset_id IN (SELECT id FROM orders WHERE organization_id = ?)",
            [$orgId],
        );
        $output->writeln('pg team_assets (orders)');

        $database->execute(
            'DELETE FROM lead_placements WHERE order_id IN (SELECT id FROM orders WHERE organization_id = ?)',
            [$orgId],
        );
        $shelved = array_map(
            static fn (array $row): string => (string) $row['uuid'],
            $this->clickhouse->query('SELECT toString(uuid) AS uuid FROM leads WHERE organization_id = :organization_id', ['organization_id' => $orgId])->rows(),
        );
        foreach (array_chunk($shelved, self::CHUNK) as $uuids) {
            $database->execute(
                'DELETE FROM lead_placements WHERE order_id IS NULL AND lead_uuid IN (' . implode(',', array_fill(0, count($uuids), '?')) . ')',
                $uuids,
            );
        }
        $output->writeln('pg lead_placements');

        $database->execute('DELETE FROM offers WHERE organization_id = ?', [$orgId]);
        $output->writeln('pg offers');

        $database->execute('DELETE FROM orders WHERE organization_id = ?', [$orgId]);
        $output->writeln('pg orders');

        foreach (self::CH_TABLES as $table) {
            try {
                $this->clickhouse->execute(
                    'ALTER TABLE ' . $table . ' DELETE WHERE organization_id = :organization_id',
                    ['organization_id' => $orgId],
                );
                $output->writeln('ch ' . $table);
            } catch (\Throwable $exception) {
                $output->writeln('ch ' . $table . ' skipped: ' . $exception->getMessage());
            }
        }

        $output->writeln('wiped pipeline for ' . $apex);

        return Command::SUCCESS;
    }
}
