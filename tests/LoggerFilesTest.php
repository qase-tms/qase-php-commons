<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;
use Qase\PhpCommons\Loggers\Logger;
use Qase\PhpCommons\Reporters\ReporterFactory;

class LoggerFilesTest extends TestCase
{
    private string $previousCwd;
    private string $dir;
    /** @var array<string, string|false> */
    private array $previousEnv = [];

    protected function setUp(): void
    {
        $this->previousCwd = getcwd();
        $this->dir = sys_get_temp_dir() . '/qase-logger-' . uniqid();
        mkdir($this->dir);
        chdir($this->dir);
    }

    protected function tearDown(): void
    {
        chdir($this->previousCwd);
        foreach ($this->previousEnv as $name => $value) {
            putenv($value === false ? $name : "$name=$value");
        }
        $this->removeDir($this->dir);
    }

    public function testLoggerThatNeverWritesCreatesNoLogsDirectory(): void
    {
        new Logger();

        $this->assertDirectoryDoesNotExist($this->dir . '/logs');
    }

    public function testFirstWriteCreatesTheLogFile(): void
    {
        $logger = new Logger(false, ['console' => false, 'file' => true]);

        $logger->info('hello');

        $files = glob($this->dir . '/logs/log_*.log');
        $this->assertCount(1, $files);
        $this->assertStringContainsString('INFO hello', file_get_contents($files[0]));
    }

    public function testDisabledFileLoggingWritesNothing(): void
    {
        $logger = new Logger(false, ['console' => false, 'file' => false]);

        $logger->error('boom');

        $this->assertDirectoryDoesNotExist($this->dir . '/logs');
    }

    public function testReporterOffModeLeavesNoLogsDirectory(): void
    {
        $this->setEnv('QASE_MODE', 'off');
        $this->setEnv('QASE_FALLBACK', 'off');

        ReporterFactory::create('phpunit/phpunit', 'qase/phpunit-reporter');

        $this->assertDirectoryDoesNotExist($this->dir . '/logs');
    }

    public function testCreateLoggerHonoursTheLoggingConfig(): void
    {
        $this->setEnv('QASE_LOGGING_FILE', 'false');
        $this->setEnv('QASE_LOGGING_CONSOLE', 'false');

        ReporterFactory::createLogger()->error('boom');

        $this->assertDirectoryDoesNotExist($this->dir . '/logs');
    }

    private function setEnv(string $name, string $value): void
    {
        if (!array_key_exists($name, $this->previousEnv)) {
            $this->previousEnv[$name] = getenv($name);
        }
        putenv("$name=$value");
    }

    private function removeDir(string $dir): void
    {
        foreach (glob($dir . '/{,.}[!.,!..]*', GLOB_BRACE) ?: [] as $path) {
            is_dir($path) ? $this->removeDir($path) : unlink($path);
        }
        rmdir($dir);
    }
}
