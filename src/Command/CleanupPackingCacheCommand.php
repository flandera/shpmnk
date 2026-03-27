<?php

declare(strict_types = 1);

namespace App\Command;

use App\Repository\PackingCacheKeyRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:packing-cache:cleanup', description: 'Cleanup stale packing cache entries.')]
final class CleanupPackingCacheCommand extends Command
{
    public function __construct(private PackingCacheKeyRepository $cacheKeyRepository)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('cold-days', null, InputOption::VALUE_REQUIRED, 'Retention for low-hit entries.', '30')
            ->addOption('hot-days', null, InputOption::VALUE_REQUIRED, 'Retention for hot entries.', '180')
            ->addOption('hot-threshold', null, InputOption::VALUE_REQUIRED, 'Minimum hit count for hot entries.', '10');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $coldDaysOption = $input->getOption('cold-days');
        $hotDaysOption = $input->getOption('hot-days');
        $hotThresholdOption = $input->getOption('hot-threshold');
        if (!\is_string($coldDaysOption) || !\is_string($hotDaysOption) || !\is_string($hotThresholdOption)) {
            $io->error('Invalid options: expected string values for numeric options.');

            return Command::INVALID;
        }

        $coldDays = (int) $coldDaysOption;
        $hotDays = (int) $hotDaysOption;
        $hotThreshold = (int) $hotThresholdOption;

        if ($coldDays <= 0 || $hotDays <= 0 || $hotThreshold < 0) {
            $io->error('Invalid options: cold-days and hot-days must be > 0, hot-threshold must be >= 0.');

            return Command::INVALID;
        }

        if ($hotDays < $coldDays) {
            $io->error('Invalid options: hot-days must be greater than or equal to cold-days.');

            return Command::INVALID;
        }

        $deleted = $this->cacheKeyRepository->deleteExpired(
            coldDays: $coldDays,
            hotDays: $hotDays,
            hotThreshold: $hotThreshold,
        );

        $io->success(\sprintf('Deleted %d stale packing cache key entries.', $deleted));

        return Command::SUCCESS;
    }
}
