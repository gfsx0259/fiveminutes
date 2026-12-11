<?php

declare(strict_types=1);

namespace App\Command;

use App\Clock;
use App\Context\Lead\LeadFingerprints;
use App\Context\Lead\LeadRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('lead:fingerprints', 'Remembers the phones and e-mails of the leads of the last 30 days, so their duplicates are rejected')]
final class LeadFingerprintsCommand extends Command
{
    public function __construct(
        private readonly LeadRepository $leads,
        private readonly LeadFingerprints $fingerprints,
        private readonly Clock $clock,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('batch', null, InputOption::VALUE_REQUIRED, 'Leads per batch', '1000');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $since = $this->clock->now()->modify('-' . LeadFingerprints::DAYS . ' days');
        $batch = max(1, (int) $input->getOption('batch'));
        $seen = 0;
        $claimed = 0;
        $last = null;
        do {
            $page = $this->leads->receivedSince($since, $last, $batch);
            foreach ($page as $lead) {
                $claimed += count($this->fingerprints->claim($lead));
                $last = $lead;
                ++$seen;
            }
            $output->writeln(sprintf('%d lead(s) read, %d contact(s) remembered', $seen, $claimed));
        } while ($page->count() === $batch);

        return Command::SUCCESS;
    }
}
