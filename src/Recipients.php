<?php

namespace ActivitySmith\Laravel;

use Illuminate\Notifications\Notification;
use UnexpectedValueException;

/**
 * Who receives a notification: your whole ActivitySmith account, or some of its Channels.
 *
 * Return it from `routeNotificationForActivitySmith()`.
 */
final readonly class Recipients
{
    /**
     * @param  list<string>|null  $channels  Channel slugs, or null for the whole account.
     */
    private function __construct(public ?array $channels) {}

    /**
     * Every device in the account. Channels that the message itself sets still apply.
     */
    public static function everyone(): self
    {
        return new self(null);
    }

    /**
     * The members and devices of these Channels, instead of any that the message sets.
     */
    public static function channels(string ...$channels): self
    {
        return new self(array_values($channels));
    }

    /**
     * @internal
     */
    public static function of(mixed $notifiable, Notification $notification): ?self
    {
        $route = $notifiable->routeNotificationFor('activitysmith', $notification);

        if ($route !== null && ! $route instanceof self) {
            throw new UnexpectedValueException(
                'The ActivitySmith route must be Recipients::everyone(), Recipients::channels(...), or null.'
            );
        }

        // The API reads an empty list as the whole account.
        return $route?->channels === [] ? null : $route;
    }
}
