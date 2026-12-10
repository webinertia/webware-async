<?php

declare(strict_types=1);

namespace Webware\Async\Process;

use Psl\Async\Exception\CancelledException;
use Psl\Exception\InvariantViolationException;
use Psl\File;
use Psl\File\Exception\ExceptionInterface as FileException;
use Psl\Filesystem;
use Psl\Filesystem\Exception\ExceptionInterface as FilesystemException;
use Psl\Json;
use Psl\Json\Exception\ExceptionInterface as JsonException;
use Psl\Type;
use Psl\Type\Exception\Exception as TypeException;
use Webware\Async\Exception\ProcessControlException;
use Webware\FileWriter\Exception\ExceptionInterface as FileWriterException;
use Webware\FileWriter\FileWriter;

use function sprintf;

/**
 * The server's pid file: a JSON record of the process id, the worker count and the listeners.
 *
 * Written through webware-filewriter, so a reader sees either the previous record or the new one.
 */
final readonly class PidFile
{
    /**
     * @param non-empty-string $path
     */
    public function __construct(
        public string $path,
    ) {}

    /**
     * @throws ProcessControlException
     */
    public function read(): ?PidRecord
    {
        try {
            if (! Filesystem\exists($this->path)) {
                return null;
            }

            $data = Type\shape([
                'pid'       => Type\positive_int(),
                'workers'   => Type\positive_int(),
                'listeners' => Type\vec(Type\string()),
            ])->assert(Json\decode(File\read($this->path)));
        } catch (
            CancelledException|FileException|FilesystemException|JsonException|TypeException|InvariantViolationException $exception
        ) {
            throw new ProcessControlException(
                sprintf('The pid file "%s" cannot be read: %s', $this->path, $exception->getMessage()),
                previous: $exception,
            );
        }

        return new PidRecord($data['pid'], $data['workers'], $data['listeners']);
    }

    /**
     * @throws ProcessControlException
     */
    public function remove(): void
    {
        try {
            if (Filesystem\exists($this->path)) {
                Filesystem\delete_file($this->path);
            }
        } catch (FilesystemException $exception) {
            throw new ProcessControlException(
                sprintf('The pid file "%s" cannot be removed: %s', $this->path, $exception->getMessage()),
                previous: $exception,
            );
        }
    }

    /**
     * @throws ProcessControlException
     */
    public function write(PidRecord $record): void
    {
        try {
            FileWriter::writeTree(
                $this->path,
                Json\encode(['pid' => $record->pid, 'workers' => $record->workers, 'listeners' => $record->listeners]),
            );
        } catch (FileException|FileWriterException|FilesystemException|JsonException $exception) {
            throw new ProcessControlException(
                sprintf('The pid file "%s" cannot be written: %s', $this->path, $exception->getMessage()),
                previous: $exception,
            );
        }
    }
}
