<?php

namespace ActivitySmith\Laravel\Tests;

use ActivitySmith\Laravel\PushNotificationMessage;
use ActivitySmith\PushAction;

class MediaWithActions extends SubscriptionStarted
{
    public function toPushNotification(object $notifiable): PushNotificationMessage
    {
        return new PushNotificationMessage(
            title: 'Both',
            media: 'https://example.com/a.png',
            actions: [PushAction::make(title: 'Open', type: 'open_url', url: 'https://example.com')],
        );
    }
}
