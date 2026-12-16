<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Lead\ConversionStatsRepository;
use App\Context\Organization\OrganizationRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('clickhouse:rebuild-conversion-stats', 'Rebuild lead conversion aggregates in ClickHouse')]
final class RebuildConversionStatsCommand extends Command
{
    public function __construct(
        private readonly ConversionStatsRepository $stats,
        private readonly OrganizationRepository $organizations,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('organization', 'o', InputOption::VALUE_REQUIRED, 'Organization UUID');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $organizationId = $input->getOption('organization');
        if (is_string($organizationId) && $organizationId !== '') {
            $this->stats->rebuildOrganization($organizationId);
            $output->writeln($organizationId);

            return Command::SUCCESS;
        }

        foreach ($this->organizations->findAll() as $organization) {
            $id = $organization->getId();
            $this->stats->rebuildOrganization($id);
            $output->writeln($id);
        }

        return Command::SUCCESS;
    }
}
