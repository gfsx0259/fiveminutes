<?php

declare(strict_types=1);

namespace App\Command;

use Beeterty\ClickHouse\Client;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Yiisoft\Aliases\Aliases;

#[AsCommand('clickhouse:migrate', 'Creates the ClickHouse tables')]
final class ClickHouseMigrateCommand extends Command
{
    private const array SCHEMAS = ['leads', 'postback_deliveries', 'crm_deliveries', 'lead_conversion_stats'];

    public function __construct(
        private readonly Client $clickhouse,
        private readonly Aliases $aliases,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        foreach (self::SCHEMAS as $table) {
            $sql = file_get_contents($this->aliases->get('@root/clickhouse/' . $table . '.sql'));
            if ($sql === false || $sql === '') {
                throw new RuntimeException('ClickHouse schema file is missing: ' . $table);
            }

            foreach ($this->statements($sql) as $statement) {
                $this->clickhouse->execute($statement);
            }
            $output->writeln($table);
        }

        return Command::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function statements(string $sql): array
    {
        $statements = [];
        foreach (explode(';', $sql) as $statement) {
            $statement = trim($statement);
            if ($statement !== '') {
                $statements[] = $statement;
            }
        }

        return $statements;
    }
}
