<?php

declare(strict_types=1);

namespace Webware\Async\Console;

use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\ExceptionInterface as ConsoleException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Webware\Async\Exception\ExceptionInterface;
use Webware\Async\Process\RunState;

use function sprintf;

use const SIGHUP;

#[AsCommand(
    name       : 'async:reload',
    description: 'Restarts the workers of the running server, keeping the listeners open',
)]
final class AsyncReloadCommand extends Command
{
    public const int EXIT_NOT_RUNNING   = 1;
    public const int EXIT_SINGLE_WORKER = 4;

    /**
     * @throws ConsoleException
     */
    public function __construct(
        private readonly RunState $runState,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $record = $this->runState->current();

            if (null === $record) {
                $output->writeln('<comment>The server is not running.</comment>');

                return self::EXIT_NOT_RUNNING;
            }

            if (1 === $record->workers) {
                $output->writeln(
                    '<comment>The server runs one worker, and the extension reloads only a worker pool. Restart it, or start it with --workers.</comment>',
                );

                return self::EXIT_SINGLE_WORKER;
            }

            $this->runState->signal($record, SIGHUP);
            $output->writeln(sprintf(
                'Asked the server (pid %d) to reload its %d workers.',
                $record->pid,
                $record->workers,
            ));

            return self::SUCCESS;
        } catch (ExceptionInterface $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return self::FAILURE;
        }
    }
}
