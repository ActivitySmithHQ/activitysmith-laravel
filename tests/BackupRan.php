<?php

namespace ActivitySmith\Laravel\Tests;

use ActivitySmith\Laravel\LiveActivityChannel;
use ActivitySmith\Laravel\LiveActivityMessage;
use ActivitySmith\LiveActivityContentState;
use Illuminate\Notifications\Notification;

class BackupRan extends Notification
{
    public function __construct(public bool $done) {}

    public function via(object $notifiable): array
    {
        return [LiveActivityChannel::class];
    }

    public function toLiveActivity(object $notifiable): LiveActivityMessage
    {
        return $this->done
            ? LiveActivityMessage::end('backup')
            : LiveActivityMessage::stream(
                'backup',
                LiveActivityContentState::make(title: 'Backup', type: 'progress', percentage: 62.5),
                tags: [],
                sound: 'glitch',
                relevanceScore: 80,
            );
    }
}
