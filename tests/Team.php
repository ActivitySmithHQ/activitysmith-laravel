<?php

namespace ActivitySmith\Laravel\Tests;

use ActivitySmith\Laravel\Recipients;
use Illuminate\Notifications\Notifiable;

class Team
{
    use Notifiable;

    public function __construct(public mixed $recipients) {}

    public function routeNotificationForActivitySmith(): mixed
    {
        return $this->recipients;
    }

    public function getKey(): int
    {
        return 1;
    }

    public static function everyone(): self
    {
        return new self(Recipients::everyone());
    }
}
