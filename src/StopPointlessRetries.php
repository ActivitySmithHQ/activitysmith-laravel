<?php

namespace ActivitySmith\Laravel;

use ActivitySmith\ActivitySmith;
use ActivitySmith\Generated\ApiException;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Queue\Events\JobExceptionOccurred;
use InvalidArgumentException;
use ReflectionClass;
use Throwable;

/**
 * Fails a queued notification at once when another attempt can't succeed. Laravel raises this event
 * before it releases the job, and doesn't release a job that has failed.
 *
 * @internal
 */
class StopPointlessRetries
{
    public function handle(JobExceptionOccurred $event): void
    {
        $command = $event->job->payload()['data']['commandName'] ?? '';

        if (is_a($command, SendQueuedNotifications::class, true) && $this->isPermanent($event->exception)) {
            $event->job->fail($event->exception);
        }
    }

    private function isPermanent(Throwable $exception): bool
    {
        if ($exception instanceof ApiException) {
            // The HTTP status, or 0 when no response arrived. A 200 means that the API did the work,
            // but its response can't be read.
            $status = $exception->getCode();

            return $status !== 0 && $status < 500 && ! in_array($status, [408, 409, 429], true);
        }

        return $exception instanceof MissingApiKey
            || ($exception instanceof InvalidArgumentException && $this->isFromSdk($exception));
    }

    /**
     * The SDK throws this for a message it can't send, such as one with both media and actions, or
     * when it can't read a response.
     */
    private function isFromSdk(InvalidArgumentException $exception): bool
    {
        $sdk = dirname((new ReflectionClass(ActivitySmith::class))->getFileName(), 2);

        return str_starts_with($exception->getFile(), $sdk.DIRECTORY_SEPARATOR);
    }
}
