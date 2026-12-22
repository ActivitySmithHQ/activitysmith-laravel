<?php

namespace ActivitySmith\Laravel;

use ActivitySmith\ActivitySmith;
use ActivitySmith\Generated\Model\PushNotificationResponse;
use ActivitySmith\Generated\Model\ScheduledSendAcceptedResponse;
use Illuminate\Notifications\Notification;

/**
 * Sends the message that a notification returns from `toPushNotification()`. With `sendAt` or
 * `sendInSeconds` it is scheduled, and the result is the scheduled send.
 *
 * A route with `Recipients::channels(...)` or `Recipients::users(...)` replaces the Channels and team
 * members of the message. With `Recipients::everyone()`, those of the message apply.
 */
class PushNotificationChannel
{
    public function send(mixed $notifiable, Notification $notification): PushNotificationResponse|ScheduledSendAcceptedResponse|null
    {
        $recipients = Recipients::of($notifiable, $notification);

        if ($recipients === null) {
            return null;
        }

        /** @var PushNotificationMessage $message */
        $message = $notification->toPushNotification($notifiable);

        // A route with Channels or team members replaces both of the message's.
        $audience = $recipients->isEveryone() ? $message : $recipients;

        return app(ActivitySmith::class)->notifications->send(...[
            ...get_object_vars($message),
            'channels' => $audience->channels,
            'users' => $audience->users,
        ]);
    }
}
