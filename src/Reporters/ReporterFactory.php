<?php

declare(strict_types=1);

namespace Qase\PhpCommons\Reporters;

use Qase\PhpCommons\Client\ApiClientV2;
use Qase\PhpCommons\Config\ConfigLoader;
use Qase\PhpCommons\Interfaces\InternalReporterInterface;
use Qase\PhpCommons\Interfaces\LoggerInterface;
use Qase\PhpCommons\Interfaces\ReporterInterface;
use Qase\PhpCommons\Interfaces\StateInterface;
use Qase\PhpCommons\Loggers\Logger;
use Qase\PhpCommons\Models\Config\QaseConfig;
use Qase\PhpCommons\Utils\HostInfo;
use Qase\PhpCommons\Utils\StateManager;
use Qase\PhpCommons\Utils\StatusMapping;

class ReporterFactory
{
    public static function create(String $framework = "", String $reporterName = ""): ReporterInterface
    {
        $configLoader = new ConfigLoader();
        $config = $configLoader->getConfig();
        $logger = self::loggerFor($config);
        $logger->debug("Loaded configuration: " . json_encode($config));

        // Host data only feeds API request headers, and collecting it shells out to composer
        $hostData = [];
        if ($config->getMode() === 'testops' || $config->getFallback() === 'testops') {
            $hostInfo = new HostInfo();
            $hostData = $hostInfo->getHostInfo($framework, $reporterName);
            $logger->debug("Host data: " . json_encode($hostData));
        }
        $reporter = self::createInternalReporter($logger, $config, false, $framework, $reporterName, $hostData);
        $fallbackReporter = self::createInternalReporter($logger, $config, true, $framework, $reporterName, $hostData);

        // Create status mapping utility
        $statusMapping = new StatusMapping($logger);
        $statusMapping->setMapping($config->getStatusMapping());

        return new CoreReporter($logger, $reporter, $fallbackReporter, $config->getRootSuite(), $statusMapping);
    }

    /**
     * The resolved configuration (config file overridden by environment variables),
     * for reporter-side code that depends on an option.
     */
    public static function loadConfig(): QaseConfig
    {
        return (new ConfigLoader())->getConfig();
    }

    /**
     * A logger that honours the debug and logging settings, for reporter-side code
     * that logs outside the core reporter.
     */
    public static function createLogger(): LoggerInterface
    {
        return self::loggerFor(self::loadConfig());
    }

    private static function loggerFor(QaseConfig $config): LoggerInterface
    {
        return new Logger($config->getDebug(), $config->getLogging());
    }

    private static function createInternalReporter(LoggerInterface $logger, QaseConfig $config, bool $fallback = false, string $framework = "", string $reporterName = "", array $hostData = []): ?InternalReporterInterface
    {
        $mode = $fallback ? $config->getFallback() : $config->getMode();
        // A fallback that shared the primary's state would join its run instead of starting its own report
        $state = new StateManager(StateManager::defaultFilename($mode), $logger);

        if ($mode === 'testops') {
            return self::prepareTestopsReporter($logger, $config, $state, $framework, $reporterName, $hostData);
        }

        if ($mode === 'report') {
            return new FileReporter($logger, $config->report, $state);
        }

        return null;
    }

    private static function prepareTestopsReporter(LoggerInterface $logger, QaseConfig $config, StateInterface $state, string $framework = "", string $reporterName = "", array $hostData = []): InternalReporterInterface
    {
        $client = new ApiClientV2($logger, $config->testops, $framework, $reporterName, $hostData);
        return new TestOpsReporter($client, $config, $state, $logger);
    }
}
