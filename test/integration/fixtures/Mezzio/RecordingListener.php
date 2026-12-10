<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Webware\Async\Event\ResponseSentEvent;
use Webware\Async\Event\ServerStartEvent;
use Webware\Async\Event\WorkerStartedEvent;
use Webware\Event\Event;

use function file_put_contents;
use function getenv;
use function json_encode;

use const FILE_APPEND;
use const LOCK_EX;

/**
 * Writes one JSON line per lifecycle event, so a test can prove the event was dispatched.
 */
final readonly class RecordingListener
{
    public function __invoke(Event $event): void
    {
        $file = getenv('ASYNC_EVENT_LOG');
        if (false === $file || '' === $file) {
            return;
        }

        file_put_contents(
            $file,
            json_encode([
                'event'   => $event::class,
                'method'  => $event instanceof ResponseSentEvent ? $event->getMethod() : null,
                'path'    => $event instanceof ResponseSentEvent ? $event->getPath() : null,
                'status'  => $event instanceof ResponseSentEvent ? $event->getStatus() : null,
                'worker'  => match (true) {
                    $event instanceof ResponseSentEvent  => $event->getWorkerId(),
                    $event instanceof WorkerStartedEvent => $event->getWorkerId(),
                    default                              => null,
                },
                'elapsed' => $event instanceof ResponseSentEvent ? $event->getDurationMs() : null,
                'workers' => $event instanceof ServerStartEvent ? $event->getConfig()->getWorkers() : null,
            ])
                . "\n",
            FILE_APPEND | LOCK_EX,
        );
    }
}
