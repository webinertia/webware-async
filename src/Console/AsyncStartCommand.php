<?php

declare(strict_types=1);

namespace Webware\Async\Console;

use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\ExceptionInterface as ConsoleException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Webware\Async\ConfigProvider;
use Webware\Async\Exception\ConfigurationException;
use Webware\Async\Exception\ExceptionInterface;
use Webware\Async\Launcher\LauncherInterface;

use function ctype_digit;
use function sprintf;

#[AsCommand(name: 'async:start', description: 'Starts the TrueAsync HTTP server')]
final class AsyncStartCommand extends Command
{
    public const int EXIT_FAILED        = 1;
    public const int EXIT_CONFIGURATION = 2;

    /**
     * @throws ConsoleException
     */
    public function __construct(
        private readonly LauncherInterface $launcher,
    ) {
        parent::__construct();
    }

    /**
     * @throws ConsoleException
     */
    #[Override]
    protected function configure(): void
    {
        $this->addOption('workers', null, InputOption::VALUE_REQUIRED, 'Number of workers for this run');
        $this->addOption('host', null, InputOption::VALUE_REQUIRED, 'Host of the first listener for this run');
        $this->addOption('port', null, InputOption::VALUE_REQUIRED, 'Port of the first listener for this run');
        $this->addOption('hot-reload', null, InputOption::VALUE_NONE, 'Reload workers when watched files change');
    }

    /**
     * @throws ConsoleException
     */
    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            return $this->launcher->launch($this->overrides($input));
        } catch (ConfigurationException $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return self::EXIT_CONFIGURATION;
        } catch (ExceptionInterface $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return self::EXIT_FAILED;
        }
    }

    /**
     * @throws ConfigurationException
     */
    private function integer(string $option, string $value): int
    {
        if (! ctype_digit($value)) {
            throw new ConfigurationException(sprintf('The --%s option must be a positive integer.', $option));
        }

        return (int) $value;
    }

    /**
     * @return array<string, mixed>
     * @throws ConfigurationException
     * @throws ConsoleException
     */
    private function overrides(InputInterface $input): array
    {
        $overrides = [];

        /** @var string|null $workers */
        $workers = $input->getOption('workers');
        if (null !== $workers) {
            $overrides[ConfigProvider::WORKERS] = $this->integer('workers', $workers);
        }

        $listener = [];

        /** @var string|null $host */
        $host = $input->getOption('host');
        if (null !== $host) {
            $listener['host'] = $host;
        }

        /** @var string|null $port */
        $port = $input->getOption('port');
        if (null !== $port) {
            $listener['port'] = $this->integer('port', $port);
        }

        if ([] !== $listener) {
            $overrides[ConfigProvider::LISTENERS] = [$listener];
        }

        if (true === $input->getOption('hot-reload')) {
            $overrides[ConfigProvider::HOT_RELOAD] = ['enabled' => true];
        }

        return $overrides;
    }
}
