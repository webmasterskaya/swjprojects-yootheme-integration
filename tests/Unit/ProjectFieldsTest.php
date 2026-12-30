<?php

declare(strict_types=1);

namespace Tests\Unit;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\ProjectType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\VersionType;
use PHPUnit\Framework\TestCase;

final class ProjectFieldsTest extends TestCase
{
    public function testLinksUseFirstNonemptyRowAndSupportLegacyMaps(): void
    {
        $project = (object) [
            'documentation' => '/internal',
            'urls' => [
                ['type' => 'documentation', 'value' => ''],
                ['type' => 'documentation', 'value' => '/manual'],
                ['type' => 'documentation', 'value' => '/other'],
                ['type' => 'demo', 'value' => '/demo'],
            ],
        ];
        self::assertSame('/manual', ProjectType::resolveDocumentation($project));
        self::assertSame('/demo', ProjectType::resolveUrls($project)->demo);
        $project->urls = ['support' => '/help', 'demo' => ''];
        self::assertSame(['support' => '/help'], (array) ProjectType::resolveUrls($project));
        self::assertSame('/internal', ProjectType::resolveDocumentation($project));
        self::assertNull(ProjectType::resolveUrls((object) []));
        self::assertNull(ProjectType::resolveDocumentation((object) []));
    }

    public function testVersionListAndItemModelsExposeTheSameCodes(): void
    {
        $version = (object) ['version' => (object) ['version' => '2.8.0', 'link' => '/release'], 'tag' => 'stable'];
        self::assertSame('2.8.0', ProjectType::resolveVersion($version));
        self::assertSame('/release', ProjectType::resolveVersionLink($version));
        self::assertSame('2.8.0', VersionType::resolveVersionString($version));
        self::assertSame('stable', VersionType::resolveTag($version));
        $version->tag = (object) ['key' => 'stable'];
        self::assertSame('stable', VersionType::resolveTag($version));
        self::assertNull(VersionType::resolveTag((object) []));
        self::assertSame([], VersionType::resolveChangelog($version));
        $change = ['type' => 'fix', 'title' => 'Example'];
        $version->changelog = ['item4' => $change];
        self::assertSame([$change], VersionType::resolveChangelog($version));
    }
}
