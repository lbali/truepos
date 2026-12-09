<?php

declare(strict_types=1);

namespace TruePos\Tests\Support;

use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Testler için PSR-18 sahte istemci: giden istekleri kaydeder, sıradaki yanıtı döner.
 * Sıra boşsa varsayılan yanıtı ({"status":"success"}) döner.
 */
final class FakeHttpClient implements ClientInterface
{
    /** @var list<RequestInterface> */
    public array $requests = [];

    /** @var list<string> */
    private array $queue = [];

    /** @param  array<string, mixed>  $body */
    public function pushJson(array $body): self
    {
        $this->queue[] = (string) json_encode($body);

        return $this;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;

        return new Response(200, ['Content-Type' => 'application/json'], array_shift($this->queue) ?? '{"status":"success"}');
    }

    public function lastRequest(): RequestInterface
    {
        $last = end($this->requests);

        if ($last === false) {
            throw new \LogicException('Hiç HTTP isteği gönderilmedi.');
        }

        return $last;
    }

    /** @return array<string, mixed> */
    public function lastJsonBody(): array
    {
        $body = (string) $this->lastRequest()->getBody();

        return (array) json_decode($body, true);
    }
}
