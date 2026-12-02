<?php

namespace ActivitySmith\Laravel\Tests;

use ActivitySmith\ActivitySmith;
use ActivitySmith\Generated\ApiException;
use ActivitySmith\Laravel\ActivitySmithServiceProvider;
use ActivitySmith\Laravel\MissingApiKey;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ClientTest extends TestCase
{
    public function test_controllers_can_inject_the_client(): void
    {
        $this->fakeApi();
        Route::get('/badge', fn (ActivitySmith $activitysmith) => $activitysmith->badgeCount(8333)->getBadge());

        $this->get('/badge')->assertOk()->assertSee('8333');
        $this->assertSame(app(ActivitySmith::class), app(ActivitySmith::class));
    }

    public function test_a_missing_api_key_only_fails_the_send(): void
    {
        config(['activitysmith.api_key' => null]);
        Route::get('/', fn () => 'up');
        $this->get('/')->assertOk();

        $this->expectException(MissingApiKey::class);
        $this->expectExceptionMessage('ACTIVITYSMITH_API_KEY');
        Team::everyone()->notifyNow(new SubscriptionStarted);
    }

    public function test_refusals_keep_the_whole_reason(): void
    {
        $reason = str_repeat('Pair a device first. ', 20);
        Http::fake(['*' => Http::response(['error' => 'No recipients', 'message' => $reason], 422)]);

        try {
            app(ActivitySmith::class)->notifications->send(title: 'Hello');
            $this->fail('No exception');
        } catch (ApiException $exception) {
            $this->assertSame(422, $exception->getCode());
            $this->assertStringContainsString($reason, $exception->getMessage());
            $this->assertSame('No recipients', json_decode($exception->getResponseBody())->error);
        }
    }

    public function test_connection_failures_are_sdk_exceptions(): void
    {
        Http::fake(['*' => Http::failedConnection('Operation timed out')]);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Operation timed out');
        $this->expectExceptionCode(0);
        app(ActivitySmith::class)->notifications->send(title: 'Hello');
    }

    public function test_redirects_are_not_followed(): void
    {
        Http::fake(['*' => Http::response('', 302, ['Location' => 'https://example.com'])]);

        try {
            app(ActivitySmith::class)->notifications->send(title: 'Hello');
            $this->fail('No exception');
        } catch (ApiException $exception) {
            $this->assertSame(302, $exception->getCode());
        }
        Http::assertSentCount(1);
    }

    public function test_requests_follow_the_config(): void
    {
        config(['activitysmith.timeout' => '7']);
        $options = [];
        Http::fake(function (Request $request, array $used) use (&$options) {
            $options = $used;

            return Http::response(['success' => true, 'timestamp' => self::TIME]);
        });

        app(ActivitySmith::class)->notifications->send(title: 'Hello');

        $this->assertEquals(7, $options['timeout']);
        $this->assertFalse($options['allow_redirects']);
    }

    public function test_the_config_can_be_published(): void
    {
        $paths = ServiceProvider::pathsToPublish(ActivitySmithServiceProvider::class, 'activitysmith-config');

        $this->assertSame([config_path('activitysmith.php')], array_values($paths));
        $this->assertFileExists(array_key_first($paths));
        $this->assertSame(['api_key', 'timeout'], array_keys(require array_key_first($paths)));
    }
}
