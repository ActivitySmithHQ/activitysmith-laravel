<?php

namespace ActivitySmith\Laravel\Tests;

use ActivitySmith\Laravel\ActivitySmithServiceProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends \Orchestra\Testbench\TestCase
{
    protected const TIME = '2026-12-02T08:00:00.000Z';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    protected function getPackageProviders($app): array
    {
        return [ActivitySmithServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('activitysmith.api_key', 'test_key');
    }

    protected function fakeApi(): void
    {
        Http::fake([
            'activitysmith.com/api/push-notification' => Http::response([
                'success' => true, 'notification_id' => 'ntf_1', 'timestamp' => self::TIME,
            ]),
            'activitysmith.com/api/live-activity/stream/*' => fn (Request $request) => Http::response([
                'success' => true,
                'operation' => $request->method() === 'DELETE' ? 'ended' : 'updated',
                'stream_key' => 'backup',
                'timestamp' => self::TIME,
            ]),
            'activitysmith.com/api/metrics/*' => Http::response([
                'success' => true, 'key' => 'mrr', 'value' => 12450, 'timestamp' => self::TIME,
            ]),
            'activitysmith.com/api/badge' => Http::response([
                'success' => true, 'badge' => 8333, 'devices_updated' => 1, 'users_updated' => 1,
                'effective_channel_slugs' => null, 'timestamp' => self::TIME,
            ]),
        ]);
    }
}
