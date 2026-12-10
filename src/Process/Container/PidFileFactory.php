<?php

declare(strict_types=1);

namespace Webware\Async\Process\Container;

use Psl\Env;
use Psl\Exception\InvariantViolationException;
use Psl\Type;
use Psl\Type\Exception\Exception as TypeException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Webware\Async\ConfigProvider;
use Webware\Async\PathResolver;
use Webware\Async\Process\PidFile;

final readonly class PidFileFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws Env\Exception\RuntimeException
     * @throws InvariantViolationException
     * @throws NotFoundExceptionInterface
     * @throws TypeException
     */
    public function __invoke(ContainerInterface $container): PidFile
    {
        $config = Type\shape(
            [
                ConfigProvider::HTTP_SERVER => Type\shape(
                    [ConfigProvider::PID_FILE => Type\non_empty_string()],
                    allowUnknownFields: true,
                ),
            ],
            allowUnknownFields: true,
        )->assert($container->get('config'));

        $paths = new PathResolver(Env\current_dir());

        return new PidFile(Type\non_empty_string()->assert($paths->absolute(
            $config[ConfigProvider::HTTP_SERVER][ConfigProvider::PID_FILE],
        )));
    }
}
