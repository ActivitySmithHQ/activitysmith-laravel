<?php

namespace ActivitySmith\Laravel;

use ActivitySmith\ActivitySmith;
use ActivitySmith\Generated\Model\PushNotificationResponse;
use ActivitySmith\Generated\Model\ScheduledSendAcceptedResponse;
use Illuminate\Notifications\Notification;

/**
 * Sends the message that a notification returns from `toPushNotification()`. With `sendAt` or
 * `sendInSeconds` it is scheduled, and the result is the scheduled send.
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

        return app(ActivitySmith::class)->notifications->send(...[
            ...get_object_vars($message),
            'channels' => $recipients->channels ?? $message->channels,
        ]);
    }
}
