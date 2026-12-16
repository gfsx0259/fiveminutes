<?php

declare(strict_types=1);

namespace App\Context\Postback;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use InvalidArgumentException;

final readonly class PostbackSender
{
    public function __construct(
        private ClientInterface $client,
        private PostbackUrlGuard $guard,
    ) {}

    public function probe(PostbackRequest $request): PostbackProbe
    {
        $started = hrtime(true);
        try {
            $this->guard->check($request->url);
            $options = ['headers' => $request->headers];
            if ($request->method === 'POST') {
                $options['body'] = $request->body;
            }
            $response = $this->client->request($request->method, $request->url, $options);

            return new PostbackProbe(
                $response->getStatusCode(),
                (string) $response->getBody(),
                '',
                $this->elapsed($started),
                $response->getStatusCode() >= 500 || $response->getStatusCode() === 429,
            );
        } catch (InvalidArgumentException $exception) {
            return new PostbackProbe(null, '', $exception->getMessage(), $this->elapsed($started), false);
        } catch (RequestException $exception) {
            $response = $exception->getResponse();

            return new PostbackProbe(
                $response?->getStatusCode(),
                $response === null ? '' : (string) $response->getBody(),
                $exception->getMessage(),
                $this->elapsed($started),
                true,
            );
        } catch (GuzzleException $exception) {
            return new PostbackProbe(null, '', $exception->getMessage(), $this->elapsed($started), true);
        }
    }

    private function elapsed(int $started): int
    {
        return (int) ((hrtime(true) - $started) / 1_000_000);
    }
}
