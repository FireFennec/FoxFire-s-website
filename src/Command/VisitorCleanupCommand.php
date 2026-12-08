<?php

namespace App\Command;

use App\Repository\WebsiteVisitorRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:visitor:cleanup',
    description: 'Remove visitor identifiers older than 30 days.',
)]
class VisitorCleanupCommand extends Command
{
    public function __construct(
        private readonly WebsiteVisitorRepository $visitorRepository,
    ) {
        parent::__construct();
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);

        $deletedVisitors = $this->visitorRepository
            ->deleteExpiredVisitors();

        $io->success(sprintf(
            'Removed %d expired visitor records.',
            $deletedVisitors
        ));

        return Command::SUCCESS;
    }
}
