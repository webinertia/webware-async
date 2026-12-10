<?php

declare(strict_types=1);

namespace Webware\Async\Console;

use Override;
use Psl\Exception\InvariantViolationException;
use Psl\Type;
use Psl\Type\Exception\Exception as TypeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\ExceptionInterface as ConsoleException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Webware\Async\Exception\ExceptionInterface;
use Webware\Async\Process\RunState;

use function sprintf;
use function usleep;

use const SIGTERM;

#[AsCommand(name: 'async:stop', description: 'Stops the running TrueAsync HTTP server')]
final class AsyncStopCommand extends Command
{
    public const int EXIT_NOT_RUNNING = 1;
    public const int EXIT_TIMEOUT     = 3;

    private const int DEFAULT_TIMEOUT   = 15;
    private const int POLL_MICROSECONDS = 100_000;

    /**
     * @throws ConsoleException
     */
    public function __construct(
        private readonly RunState $runState,
    ) {
        parent::__construct();
    }

    /**
     * @throws ConsoleException
     */
    #[Override]
    protected function configure(): void
    {
        $this->addOption(
            'timeout',
            null,
            InputOption::VALUE_REQUIRED,
            'Seconds to wait for the server to exit',
            (string) self::DEFAULT_TIMEOUT,
        );
    }

    /**
     * @throws ConsoleException
     * @throws InvariantViolationException
     */
    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $timeout = Type\positive_int()->coerce($input->getOption('timeout'));
            $record  = $this->runState->current();

            if (null === $record) {
                $output->writeln('<comment>The server is not running.</comment>');

                return self::EXIT_NOT_RUNNING;
            }

            $this->runState->signal($record, SIGTERM);

            for ($waited = 0; $waited < ($timeout * 1_000_000); $waited += self::POLL_MICROSECONDS) {
                if (null === $this->runState->current()) {
                    $output->writeln(sprintf('Stopped the server (pid %d).', $record->pid));

                    return self::SUCCESS;
                }

                usleep(self::POLL_MICROSECONDS);
            }

            $output->writeln(sprintf(
                '<error>The server (pid %d) did not exit within %d seconds.</error>',
                $record->pid,
                $timeout,
            ));

            return self::EXIT_TIMEOUT;
        } catch (TypeException $exception) {
            $output->writeln(sprintf(
                '<error>The --timeout option must be a positive integer: %s</error>',
                $exception->getMessage(),
            ));

            return self::FAILURE;
        } catch (ExceptionInterface $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return self::FAILURE;
        }
    }
}
