<?php

declare(strict_types=1);

namespace Tests;

use EugeneErg\HttpProviderIcuI18nTranslator\Exceptions\InvalidResponseException;
use EugeneErg\HttpProviderIcuI18nTranslator\Exceptions\TransportException;
use EugeneErg\HttpProviderIcuI18nTranslator\Http\HttpJsonClient;
use EugeneErg\HttpProviderIcuI18nTranslator\Http\RetryPolicy;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeHttp;
use Tests\Support\NetworkError;

/**
 * @internal
 */
final class HttpJsonClientTest extends TestCase
{
    /**
     * @var list<float>
     */
    private array $slept = [];

    #[Test]
    public function postsJsonWithTheHeaders(): void
    {
        $http = (new FakeHttp())->json(['ok' => true]);

        $this->assertSame(['ok' => true], $this->client($http)->post('https://x.test/a', ['text' => ['ä/']], ['Authorization' => 'k']));
        $this->assertSame('POST', $http->requests[0]->getMethod());
        $this->assertSame('{"text":["ä/"]}', (string) $http->requests[0]->getBody());
        $this->assertSame('application/json', $http->requests[0]->getHeaderLine('Content-Type'));
        $this->assertSame('application/json', $http->requests[0]->getHeaderLine('Accept'));
        $this->assertSame('k', $http->requests[0]->getHeaderLine('Authorization'));
    }

    #[Test]
    public function postsARawBodyAndAForm(): void
    {
        $http = (new FakeHttp())->json([1])->json([2]);

        $this->client($http)->postRaw('https://x.test/', '{"a":1}', ['Content-Type' => 'application/x-amz-json-1.1']);
        $this->client($http)->postForm('https://x.test/t', ['a' => 'b c', 'd' => 'e:f']);

        $this->assertSame('{"a":1}', (string) $http->requests[0]->getBody());
        $this->assertSame('application/x-amz-json-1.1', $http->requests[0]->getHeaderLine('Content-Type'));
        $this->assertSame('a=b%20c&d=e%3Af', (string) $http->requests[1]->getBody());
        $this->assertSame('application/x-www-form-urlencoded', $http->requests[1]->getHeaderLine('Content-Type'));
    }

    #[Test]
    public function asksAgainOnATemporaryError(): void
    {
        $http = (new FakeHttp())
            ->raw('busy', 429, ['Retry-After' => '2'])
            ->json(['__type' => 'com.amazonaws.translate#ThrottlingException', 'message' => 'Rate exceeded'], 400)
            ->json([1]);

        $this->assertSame([1], $this->client($http)->get('https://x.test/l'));
        $this->assertSame([2.0, 2.0], $this->slept);
        $this->assertCount(3, $http->requests);
    }

    #[Test]
    public function givesUpAfterTheLastAttempt(): void
    {
        $http = (new FakeHttp())->raw('a', 503)->raw('b', 503)->raw('c', 503);

        $this->expectExceptionObject(new TransportException('DeepL answered HTTP 503: c', 503));

        $this->client($http)->named('DeepL')->get('https://x.test/l');
    }

    #[Test]
    public function anErrorKeepsItsStatusAndType(): void
    {
        $http = (new FakeHttp())->json(['__type' => 'x#UnsupportedLanguagePairException', 'message' => 'en to xx'], 400);

        try {
            $this->client($http)->named('Amazon Translate')->get('https://x.test/l');
            self::fail('No exception.');
        } catch (TransportException $exception) {
            $this->assertSame('Amazon Translate answered HTTP 400: UnsupportedLanguagePairException: en to xx', $exception->getMessage());
            $this->assertSame(400, $exception->getCode());
            $this->assertSame('UnsupportedLanguagePairException', $exception->errorType);
            $this->assertSame('{"__type":"x#UnsupportedLanguagePairException","message":"en to xx"}', $exception->answer);
        }

        $this->assertCount(1, $http->requests);
    }

    #[Test]
    public function aNetworkErrorIsATransportError(): void
    {
        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('The request to Azure Translator failed: refused');

        $this->client((new FakeHttp())->fail(new NetworkError('refused')))->named('Azure Translator')->get('https://x.test/l');
    }

    #[Test]
    public function anAnswerMustBeAJsonArrayOrObject(): void
    {
        try {
            $this->client((new FakeHttp())->raw('<html>'))->get('https://x.test/l');
            self::fail('No exception.');
        } catch (InvalidResponseException $exception) {
            $this->assertSame('The service answered with invalid JSON.', $exception->getMessage());
        }

        $this->expectExceptionObject(new InvalidResponseException('Google answered with a JSON scalar.'));
        $this->client((new FakeHttp())->raw('"text"'))->named('Google')->get('https://x.test/l');
    }

    #[Test]
    public function theRetryPolicyWaitsLongerEachTime(): void
    {
        $policy = new RetryPolicy(maxAttempts: 4, firstDelaySeconds: 0.5, maxDelaySeconds: 1.5);

        $this->assertSame(0.5, $policy->delay(1));
        $this->assertSame(1.0, $policy->delay(2));
        $this->assertSame(1.5, $policy->delay(3));
        $this->assertSame(1.5, $policy->delay(1, '90'));
        $this->assertTrue($policy->shouldRetry(429, 3));
        $this->assertTrue($policy->shouldRetry(529, 1));
        $this->assertTrue($policy->shouldRetry(400, 1, 'TooManyRequestsException'));
        $this->assertFalse($policy->shouldRetry(400, 1, 'InvalidRequestException'));
        $this->assertFalse($policy->shouldRetry(456, 1));
        $this->assertFalse($policy->shouldRetry(429, 4));
        $this->assertFalse(RetryPolicy::none()->shouldRetry(429, 1));
    }

    #[Test]
    public function theDefaultSleepWaits(): void
    {
        $factory = new Psr17Factory();
        $client = new HttpJsonClient((new FakeHttp())->raw('', 429, ['Retry-After' => '0'])->json([]), $factory, $factory);

        $this->assertSame([], $client->get('https://x.test/l'));
    }

    private function client(FakeHttp $http): HttpJsonClient
    {
        $factory = new Psr17Factory();

        return new HttpJsonClient($http, $factory, $factory, sleep: function (float $seconds): void {
            $this->slept[] = $seconds;
        });
    }
}
