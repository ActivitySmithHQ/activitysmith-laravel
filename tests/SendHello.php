<?php

namespace ActivitySmith\Laravel\Tests;

use ActivitySmith\ActivitySmith;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendHello implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function handle(ActivitySmith $activitysmith): void
    {
        $activitysmith->notifications->send(title: 'Hello');
    }
}
