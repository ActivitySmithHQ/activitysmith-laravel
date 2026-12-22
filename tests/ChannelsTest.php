<?php

namespace ActivitySmith\Laravel\Tests;

use ActivitySmith\Laravel\LiveActivityChannel;
use ActivitySmith\Laravel\LiveActivityMessage;
use ActivitySmith\Laravel\PushNotificationChannel;
use ActivitySmith\Laravel\PushNotificationMessage;
use ActivitySmith\Laravel\Recipients;
use ActivitySmith\LiveActivities;
use ActivitySmith\LiveActivityContentState;
use ActivitySmith\Notifications;
use Composer\InstalledVersions;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use ReflectionParameter;
use UnexpectedValueException;

class ChannelsTest extends TestCase
{
    public function test_push_notifications_reach_the_api(): void
    {
        $this->fakeApi();
        Event::fake([NotificationSent::class]);

        Team::everyone()->notifyNow(new SubscriptionStarted);

        $version = ltrim(InstalledVersions::getPrettyVersion('activitysmith/laravel'), 'v');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://activitysmith.com/api/push-notification'
            && $request->method() === 'POST'
            && $request->header('Authorization') === ['Bearer test_key']
            && $request->header('X-ActivitySmith-SDK') === ['laravelphp-v'.$version]
            && $request->header('Content-Type') === ['application/json']
            && str_starts_with($request->header('User-Agent')[0], 'activitysmith-php/')
            && $request->data() === [
                'title' => 'New subscription 💸',
                'metadata' => ['amount' => 29, 'growth' => 0.18, 'trial' => false],
                'interruption_level' => 'time-sensitive',
                'target' => ['channels' => ['from-message']],
            ]);
        Event::assertDispatched(
            NotificationSent::class,
            fn (NotificationSent $event) => $event->response->getNotificationId() === 'ntf_1',
        );
    }

    public function test_queued_notifications_reach_the_api(): void
    {
        $this->fakeApi();

        Notification::route('activitysmith', Recipients::channels('sales', 'founders'))->notify(new SubscriptionStarted(30));

        Http::assertSent(fn (Request $request) => $request['metadata']['amount'] === 30
            && $request['target'] === ['channels' => ['sales', 'founders']]);
    }

    public function test_a_route_can_send_to_team_members(): void
    {
        $this->fakeApi();

        Notification::route('activitysmith', Recipients::users('alex@example.com', 'sam@example.com'))
            ->notify(new SubscriptionStarted);

        // The route replaces the Channels of the message.
        Http::assertSent(fn (Request $request) => $request['target'] === ['users' => ['alex@example.com', 'sam@example.com']]);
    }

    public function test_a_message_can_send_to_team_members(): void
    {
        $this->fakeApi();

        Team::everyone()->notifyNow($this->pushNotification(users: ['alex@example.com']));
        (new Team(Recipients::channels('ops')))->notifyNow($this->pushNotification(users: ['alex@example.com']));

        $requests = Http::recorded()->map(fn (array $pair) => $pair[0]);
        $this->assertSame(['users' => ['alex@example.com']], $requests[0]['target']);
        // The route replaces the team members of the message.
        $this->assertSame(['channels' => ['ops']], $requests[1]['target']);
    }

    public function test_team_members_need_an_email(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('at least one team member email');

        Recipients::users();
    }

    public function test_a_message_cannot_send_to_no_team_members(): void
    {
        Http::fake();
        $this->expectException(InvalidArgumentException::class);
        // The PHP SDK owns the rest of this message.
        $this->expectExceptionMessage('users');

        Team::everyone()->notifyNow($this->pushNotification(users: []));
    }

    public function test_a_message_cannot_send_to_channels_and_team_members(): void
    {
        Http::fake();
        $this->expectException(InvalidArgumentException::class);
        // The PHP SDK owns the rest of this message.
        $this->expectExceptionMessage('users');

        Team::everyone()->notifyNow($this->pushNotification(channels: ['ops'], users: ['alex@example.com']));
    }

    public function test_live_activities_refuse_team_members(): void
    {
        Http::fake();

        try {
            (new Team(Recipients::users('alex@example.com')))->notifyNow(new BackupRan(done: false));
            $this->fail('The Live Activity was sent to team members.');
        } catch (UnexpectedValueException $exception) {
            $this->assertStringContainsString('Recipients::channels(...)', $exception->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_messages_can_be_scheduled(): void
    {
        Http::fake(fn (Request $request) => Http::response([
            'success' => true,
            'scheduled' => true,
            'schedule_id' => 'sch_1',
            'kind' => str_contains($request->url(), 'stream') ? 'live_activity_stream_end' : 'push_notification',
            'status' => 'scheduled',
            'status_reason' => null,
            'send_at' => '2027-01-05T09:00:00.000Z',
            'stream_key' => str_contains($request->url(), 'stream') ? 'backup' : null,
            'request' => [],
            'result' => null,
            'created_at' => self::TIME,
            'finished_at' => null,
            'message' => 'Scheduled.',
        ], 202));

        $push = (new PushNotificationChannel)->send(
            Team::everyone(),
            new class extends \Illuminate\Notifications\Notification
            {
                public function toPushNotification(object $notifiable): PushNotificationMessage
                {
                    return new PushNotificationMessage(title: 'Standup in 5 minutes', sendInSeconds: 300);
                }
            },
        );
        $end = (new LiveActivityChannel)->send(
            Team::everyone(),
            new class extends \Illuminate\Notifications\Notification
            {
                public function toLiveActivity(object $notifiable): LiveActivityMessage
                {
                    return LiveActivityMessage::end('backup', sendAt: new \DateTimeImmutable('2027-01-05T10:00:00+01:00'));
                }
            },
        );

        $this->assertSame('sch_1', $push->getScheduleId());
        $this->assertSame('sch_1', $end->getScheduleId());
        Http::assertSent(fn (Request $request) => $request->url() === 'https://activitysmith.com/api/push-notification'
            && $request['send_in_seconds'] === 300 && ! isset($request['send_at']));
        Http::assertSent(fn (Request $request) => $request->method() === 'DELETE'
            && $request['send_at'] === '2027-01-05T09:00:00.000Z' && ! isset($request['send_in_seconds']));
    }

    public static function nobody(): array
    {
        return ['null' => [null], 'no channels' => [Recipients::channels()]];
    }

    #[DataProvider('nobody')]
    public function test_a_route_can_skip_the_notification(?Recipients $recipients): void
    {
        Http::fake();
        config(['activitysmith.api_key' => null]);

        (new Team($recipients))->notifyNow(new SubscriptionStarted);
        (new Team($recipients))->notifyNow(new BackupRan(done: false));

        Http::assertNothingSent();
    }

    public function test_other_routes_are_refused(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Recipients::everyone()');

        (new Team('sales'))->notifyNow(new SubscriptionStarted);
    }

    public function test_live_activities_stream_and_end(): void
    {
        $this->fakeApi();

        (new Team(Recipients::channels('ops')))->notifyNow(new BackupRan(done: false));
        (new Team(Recipients::channels('ops')))->notifyNow(new BackupRan(done: true));

        $requests = Http::recorded()->map(fn (array $pair) => $pair[0]);
        $this->assertCount(2, $requests);
        $this->assertSame('PUT', $requests[0]->method());
        $this->assertSame('https://activitysmith.com/api/live-activity/stream/backup', $requests[0]->url());
        $this->assertEquals([
            'content_state' => ['title' => 'Backup', 'type' => 'progress', 'percentage' => 62.5],
            'tags' => [],
            'sound' => 'glitch',
            'relevance_score' => 80,
            'target' => ['channels' => ['ops']],
        ], $requests[0]->data());
        $this->assertSame('DELETE', $requests[1]->method());
        $this->assertSame('https://activitysmith.com/api/live-activity/stream/backup', $requests[1]->url());
        $this->assertSame('', $requests[1]->body());
    }

    public function test_a_live_activity_can_end_in_a_final_state(): void
    {
        $this->fakeApi();
        $notification = new class extends \Illuminate\Notifications\Notification
        {
            public function via(): array
            {
                return [LiveActivityChannel::class];
            }

            public function toLiveActivity(): LiveActivityMessage
            {
                return LiveActivityMessage::end('backup', LiveActivityContentState::make(
                    title: 'Backup', type: 'progress', percentage: 100, autoDismissSeconds: 30,
                ));
            }
        };

        Team::everyone()->notifyNow($notification);

        Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && $request->data() === [
            'content_state' => ['title' => 'Backup', 'type' => 'progress', 'percentage' => 100, 'auto_dismiss_seconds' => 30],
        ]);
    }

    public function test_fakes_show_the_built_message(): void
    {
        Notification::fake();
        $team = Team::everyone();

        $team->notify(new SubscriptionStarted);

        Notification::assertSentTo(
            $team,
            fn (SubscriptionStarted $notification) => $notification->toPushNotification($team)->title === 'New subscription 💸',
        );
    }

    /**
     * Fails when the SDK gets an option that the messages don't have yet.
     */
    public function test_messages_take_every_option_of_the_sdk(): void
    {
        $names = fn (string $class, string $method) => array_map(
            fn (ReflectionParameter $parameter) => $parameter->name,
            (new ReflectionMethod($class, $method))->getParameters(),
        );
        $contentState = [...$names(LiveActivityContentState::class, 'make'), 'request', 'target'];

        $pairs = [
            [PushNotificationMessage::class, '__construct', $names(Notifications::class, 'send')],
            [LiveActivityMessage::class, 'stream', $names(LiveActivities::class, 'stream')],
            [LiveActivityMessage::class, 'end', $names(LiveActivities::class, 'endStream')],
        ];

        foreach ($pairs as [$class, $method, $options]) {
            $ours = $names($class, $method);
            $theirs = array_diff($options, $method === '__construct' ? ['request', 'target'] : $contentState);
            $this->assertSame([], array_values(array_diff($theirs, $ours)), "{$class}::{$method}() misses options");
            $this->assertSame([], array_values(array_diff($ours, $options, ['contentState'])), "{$class}::{$method}() has extra options");
        }
    }

    private function pushNotification(mixed ...$options): \Illuminate\Notifications\Notification
    {
        return new class($options) extends \Illuminate\Notifications\Notification
        {
            public function __construct(private array $options) {}

            public function via(): array
            {
                return [PushNotificationChannel::class];
            }

            public function toPushNotification(): PushNotificationMessage
            {
                return new PushNotificationMessage(...['title' => 'Deploy finished', ...$this->options]);
            }
        };
    }
}
