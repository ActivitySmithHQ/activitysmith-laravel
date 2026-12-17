<?php

namespace ActivitySmith\Laravel\Tests;

use ActivitySmith\Laravel\Recipients;
use App\Jobs\ImportCustomers;
use App\Models\Team;
use App\Notifications\BackupStepFinished;
use App\Notifications\CheckCanaryDeploy;
use App\Notifications\SubscriptionStarted;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\Feature\SubscriptionTest;

/**
 * Runs every PHP example in README.md, in order, against a fake API.
 */
class ReadmeTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_the_examples_run(): void
    {
        $this->fakeApi();
        class_alias(TestCase::class, 'Tests\TestCase');
        preg_match_all('/^```php\n(.*?)^```/ms', file_get_contents(__DIR__.'/../README.md'), $matches);
        $examples = $matches[1];
        $this->assertCount(10, $examples);

        // The notification, then sending it on demand.
        eval($examples[0]);
        eval($examples[1]);
        $this->assertSent('push-notification', [
            'title' => 'New subscription 💸',
            'message' => 'Pro plan, $29/month',
            'sound' => 'coin',
            'metadata' => ['amount' => 29],
        ]);

        // A model as the notifiable.
        eval($examples[2]);
        $notification = new SubscriptionStarted(plan: 'Pro', amount: 29);
        (new Team)->notifyNow($notification);
        $this->assertArrayNotHasKey('target', $this->lastRequest()->data());
        (new Team)->forceFill(['activitysmith_channel' => 'sales'])->notifyNow($notification);
        $this->assertSame(['channels' => ['sales']], $this->lastRequest()['target']);

        // A job with the injected client.
        eval($examples[3]);
        $before = Http::recorded()->count();
        ImportCustomers::dispatchSync();
        $this->assertSame(4, Http::recorded()->count() - $before);
        $this->assertSame('DELETE', $this->lastRequest()->method());

        // A Live Activity notification.
        eval($examples[4]);
        Notification::route('activitysmith', Recipients::everyone())->notify(new BackupStepFinished(step: 2));
        $this->assertSent('live-activity/stream/nightly-backup', ['content_state' => [
            'title' => 'Nightly Backup', 'type' => 'segmented_progress', 'number_of_steps' => 3, 'current_step' => 2,
        ], 'relevance_score' => 90]);

        // A scheduled Push Notification.
        eval($examples[5]);
        $this->travelTo('2027-01-05 08:00:00');
        Notification::route('activitysmith', Recipients::everyone())->notify(new CheckCanaryDeploy);
        $this->assertSent('push-notification', ['title' => 'Check the canary deploy', 'send_at' => '2027-01-05T09:00:00.000Z']);
        $this->travelBack();

        // The schedule.
        eval($examples[6]);
        $this->artisan('schedule:test', ['--name' => 'Callback'])->run();
        $this->assertSent('metrics/mrr/value', ['value' => 12450]);

        // The badge, then the test with `Http::fake()`.
        eval($examples[7]);
        $this->assertSent('badge', ['badge' => 8333]);
        eval($examples[9]);

        // The test with `Notification::fake()`.
        eval($examples[8]);
        $before = Http::recorded()->count();
        (new SubscriptionTest('example'))->test_a_new_subscription_sends_a_push_notification();
        $this->assertSame($before, Http::recorded()->count());
    }

    private function assertSent(string $path, array $data): void
    {
        $this->assertSame("https://activitysmith.com/api/{$path}", $this->lastRequest()->url());
        $this->assertEquals($data, $this->lastRequest()->data());
    }

    private function lastRequest(): Request
    {
        return Http::recorded()->last()[0];
    }
}
