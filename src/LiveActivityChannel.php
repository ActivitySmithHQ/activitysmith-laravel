<?php

namespace ActivitySmith\Laravel;

use ActivitySmith\ActivitySmith;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Arr;

/**
 * Streams the message that a notification returns from `toLiveActivity()`.
 */
class LiveActivityChannel
{
    public function send(mixed $notifiable, Notification $notification): mixed
    {
        $recipients = Recipients::of($notifiable, $notification);

        if ($recipients === null) {
            return null;
        }

        /** @var LiveActivityMessage $message */
        $message = $notification->toLiveActivity($notifiable);
        // Ending takes no relevance score.
        $arguments = Arr::except(get_object_vars($message), ['ends', 'channels', 'relevanceScore']);
        $liveActivities = app(ActivitySmith::class)->liveActivities;

        return $message->ends
            ? $liveActivities->endStream(...$arguments)
            : $liveActivities->stream(
                ...$arguments,
                channels: $recipients->channels ?? $message->channels,
                relevanceScore: $message->relevanceScore,
            );
    }
}
