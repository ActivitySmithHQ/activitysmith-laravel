<?php

namespace ActivitySmith\Laravel\Tests;

use ActivitySmith\Laravel\PushNotificationChannel;
use ActivitySmith\Laravel\PushNotificationMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class SubscriptionStarted extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $amount = 29) {}

    public function via(object $notifiable): array
    {
        return [PushNotificationChannel::class];
    }

    public function toPushNotification(object $notifiable): PushNotificationMessage
    {
        return new PushNotificationMessage(
            title: 'New subscription 💸',
            channels: ['from-message'],
            metadata: ['amount' => $this->amount, 'growth' => 0.18, 'trial' => false],
            interruptionLevel: 'time-sensitive',
        );
    }
}
