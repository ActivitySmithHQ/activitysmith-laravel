<?php

namespace ActivitySmith\Laravel\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\Attributes\WithMigration;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Runs queued notifications with a real worker and the database queue.
 */
#[WithMigration('laravel', 'queue')]
class QueueTest extends TestCase
{
    use RefreshDatabase;

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('queue.default', 'database');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('queue.failed.database', 'testing');
    }

    public static function answers(): array
    {
        return [
            'bad key' => [401, 1],
            'trial ended' => [402, 1],
            'bad request' => [400, 1],
            'no recipients' => [422, 1],
            'request timeout' => [408, 3],
            'conflict' => [409, 3],
            'rate limit' => [429, 3],
            'outage' => [503, 3],
            'no connection' => [0, 3],
        ];
    }

    #[DataProvider('answers')]
    public function test_only_refusals_stop_the_retries(int $status, int $attempts): void
    {
        $this->answerWith($status);
        $failures = 0;
        Event::listen(function (JobFailed $event) use (&$failures) {
            $failures++;
        });

        Team::everyone()->notify(new SubscriptionStarted);
        $this->work();

        Http::assertSentCount($attempts);
        $this->assertSame(1, $failures);
        $this->assertSame(0, DB::table('jobs')->count());
        $failed = DB::table('failed_jobs')->get();
        $this->assertCount(1, $failed);
        $this->assertStringContainsString($status === 0 ? 'Connection refused' : 'Pair a device first.', $failed[0]->exception);
    }

    public function test_refusals_that_are_not_json_stop_the_retries(): void
    {
        Http::fake(['*' => Http::response('<html>Request too large</html>', 413)]);

        Team::everyone()->notify(new SubscriptionStarted);
        $this->work();

        Http::assertSentCount(1);
        $this->assertSame(1, DB::table('failed_jobs')->count());
    }

    public function test_a_push_notification_with_an_unreadable_answer_is_not_sent_twice(): void
    {
        Http::fake(['*' => Http::response('<html>Hello</html>')]);

        Team::everyone()->notify(new SubscriptionStarted);
        $this->work();

        Http::assertSentCount(1);
        $this->assertSame(1, DB::table('failed_jobs')->count());
    }

    public function test_an_invalid_message_stops_the_retries(): void
    {
        Http::fake();

        Team::everyone()->notify(new MediaWithActions);
        $this->work(times: 1);

        Http::assertNothingSent();
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertStringContainsString('media cannot be combined with actions', DB::table('failed_jobs')->value('exception'));
    }

    public function test_a_retry_can_succeed(): void
    {
        Http::fakeSequence()
            ->pushStatus(429)
            ->push(['success' => true, 'timestamp' => self::TIME]);

        Team::everyone()->notify(new SubscriptionStarted);
        $this->work();

        Http::assertSentCount(2);
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(0, DB::table('failed_jobs')->count());
    }

    public function test_a_missing_api_key_stops_the_retries(): void
    {
        config(['activitysmith.api_key' => '']);

        Team::everyone()->notify(new SubscriptionStarted);
        $this->work(times: 1);

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertStringContainsString('ACTIVITYSMITH_API_KEY', DB::table('failed_jobs')->value('exception'));
    }

    public function test_jobs_of_the_application_keep_their_own_retries(): void
    {
        $this->answerWith(422);

        dispatch(new SendHello);
        $this->work();

        Http::assertSentCount(2);
    }

    private function answerWith(int $status): void
    {
        $error = $status === 402 ? 'trial_expired' : 'No recipients';

        Http::fake(['*' => $status === 0
            ? Http::failedConnection('Connection refused')
            : Http::response(['error' => $error, 'message' => 'Pair a device first.'], $status)]);
    }

    private function work(int $times = 5): void
    {
        for ($run = 0; $run < $times; $run++) {
            $this->artisan('queue:work', ['--once' => true, '--sleep' => 0])->run();
        }
    }
}
