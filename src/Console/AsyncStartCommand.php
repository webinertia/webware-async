<?php

declare(strict_types=1);

namespace Webware\Async\Console;

use Closure;
use Override;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\LogicException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Webware\Async\Runtime\AsyncServerStarterInterface;

#[AsCommand(
    name       : 'async:start',
    description: 'Start the TrueAsync HTTP server',
)]
final class AsyncStartCommand extends Command
{
    /**
     * @param array<array-key, mixed> $asyncConfig
     * @param Closure(): RequestHandlerInterface $handler
     * @throws LogicException
     */
    public function __construct(
        private readonly array $asyncConfig,
        private readonly Closure $handler,
        private readonly AsyncServerStarterInterface $starter,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->starter->start($this->asyncConfig, $this->handler);

        return Command::SUCCESS;
    }
}
