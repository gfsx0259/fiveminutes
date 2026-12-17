<?php

declare(strict_types=1);

namespace App\Context\Postback;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;

final readonly class PostbackSender
{
    private const int BODY_LIMIT = 65_536;

    public function __construct(
        private ClientInterface $client,
        private PostbackUrlGuard $guard,
    ) {}

    public function probe(PostbackRequest $request): PostbackProbe
    {
        $started = hrtime(true);
        try {
            $options = ['headers' => $request->headers, 'stream' => true, ...$this->guard->pinned($request->url)];
            if ($request->method === 'POST') {
                $options['body'] = $request->body;
            }
            $response = $this->client->request($request->method, $request->url, $options);

            return new PostbackProbe(
                $response->getStatusCode(),
                $this->head($response),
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
                $response === null ? '' : $this->head($response),
                $exception->getMessage(),
                $this->elapsed($started),
                true,
            );
        } catch (GuzzleException $exception) {
            return new PostbackProbe(null, '', $exception->getMessage(), $this->elapsed($started), true);
        }
    }

    private function head(ResponseInterface $response): string
    {
        $body = $response->getBody();
        $text = '';
        while (!$body->eof() && strlen($text) < self::BODY_LIMIT) {
            $text .= $body->read(self::BODY_LIMIT - strlen($text));
        }
        $body->close();

        return $text;
    }

    private function elapsed(int $started): int
    {
        return (int) ((hrtime(true) - $started) / 1_000_000);
    }
}
