<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Crm\CrmAdapterImporter;
use App\Context\Organization\OrganizationRepository;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('crm:import-adapters', 'Loads CRM adapters from a JSON file into an organization')]
final class CrmImportAdaptersCommand extends Command
{
    public function __construct(
        private readonly CrmAdapterImporter $importer,
        private readonly OrganizationRepository $organizations,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('apex', InputArgument::REQUIRED, 'Apex domain of the organization, like chase.io');
        $this->addArgument('file', InputArgument::OPTIONAL, 'JSON file with adapters', dirname(__DIR__, 2) . '/resources/crm-adapters.json');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $organization = $this->organizations->findByApex((string) $input->getArgument('apex'));
        if ($organization === null) {
            $output->writeln('Organization was not found');

            return Command::FAILURE;
        }
        $file = (string) $input->getArgument('file');
        $json = is_file($file) ? file_get_contents($file) : false;
        if ($json === false) {
            $output->writeln('File was not found: ' . $file);

            return Command::FAILURE;
        }
        try {
            $result = $this->importer->import($organization->getId(), $json);
        } catch (InvalidArgumentException $exception) {
            $output->writeln($exception->getMessage());

            return Command::FAILURE;
        }
        $output->writeln(sprintf('added %d, updated %d, failed %d', count($result['added']), count($result['updated']), count($result['failed'])));
        foreach ($result['failed'] as $slug => $message) {
            $output->writeln('  ' . $slug . ': ' . $message);
        }

        return $result['failed'] === [] ? Command::SUCCESS : Command::FAILURE;
    }
}
