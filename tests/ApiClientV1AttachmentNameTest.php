<?php

declare(strict_types=1);

namespace Tests;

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

class ApiClientV1AttachmentNameTest extends TestCase
{
    /** @var array<int, array> */
    private array $history = [];

    public static function contentAttachments(): array
    {
        return [
            'title without extension gets one from the mime' => ['Test Data', 'application/json', 'Test Data.json', 'application/json'],
            'title with a matching extension is kept' => ['log.txt', 'text/plain', 'log.txt', 'text/plain'],
            'title with an extension of another type gets the mime extension' => ['report.v2', 'image/png', 'report.v2.png', 'image/png'],
            'mime parameters are ignored' => ['page', 'text/html; charset=utf-8', 'page.html', 'text/html'],
            'unknown mime keeps the title' => ['dump.bin', 'application/x-custom', 'dump.bin', 'application/octet-stream'],
            'no mime keeps the title' => ['notes.md', null, 'notes.md', 'text/markdown'],
            'xml title is not given a second extension' => ['feed.xml', 'text/xml', 'feed.xml', 'application/xml'],
            'path separators cannot leave the directory' => ['../../etc/passwd', 'text/plain', '.._.._etc_passwd.txt', 'text/plain'],
            'blank title falls back to a name' => ['  ', 'image/png', 'attachment.png', 'image/png'],
        ];
    }

    /**
     * @dataProvider contentAttachments
     */
    public function testContentAttachmentIsUploadedUnderItsTitleWithTheMimeType(
        string $title,
        ?string $mime,
        string $expectedFilename,
        string $expectedContentType
    ): void {
        $client = $this->createClient();

        $client->uploadAttachment('TEST', Attachment::createContentAttachment($title, 'body', $mime));

        $body = (string)$this->history[0]['request']->getBody();
        $this->assertStringContainsString('filename="' . $expectedFilename . '"', $body);
        $this->assertStringContainsString('Content-Type: ' . $expectedContentType, $body);
    }

    public function testTemporaryFilesAndDirectoriesAreRemoved(): void
    {
        $before = glob(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'qase_attach_*') ?: [];

        $this->createClient()->uploadAttachment('TEST', Attachment::createContentAttachment('Test Data', '{}', 'application/json'));

        $after = glob(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'qase_attach_*') ?: [];
        $this->assertSame($before, $after);
    }

    private function createClient(): ApiClientV1
    {
        $config = new TestopsConfig();
        $config->setProject('TEST');
        $config->api->setToken('token');

        $client = new ApiClientV1($this->createMock(LoggerInterface::class), $config);

        $stack = HandlerStack::create(new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], '{"status":true,"result":[{"hash":"abc","filename":"f","mime":"m","extension":"e","url":"https://x"}]}'),
        ]));
        $stack->push(Middleware::history($this->history));

        $property = new ReflectionProperty(ApiClientV1::class, 'client');
        // PHP 8.0 cannot write a protected property through reflection without it
        $property->setAccessible(true);
        $property->setValue($client, new Client(['handler' => $stack]));

        return $client;
    }
}
