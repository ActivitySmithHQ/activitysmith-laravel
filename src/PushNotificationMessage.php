<?php

namespace ActivitySmith\Laravel;

/**
 * A Push Notification. The arguments are those of `notifications->send()` in the ActivitySmith PHP SDK.
 */
final readonly class PushNotificationMessage
{
    /**
     * @param  list<array<string, mixed>>|null  $actions  Built with `ActivitySmith\PushAction::make()`.
     * @param  list<string>|string|null  $channels
     * @param  list<string>|null  $tags
     * @param  array<string, string|int|float|bool>|null  $metadata
     * @param  string|\DateTimeInterface|null  $sendAt  Send it at this time, up to 30 days ahead, instead of now.
     * @param  int|null  $sendInSeconds  Send it this many seconds from now, up to 2592000 (30 days).
     * @param  list<string>|string|null  $users  Team member emails. Only their devices get it. Use either `channels` or `users`, not both.
     */
    public function __construct(
        public string $title,
        public ?string $message = null,
        public ?string $subtitle = null,
        public ?string $media = null,
        public ?string $redirection = null,
        public ?array $actions = null,
        public array|string|null $channels = null,
        public ?array $tags = null,
        public ?array $metadata = null,
        public ?string $icon = null,
        public ?string $interruptionLevel = null,
        public ?string $sound = null,
        public string|\DateTimeInterface|null $sendAt = null,
        public ?int $sendInSeconds = null,
        public array|string|null $users = null,
    ) {}
}
