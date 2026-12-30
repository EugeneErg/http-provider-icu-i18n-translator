<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Http;

use Closure;
use EugeneErg\HttpProviderIcuI18nTranslator\Exceptions\InvalidResponseException;
use EugeneErg\HttpProviderIcuI18nTranslator\Exceptions\TransportException;
use JsonException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamFactoryInterface;

use function http_build_query;
use function is_array;
use function json_decode;
use function json_encode;
use function mb_substr;
use function usleep;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;
use const PHP_QUERY_RFC3986;

/**
 * Sends a request through any PSR-18 client and decodes the JSON answer, asking again on temporary errors.
 * Headers, and so keys, tokens and signatures, never get into exceptions; the service's error message does,
 * named after the service: a provider calls named() with the name of its own.
 */
final readonly class HttpJsonClient
{
    /**
     * @var Closure(float): void
     */
    private Closure $sleep;

    /**
     * @param (Closure(float): void)|null $sleep waits the given seconds; replaced in tests
     */
    public function __construct(
        private ClientInterface $client,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
        private RetryPolicy $retryPolicy = new RetryPolicy(),
        Closure|null $sleep = null,
        private string $service = 'The service',
    ) {
        $this->sleep = $sleep ?? static function (float $seconds): void {
            usleep((int) ($seconds * 1_000_000));
        };
    }

    /**
     * The same client, its errors told as those of the service.
     */
    public function named(string $service): self
    {
        return new self($this->client, $this->requestFactory, $this->streamFactory, $this->retryPolicy, $this->sleep, $service);
    }

    /**
     * @param array<mixed> $body
     * @param array<string, string> $headers
     *
     * @return array<mixed>
     *
     * @throws InvalidResponseException
     * @throws TransportException
     */
    public function post(string $url, array $body, array $headers = []): array
    {
        return $this->postRaw(
            $url,
            json_encode($body, JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE),
            ['Content-Type' => 'application/json'] + $headers,
        );
    }

    /**
     * A body as it is, for a request the caller signs.
     *
     * @param array<string, string> $headers
     *
     * @return array<mixed>
     *
     * @throws InvalidResponseException
     * @throws TransportException
     */
    public function postRaw(string $url, string $body, array $headers): array
    {
        return $this->send($this->requestFactory->createRequest('POST', $url)->withBody($this->streamFactory->createStream($body)), $headers);
    }

    /**
     * @param array<string, string> $fields
     * @param array<string, string> $headers
     *
     * @return array<mixed>
     *
     * @throws InvalidResponseException
     * @throws TransportException
     */
    public function postForm(string $url, array $fields, array $headers = []): array
    {
        return $this->postRaw($url, http_build_query($fields, '', '&', PHP_QUERY_RFC3986), ['Content-Type' => 'application/x-www-form-urlencoded'] + $headers);
    }

    /**
     * @param array<string, string> $headers
     *
     * @return array<mixed>
     *
     * @throws InvalidResponseException
     * @throws TransportException
     */
    public function get(string $url, array $headers = []): array
    {
        return $this->send($this->requestFactory->createRequest('GET', $url), $headers);
    }

    /**
     * @param array<string, string> $headers
     *
     * @return array<mixed>
     *
     * @throws InvalidResponseException
     * @throws TransportException
     */
    private function send(RequestInterface $request, array $headers): array
    {
        $request = $request->withHeader('Accept', 'application/json');

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        for ($attempt = 1;; ++$attempt) {
            try {
                $response = $this->client->sendRequest($request);
            } catch (ClientExceptionInterface $exception) {
                throw new TransportException("The request to {$this->service} failed: " . $exception->getMessage(), previous: $exception);
            }

            $status = $response->getStatusCode();
            $content = (string) $response->getBody();

            if ($status < 400) {
                return $this->decode($content);
            }

            $error = ErrorAnswer::read($content);

            if (!$this->retryPolicy->shouldRetry($status, $attempt, $error->type)) {
                throw new TransportException("{$this->service} answered HTTP {$status}: {$error}", $status, $error->type, answer: mb_substr($content, 0, 500));
            }

            ($this->sleep)($this->retryPolicy->delay($attempt, $response->getHeaderLine('Retry-After')));
        }
    }

    /**
     * @return array<mixed>
     *
     * @throws InvalidResponseException
     */
    private function decode(string $content): array
    {
        try {
            $decoded = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidResponseException("{$this->service} answered with invalid JSON.", previous: $exception);
        }

        return is_array($decoded) ? $decoded : throw new InvalidResponseException("{$this->service} answered with a JSON scalar.");
    }
}
