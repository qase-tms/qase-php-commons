<?php

namespace Qase\PhpCommons\Config;

use Qase\PhpCommons\Models\Config\QaseConfig;
use Qase\PhpCommons\Utils\StatusMapping;
use RuntimeException;

class ConfigLoader
{
    private QaseConfig $config;
    private string $filePath = '/qase.config.json';
    private ?string $tempExternalLinkType = null;
    private ?string $tempExternalLinkUrl = null;

    public function __construct()
    {
        $this->config = $this->loadFromJsonFile();
        $this->overrideWithEnvVariables();

        $this->validate();
    }

    public function getConfig(): QaseConfig
    {
        return $this->config;
    }

    private function validate(): void
    {
        $mode = $this->config->getMode();
        $token = $this->config->testops->api->getToken();
        $project = $this->config->testops->getProject();

        if ($mode === "testops" && (empty($token) || empty($project))) {
            throw new RuntimeException("TestOps mode requires API token and project to be set");
        }
    }

    private function loadFromJsonFile(): QaseConfig
    {
        $config = new QaseConfig();
        $configFilePath = getcwd() . $this->filePath;

        if (!file_exists($configFilePath)) {
            return $config;
        }

        $jsonData = file_get_contents($configFilePath);
        $data = json_decode($jsonData, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException("Error decoding JSON: " . json_last_error_msg());
        }

        if (isset($data['mode'])) $config->setMode($data['mode']);
        if (isset($data['fallback'])) $config->setFallback($data['fallback']);
        if (isset($data['environment'])) $config->setEnvironment($data['environment']);
        if (isset($data['rootSuite'])) $config->setRootSuite($data['rootSuite']);
        if (isset($data['debug'])) $config->setDebug($data['debug']);
        if (isset($data['logging'])) $config->setLogging($data['logging']);

        if (isset($data['statusMapping'])) {
            $statusMapping = new StatusMapping(new \Qase\PhpCommons\Loggers\Logger(false));
            $statusMapping->setMapping($data['statusMapping']);
            $config->setStatusMapping($statusMapping->getMapping());
        }

        if (isset($data['testops']['project'])) $config->testops->setProject($data['testops']['project']);
        if (isset($data['testops']['defect'])) $config->testops->setDefect($data['testops']['defect']);
        if (isset($data['testops']['showPublicReportLink'])) $config->testops->setShowPublicReportLink($data['testops']['showPublicReportLink']);

        if (isset($data['testops']['api']['token'])) $config->testops->api->setToken($data['testops']['api']['token']);
        if (isset($data['testops']['api']['host'])) $config->testops->api->setHost($data['testops']['api']['host']);
        if (isset($data['testops']['api']['timeout'])) $config->testops->api->setTimeout((int)$data['testops']['api']['timeout']);
        if (isset($data['testops']['api']['retries'])) $config->testops->api->setRetries((int)$data['testops']['api']['retries']);
        if (isset($data['testops']['api']['retryBackoff'])) $config->testops->api->setRetryBackoff((float)$data['testops']['api']['retryBackoff']);

        if (isset($data['testops']['run']['id'])) $config->testops->run->setId($data['testops']['run']['id']);
        if (isset($data['testops']['run']['title'])) $config->testops->run->setTitle($data['testops']['run']['title']);
        if (isset($data['testops']['run']['description'])) $config->testops->run->setDescription($data['testops']['run']['description']);
        if (isset($data['testops']['run']['complete'])) $config->testops->run->setComplete($data['testops']['run']['complete']);
        if (isset($data['testops']['run']['tags'])) $config->testops->run->setTags($data['testops']['run']['tags']);
        if (isset($data['testops']['run']['externalLink'])) {
            $externalLinkData = $data['testops']['run']['externalLink'];
            if (isset($externalLinkData['type']) && isset($externalLinkData['link'])) {
                $config->testops->run->setExternalLink(new \Qase\PhpCommons\Models\Config\TestOpsExternalLinkType(
                    $externalLinkData['type'],
                    $externalLinkData['link']
                ));
            }
        }

        if (isset($data['testops']['plan']['id'])) $config->testops->plan->setId($data['testops']['plan']['id']);

        if (isset($data['testops']['batch']['size'])) $config->testops->batch->setSize($data['testops']['batch']['size']);

        if (isset($data['testops']['configurations']['values'])) {
            $config->testops->configurations->setValues($data['testops']['configurations']['values']);
        }
        if (isset($data['testops']['configurations']['createIfNotExists'])) {
            $config->testops->configurations->setCreateIfNotExists($data['testops']['configurations']['createIfNotExists']);
        }

        if (isset($data['testops']['statusFilter'])) {
            $config->testops->setStatusFilter($data['testops']['statusFilter']);
        }

        if (isset($data['framework']['tagsFromGroups'])) $config->framework->setTagsFromGroups(self::toBool($data['framework']['tagsFromGroups']));
        if (isset($data['framework']['incompleteAsSkipped'])) $config->framework->setIncompleteAsSkipped(self::toBool($data['framework']['incompleteAsSkipped']));
        if (isset($data['framework']['attachFailureArtifacts'])) $config->framework->setAttachFailureArtifacts(self::toBool($data['framework']['attachFailureArtifacts']));

        if (isset($data['report']['driver'])) $config->report->setDriver($data['report']['driver']);

        if (isset($data['report']['connection']['path'])) $config->report->connection->setPath($data['report']['connection']['path']);
        if (isset($data['report']['connection']['format'])) $config->report->connection->setFormat($data['report']['connection']['format']);

        return $config;
    }

    private function overrideWithEnvVariables(): void
    {
        $env_vars = getenv();
        foreach ($env_vars as $key => $value) {
            switch (strtolower($key)) {
                case "qase_mode":
                    $this->config->setMode($value);
                    break;
                case "qase_fallback":
                    $this->config->setFallback($value);
                    break;
                case "qase_environment":
                    $this->config->setEnvironment($value);
                    break;
                case "qase_root_suite":
                    $this->config->setRootSuite($value);
                    break;
                case "qase_debug":
                    $this->config->setDebug(filter_var($value, FILTER_VALIDATE_BOOLEAN));
                    break;
                case "qase_logging_console":
                    $this->parseLoggingConsole($value);
                    break;
                case "qase_logging_file":
                    $this->parseLoggingFile($value);
                    break;
                case "qase_status_mapping":
                    $this->parseStatusMapping($value);
                    break;
                case "qase_testops_project":
                    $this->config->testops->setProject($value);
                    break;
                case "qase_testops_defect":
                    $this->config->testops->setDefect(filter_var($value, FILTER_VALIDATE_BOOLEAN));
                    break;
                case "qase_testops_show_public_report_link":
                    $this->config->testops->setShowPublicReportLink(filter_var($value, FILTER_VALIDATE_BOOLEAN));
                    break;
                case "qase_testops_api_token":
                    $this->config->testops->api->setToken($value);
                    break;
                case "qase_testops_api_host":
                    $this->config->testops->api->setHost($value);
                    break;
                case "qase_testops_api_timeout":
                    $this->config->testops->api->setTimeout((int)$value);
                    break;
                case "qase_testops_api_retries":
                    $this->config->testops->api->setRetries((int)$value);
                    break;
                case "qase_testops_api_retry_backoff":
                    $this->config->testops->api->setRetryBackoff((float)$value);
                    break;
                case "qase_testops_run_id":
                    $this->config->testops->run->setId($value);
                    break;
                case "qase_testops_run_title":
                    $this->config->testops->run->setTitle($value);
                    break;
                case "qase_testops_run_description":
                    $this->config->testops->run->setDescription($value);
                    break;
                case "qase_testops_run_complete":
                    $this->config->testops->run->setComplete(filter_var($value, FILTER_VALIDATE_BOOLEAN));
                    break;
                case "qase_testops_run_tags":
                    $this->config->testops->run->setTags(array_map('trim', explode(',', $value)));
                    break;
                case "qase_testops_run_external_link_type":
                    $this->parseExternalLinkType($value);
                    break;
                case "qase_testops_run_external_link_url":
                    $this->parseExternalLinkUrl($value);
                    break;
                case "qase_testops_plan_id":
                    $this->config->testops->plan->setId($value);
                    break;
                case "qase_testops_batch_size":
                    $this->config->testops->batch->setSize($value);
                    break;
                case "qase_testops_configurations_values":
                    $this->parseConfigurationValues($value);
                    break;
                case "qase_testops_configurations_create_if_not_exists":
                    $this->config->testops->configurations->setCreateIfNotExists(filter_var($value, FILTER_VALIDATE_BOOLEAN));
                    break;
                case "qase_testops_status_filter":
                    $this->parseStatusFilter($value);
                    break;
                case "qase_framework_tags_from_groups":
                    $this->config->framework->setTagsFromGroups(self::toBool($value));
                    break;
                case "qase_framework_incomplete_as_skipped":
                    $this->config->framework->setIncompleteAsSkipped(self::toBool($value));
                    break;
                case "qase_framework_attach_failure_artifacts":
                    $this->config->framework->setAttachFailureArtifacts(self::toBool($value));
                    break;
                case "qase_report_driver":
                    $this->config->report->setDriver($value);
                    break;
                case "qase_report_connection_path":
                    $this->config->report->connection->setPath($value);
                    break;
                case "qase_report_connection_format":
                    $this->config->report->connection->setFormat($value);
                    break;
            }
        }
        $this->finalizeExternalLink();
    }

    private static function toBool($value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Parse configuration values from comma-separated key=value pairs
     * 
     * @param string $value Comma-separated key=value pairs
     */
    private function parseConfigurationValues(string $value): void
    {
        $pairs = array_map('trim', explode(',', $value));
        $configurations = [];

        foreach ($pairs as $pair) {
            if (strpos($pair, '=') === false) {
                continue;
            }

            list($name, $configValue) = explode('=', $pair, 2);
            $name = trim($name);
            $configValue = trim($configValue);

            if (!empty($name) && !empty($configValue)) {
                $configurations[] = [
                    'name' => $name,
                    'value' => $configValue
                ];
            }
        }

        $this->config->testops->configurations->setValues($configurations);
    }

    /**
     * Parse status filter from comma-separated string
     * 
     * @param string $value Comma-separated status values
     */
    private function parseStatusFilter(string $value): void
    {
        if (empty(trim($value))) {
            $this->config->testops->setStatusFilter([]);
            return;
        }
        
        $statuses = array_map('trim', explode(',', $value));
        $this->config->testops->setStatusFilter($statuses);
    }

    /**
     * Parse external link type from environment variable
     * 
     * @param string $value External link type
     */
    private function parseExternalLinkType(string $value): void
    {
        if (empty(trim($value))) {
            return;
        }

        $type = trim($value);
        $currentExternalLink = $this->config->testops->run->getExternalLink();
        
        if ($currentExternalLink) {
            $currentExternalLink->setType($type);
        } else {
            // We need both type and URL to create external link
            // Store type temporarily and wait for URL
            $this->tempExternalLinkType = $type;
        }
    }

    /**
     * Parse external link URL from environment variable
     * 
     * @param string $value External link URL
     */
    private function parseExternalLinkUrl(string $value): void
    {
        if (empty(trim($value))) {
            return;
        }

        $url = trim($value);
        $currentExternalLink = $this->config->testops->run->getExternalLink();

        if ($currentExternalLink) {
            $currentExternalLink->setLink($url);
        } else {
            $this->tempExternalLinkUrl = $url;
        }
    }

    /**
     * Finalize external link after all env vars have been processed.
     * This ensures the link is created regardless of env var iteration order.
     */
    private function finalizeExternalLink(): void
    {
        if ($this->tempExternalLinkType !== null && $this->tempExternalLinkUrl !== null) {
            $this->config->testops->run->setExternalLink(
                new \Qase\PhpCommons\Models\Config\TestOpsExternalLinkType(
                    $this->tempExternalLinkType,
                    $this->tempExternalLinkUrl
                )
            );
            $this->tempExternalLinkType = null;
            $this->tempExternalLinkUrl = null;
        }
    }

    /**
     * Parse logging console setting from environment variable
     * 
     * @param string $value Console logging setting (true/false)
     */
    private function parseLoggingConsole(string $value): void
    {
        $logging = $this->config->getLogging() ?? [];
        $logging['console'] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
        $this->config->setLogging($logging);
    }

    /**
     * Parse logging file setting from environment variable
     * 
     * @param string $value File logging setting (true/false)
     */
    private function parseLoggingFile(string $value): void
    {
        $logging = $this->config->getLogging() ?? [];
        $logging['file'] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
        $this->config->setLogging($logging);
    }

    /**
     * Parse status mapping from environment variable
     * Format: "invalid=failed,skipped=passed"
     * 
     * @param string $value Status mapping string
     */
    private function parseStatusMapping(string $value): void
    {
        if (empty(trim($value))) {
            $this->config->setStatusMapping([]);
            return;
        }

        $statusMapping = new StatusMapping(new \Qase\PhpCommons\Loggers\Logger(false));
        $statusMapping->parseFromEnv($value);
        $this->config->setStatusMapping($statusMapping->getMapping());
    }
}
