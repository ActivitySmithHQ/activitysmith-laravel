<?php

namespace ActivitySmith\Laravel;

use Illuminate\Notifications\Notification;
use InvalidArgumentException;
use UnexpectedValueException;

/**
 * Who receives a notification: your whole ActivitySmith account, some of its Channels, or some of
 * its team members.
 *
 * Return it from `routeNotificationForActivitySmith()`.
 */
final readonly class Recipients
{
    /**
     * @param  list<string>|null  $channels  Channel slugs.
     * @param  list<string>|null  $users  Team member emails.
     */
    private function __construct(public ?array $channels, public ?array $users = null) {}

    /**
     * Every device in the account. Channels or team members that the message itself sets still apply.
     */
    public static function everyone(): self
    {
        return new self(null);
    }

    /**
     * The members and devices of these Channels, instead of any Channels or team members that the
     * message sets.
     */
    public static function channels(string ...$channels): self
    {
        return new self(array_values($channels));
    }

    /**
     * The devices of these team members, by email, instead of any Channels or team members that the
     * message sets. Push Notifications only: Live Activities refuse it. To send nothing, return null
     * from the route instead.
     *
     * @throws InvalidArgumentException Without an email, so an empty list never reaches the whole account.
     */
    public static function users(string ...$emails): self
    {
        if ($emails === []) {
            throw new InvalidArgumentException(
                'Recipients::users() needs at least one team member email. Return null from the route to send nothing.'
            );
        }

        return new self(null, array_values($emails));
    }

    /**
     * Whether the route leaves the choice to the message, which may set Channels or team members.
     *
     * @internal
     */
    public function isEveryone(): bool
    {
        return $this->channels === null && $this->users === null;
    }

    /**
     * @internal
     */
    public static function of(mixed $notifiable, Notification $notification): ?self
    {
        $route = $notifiable->routeNotificationFor('activitysmith', $notification);

        if ($route !== null && ! $route instanceof self) {
            throw new UnexpectedValueException(
                'The ActivitySmith route must be Recipients::everyone(), Recipients::channels(...), Recipients::users(...), or null.'
            );
        }

        // The API reads an empty list of Channels as the whole account.
        return $route?->channels === [] ? null : $route;
    }
}
