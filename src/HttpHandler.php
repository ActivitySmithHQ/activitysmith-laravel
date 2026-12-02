<?php

namespace ActivitySmith\Laravel;

use Composer\InstalledVersions;
use GuzzleHttp\BodySummarizer;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\RequestInterface;

/**
 * Sends the SDK's requests with Laravel's HTTP client, so that `Http::fake()`, Telescope, and Pulse
 * see them.
 *
 * @internal
 */
class HttpHandler
{
    public function __construct(private float $timeout) {}

    public function __invoke(RequestInterface $request, array $options): PromiseInterface
    {
        $headers = $request->withoutHeader('Host')->withoutHeader('Content-Type')->getHeaders();
        $headers['X-ActivitySmith-SDK'] = 'laravelphp-v'.$this->version();

        $pending = Http::replaceHeaders($headers)->timeout($this->timeout)->withoutRedirecting();

        if (($body = (string) $request->getBody()) !== '') {
            $pending->withBody($body, $request->getHeaderLine('Content-Type'));
        }

        try {
            $response = $pending->send($request->getMethod(), (string) $request->getUri())->toPsrResponse();
        } catch (ConnectionException $exception) {
            return Create::rejectionFor(new ConnectException($exception->getMessage(), $request, $exception));
        }

        if ($response->getStatusCode() >= 400) {
            // Guzzle's own error cuts the response short, often in the middle of the reason.
            return Create::rejectionFor(
                RequestException::create($request, $response, bodySummarizer: new BodySummarizer(1000))
            );
        }

        return Create::promiseFor($response);
    }

    private function version(): string
    {
        return ltrim((string) InstalledVersions::getPrettyVersion('activitysmith/laravel'), 'v');
    }
}
