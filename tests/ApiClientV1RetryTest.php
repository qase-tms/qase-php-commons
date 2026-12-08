<?php

declare(strict_types=1);

namespace Tests;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Qase\PhpCommons\Client\ApiClientV1;
use Qase\PhpCommons\Interfaces\LoggerInterface;
use Qase\PhpCommons\Models\Attachment;
use Qase\PhpCommons\Models\Config\TestopsConfig;
use ReflectionProperty;

class ApiClientV1RetryTest extends TestCase
{
    /** @var array<int, array> */
    private array $history = [];

    public function testCompleteTestRunRetriesServerErrors(): void
    {
        $client = $this->createClient([
            new Response(503, [], 'busy'),
            $this->ok('{"status":true}'),
        ]);

        $client->completeTestRun('TEST', 7);

        $this->assertCount(2, $this->history);
    }

    public function testCompleteTestRunDoesNotRetryAClientError(): void
    {
        $client = $this->createClient([new Response(404, [], '{"status":false}')]);

        $client->completeTestRun('TEST', 7);

        $this->assertCount(1, $this->history);
    }

    public function testCreateTestRunIsNotRetried(): void
    {
        $client = $this->createClient([
            new Response(500, [], 'boom'),
            $this->ok('{"status":true,"result":{"id":1}}'),
        ]);

        try {
            $client->createTestRun('TEST', 'Run');
            $this->fail('A failed run creation must be reported, not retried');
        } catch (Exception $e) {
            $this->assertStringContainsString('Failed to create test run', $e->getMessage());
        }

        $this->assertCount(1, $this->history);
    }

    public function testAttachmentUploadRetriesAndStillSendsTheFile(): void
    {
        $client = $this->createClient([
            new Response(502, [], 'bad gateway'),
            $this->ok('{"status":true,"result":[{"hash":"abc","filename":"log.txt","mime":"text/plain","extension":"txt","url":"https://x"}]}'),
        ]);

        $hash = $client->uploadAttachment('TEST', Attachment::createContentAttachment('log.txt', 'hello', 'text/plain'));

        $this->assertSame('abc', $hash);
        $this->assertCount(2, $this->history);
        $this->assertStringContainsString('hello', (string)$this->history[1]['request']->getBody());
    }

    private function ok(string $body): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], $body);
    }

    private function createClient(array $responses): ApiClientV1
    {
        $config = new TestopsConfig();
        $config->setProject('TEST');
        $config->api->setToken('token');
        $config->api->setRetries(3);
        $config->api->setRetryBackoff(0.001);

        $client = new ApiClientV1($this->createMock(LoggerInterface::class), $config);

        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        $property = new ReflectionProperty(ApiClientV1::class, 'client');
        // PHP 8.0 cannot write a protected property through reflection without it
        $property->setAccessible(true);
        $property->setValue($client, new Client(['handler' => $stack]));

        return $client;
    }
}
