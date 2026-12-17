<?php

namespace ActivitySmith\Laravel;

/**
 * What to do with a Live Activity stream. The arguments are those of `liveActivities->stream()` and
 * `liveActivities->endStream()` in the ActivitySmith PHP SDK.
 */
final readonly class LiveActivityMessage
{
    private function __construct(
        public string $streamKey,
        public bool $ends,
        public ?array $contentState = null,
        public ?array $action = null,
        public ?array $secondaryAction = null,
        public ?array $alert = null,
        public array|string|null $channels = null,
        public ?array $tags = null,
        public ?array $metadata = null,
        public ?string $sound = null,
        public int|float|null $relevanceScore = null,
        public string|\DateTimeInterface|null $sendAt = null,
        public ?int $sendInSeconds = null,
    ) {}

    /**
     * Show the latest state. The first message with a stream key starts the Live Activity.
     *
     * @param  array<string, mixed>  $contentState  Built with `ActivitySmith\LiveActivityContentState::make()`.
     * @param  array<string, mixed>|null  $action  Built with `ActivitySmith\LiveActivityAction::make()`.
     * @param  array<string, mixed>|null  $secondaryAction
     * @param  array<string, mixed>|null  $alert
     * @param  list<string>|string|null  $channels
     * @param  list<string>|null  $tags
     * @param  array<string, string|int|float|bool>|null  $metadata
     * @param  int|float|null  $relevanceScore  0 to 100. The highest score shows first in the Dynamic Island and on the Lock Screen.
     * @param  string|\DateTimeInterface|null  $sendAt  Send this update at this time, up to 30 days ahead, instead of now.
     * @param  int|null  $sendInSeconds  Send this update this many seconds from now, up to 2592000 (30 days).
     */
    public static function stream(
        string $streamKey,
        array $contentState,
        ?array $action = null,
        ?array $secondaryAction = null,
        ?array $alert = null,
        array|string|null $channels = null,
        ?array $tags = null,
        ?array $metadata = null,
        ?string $sound = null,
        int|float|null $relevanceScore = null,
        string|\DateTimeInterface|null $sendAt = null,
        ?int $sendInSeconds = null,
    ): self {
        return new self($streamKey, false, $contentState, $action, $secondaryAction, $alert, $channels, $tags, $metadata, $sound, $relevanceScore, $sendAt, $sendInSeconds);
    }

    /**
     * End the Live Activity for everyone who has it. Without a content state, it keeps the latest one.
     *
     * @param  array<string, mixed>|null  $contentState
     * @param  array<string, mixed>|null  $action
     * @param  array<string, mixed>|null  $secondaryAction
     * @param  array<string, mixed>|null  $alert
     * @param  list<string>|null  $tags
     * @param  array<string, string|int|float|bool>|null  $metadata
     * @param  string|\DateTimeInterface|null  $sendAt  End it at this time, up to 30 days ahead, instead of now.
     * @param  int|null  $sendInSeconds  End it this many seconds from now, up to 2592000 (30 days).
     */
    public static function end(
        string $streamKey,
        ?array $contentState = null,
        ?array $action = null,
        ?array $secondaryAction = null,
        ?array $alert = null,
        ?array $tags = null,
        ?array $metadata = null,
        ?string $sound = null,
        string|\DateTimeInterface|null $sendAt = null,
        ?int $sendInSeconds = null,
    ): self {
        return new self($streamKey, true, $contentState, $action, $secondaryAction, $alert, null, $tags, $metadata, $sound, null, $sendAt, $sendInSeconds);
    }
}
