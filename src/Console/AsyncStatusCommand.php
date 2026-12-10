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

use function implode;
use function sprintf;

#[AsCommand(name: 'async:status', description: 'Shows whether the TrueAsync HTTP server is running')]
final class AsyncStatusCommand extends Command
{
    public const int EXIT_NOT_RUNNING = 1;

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
                $output->writeln('The server is not running.');

                return self::EXIT_NOT_RUNNING;
            }

            $output->writeln(sprintf('The server is running (pid %d).', $record->pid));
            $output->writeln(sprintf(
                'Workers:   %d%s',
                $record->workers,
                1 === $record->workers ? ' (coroutines in one process)' : '',
            ));
            $output->writeln(sprintf('Listeners: %s', implode(', ', $record->listeners)));

            return self::SUCCESS;
        } catch (ExceptionInterface $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return self::FAILURE;
        }
    }
}
