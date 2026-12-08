<?php

declare(strict_types=1);

namespace Qase\PhpCommons\Reporters;

use Exception;
use Qase\PhpCommons\Interfaces\InternalReporterInterface;
use Qase\PhpCommons\Interfaces\LoggerInterface;
use Qase\PhpCommons\Interfaces\ReporterInterface;
use Qase\PhpCommons\Utils\StatusMapping;

class CoreReporter implements ReporterInterface
{
    /** @var InternalReporterInterface|null */
    private ?InternalReporterInterface $reporter;

    /** @var InternalReporterInterface|null */
    private ?InternalReporterInterface $fallbackReporter;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /** @var string|null */
    private ?string $rootSuite;

    /** @var StatusMapping */
    private StatusMapping $statusMapping;

    public function __construct(LoggerInterface $logger, ?InternalReporterInterface $reporter, ?InternalReporterInterface $fallbackReporter, ?string $rootSuite, StatusMapping $statusMapping)
    {
        $this->logger = $logger;
        $this->reporter = $reporter;
        $this->fallbackReporter = $fallbackReporter;
        $this->rootSuite = $rootSuite;
        $this->statusMapping = $statusMapping;
    }

    public function startRun(): void
    {
        if ($this->reporter === null) {
            return;
        }

        $this->logger->info('Starting test run');

        $previousLevel = error_reporting(E_ALL & ~E_DEPRECATED);
        try {
            $this->reporter->startRun();
        } catch (Exception $e) {
            $this->logger->error('Failed to start reporter: ' . $e->getMessage());
            $this->runFallbackReporter();
        } finally {
            error_reporting($previousLevel);
        }
    }

    public function completeRun(): void
    {
        if ($this->reporter === null) {
            return;
        }

        $this->logger->info('Completing test run');

        $primaryReporter = $this->reporter;

        $previousLevel = error_reporting(E_ALL & ~E_DEPRECATED);
        try {
            $this->reporter->completeRun();
        } catch (Exception $e) {
            $this->logger->error('Failed to complete reporter: ' . $e->getMessage());
            $this->runFallbackReporter();
            $this->completeFallbackRun($primaryReporter);
        } finally {
            error_reporting($previousLevel);
        }
    }

    /**
     * Complete the run on the fallback reporter that has just taken over.
     *
     * The fallback received the results the primary reporter could not deliver,
     * and only completing its run persists them.
     */
    private function completeFallbackRun(?InternalReporterInterface $primaryReporter): void
    {
        if ($this->reporter === null || $this->reporter === $primaryReporter) {
            return;
        }

        try {
            $this->reporter->completeRun();
        } catch (Exception $e) {
            $this->logger->error('Failed to complete fallback reporter: ' . $e->getMessage());
        }
    }

    public function addResult($result): void
    {
        if ($this->reporter === null) {
            return;
        }

        $this->logger->debug("Adding result: " . json_encode($result));

        $previousLevel = error_reporting(E_ALL & ~E_DEPRECATED);
        try {
            // Apply status mapping before processing
            $this->applyStatusMapping($result);

            if ($this->rootSuite !== null) {
                $suites = $result->relations->suite->data;
                $result->relations->suite->data = [];
                $result->relations->addSuite($this->rootSuite);
                foreach ($suites as $suite) {
                    $result->relations->addSuite($suite->title);
                }
            }

            $this->reporter->addResult($result);
        } catch (Exception $e) {
            $this->logger->error('Failed to add result to reporter: ' . $e->getMessage());
            $this->runFallbackReporter();
        } finally {
            error_reporting($previousLevel);
        }
    }

    private function runFallbackReporter(): void
    {
        if ($this->fallbackReporter === null) {
            return;
        }

        $previousLevel = error_reporting(E_ALL & ~E_DEPRECATED);
        try {
            if ($this->reporter !== null) {
                $results = $this->reporter->getResults();
                $this->fallbackReporter->setResults($results);
            }
            $this->fallbackReporter->startRun();
            $this->reporter = $this->fallbackReporter;
            $this->fallbackReporter = null;
        } catch (Exception $e) {
            $this->logger->error('Failed to run fallback reporter: ' . $e->getMessage());
            $this->reporter = null;
        } finally {
            error_reporting($previousLevel);
        }
    }

    /**
     * Apply status mapping to result
     * 
     * @param mixed $result
     */
    private function applyStatusMapping($result): void
    {
        if ($this->statusMapping->isEmpty()) {
            return;
        }

        // Apply mapping to result execution status
        if (isset($result->execution) && isset($result->execution->status)) {
            $originalStatus = $result->execution->status;
            $mappedStatus = $this->statusMapping->mapStatus($originalStatus);
            
            if ($originalStatus !== $mappedStatus) {
                $result->execution->status = $mappedStatus;
                $this->logger->info("Status mapping applied to result '{$result->title}': '$originalStatus' -> '$mappedStatus'");
            }
        }

        if (isset($result->steps) && is_array($result->steps)) {
            $this->applyStatusMappingToSteps($result->steps);
        }
    }

    private function applyStatusMappingToSteps(array $steps): void
    {
        foreach ($steps as $step) {
            $originalStatus = $step->execution->getStatus();
            $mappedStatus = $this->statusMapping->mapStatus($originalStatus);

            // A step has no invalid status; failed is its nearest equivalent
            if ($mappedStatus === 'invalid') {
                $mappedStatus = 'failed';
            }

            if ($originalStatus !== $mappedStatus) {
                $step->execution->setStatus($mappedStatus);
                $stepTitle = $step->data->getAction() ?? '(unnamed)';
                $this->logger->info("Status mapping applied to step '{$stepTitle}': '$originalStatus' -> '$mappedStatus'");
            }

            $this->applyStatusMappingToSteps($step->steps);
        }
    }

    public function sendResults(): void
    {
        if ($this->reporter === null) {
            return;
        }

        $previousLevel = error_reporting(E_ALL & ~E_DEPRECATED);
        try {
            $this->reporter->sendResults();
        } catch (Exception $e) {
            $this->logger->error('Failed to send results: ' . $e->getMessage());
            $this->runFallbackReporter();
        } finally {
            error_reporting($previousLevel);
        }
    }
}
