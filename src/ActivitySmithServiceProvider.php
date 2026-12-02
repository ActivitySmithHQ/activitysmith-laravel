<?php

namespace ActivitySmith\Laravel;

use ActivitySmith\ActivitySmith;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class ActivitySmithServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/activitysmith.php', 'activitysmith');

        $this->app->singleton(ActivitySmith::class, function (Application $app) {
            $apiKey = (string) $app['config']['activitysmith.api_key'];

            if ($apiKey === '') {
                throw new MissingApiKey;
            }

            return new ActivitySmith($apiKey, [
                'handler' => new HttpHandler((float) $app['config']['activitysmith.timeout']),
                // A redirect could send the API key somewhere else.
                'allow_redirects' => false,
            ]);
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/activitysmith.php' => $this->app->configPath('activitysmith.php'),
            ], 'activitysmith-config');
        }

        Event::listen(JobExceptionOccurred::class, StopPointlessRetries::class);
    }
}
