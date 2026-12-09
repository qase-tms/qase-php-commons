<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;
use Qase\PhpCommons\Config\ConfigLoader;
use Qase\PhpCommons\Reporters\ReporterFactory;

class FrameworkConfigTest extends TestCase
{
    private const ENV = [
        'QASE_FRAMEWORK_TAGS_FROM_GROUPS',
        'QASE_FRAMEWORK_INCOMPLETE_AS_SKIPPED',
        'QASE_FRAMEWORK_ATTACH_FAILURE_ARTIFACTS',
    ];

    protected function tearDown(): void
    {
        foreach (self::ENV as $name) {
            putenv($name);
        }
        $configFilePath = getcwd() . '/qase.config.json';
        if (file_exists($configFilePath)) {
            unlink($configFilePath);
        }
    }

    public function testAllOptionsAreOffByDefault(): void
    {
        $framework = (new ConfigLoader())->getConfig()->framework;

        $this->assertFalse($framework->getTagsFromGroups());
        $this->assertFalse($framework->getIncompleteAsSkipped());
        $this->assertFalse($framework->getAttachFailureArtifacts());
    }

    public function testValuesFromJsonFile(): void
    {
        file_put_contents(getcwd() . '/qase.config.json', json_encode([
            'framework' => [
                'tagsFromGroups' => true,
                'incompleteAsSkipped' => true,
                'attachFailureArtifacts' => true,
            ],
        ]));

        $framework = (new ConfigLoader())->getConfig()->framework;

        $this->assertTrue($framework->getTagsFromGroups());
        $this->assertTrue($framework->getIncompleteAsSkipped());
        $this->assertTrue($framework->getAttachFailureArtifacts());
    }

    public function testEnvVariablesOverrideTheJsonFile(): void
    {
        file_put_contents(getcwd() . '/qase.config.json', json_encode([
            'framework' => ['tagsFromGroups' => true, 'incompleteAsSkipped' => false],
        ]));
        putenv('QASE_FRAMEWORK_TAGS_FROM_GROUPS=false');
        putenv('QASE_FRAMEWORK_INCOMPLETE_AS_SKIPPED=true');
        putenv('QASE_FRAMEWORK_ATTACH_FAILURE_ARTIFACTS=1');

        $framework = ReporterFactory::loadConfig()->framework;

        $this->assertFalse($framework->getTagsFromGroups());
        $this->assertTrue($framework->getIncompleteAsSkipped());
        $this->assertTrue($framework->getAttachFailureArtifacts());
    }
}
