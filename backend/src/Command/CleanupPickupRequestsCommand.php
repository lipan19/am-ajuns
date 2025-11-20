<?php

namespace App\Command;

use App\Repository\PickupRequestRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:cleanup-pickup-requests',
    description: 'Cleanup old pickup requests (run daily at end of day)',
)]
class CleanupPickupRequestsCommand extends Command
{
    public function __construct(
        private PickupRequestRepository $pickupRequestRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'all',
                null,
                InputOption::VALUE_NONE,
                'Delete all pickup requests, including today\'s'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $deleteAll = $input->getOption('all');

        try {
            if ($deleteAll) {
                // Delete ALL pickup requests
                $deleted = $this->pickupRequestRepository->deleteAll();
                $io->success(sprintf('Successfully deleted all %d pickup request(s).', $deleted));
            } else {
                // Delete all pickup requests before today
                $today = new \DateTimeImmutable('today');
                $deleted = $this->pickupRequestRepository->deleteBeforeDate($today);
                $io->success(sprintf('Successfully deleted %d old pickup request(s).', $deleted));
            }

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error(sprintf('Failed to cleanup pickup requests: %s', $e->getMessage()));

            return Command::FAILURE;
        }
    }
}

