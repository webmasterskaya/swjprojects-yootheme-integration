<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tests\Support\ScenarioRunner;

final class SourceSchemaTest extends TestCase
{
    public function testSourceRegistrationAndRussianDictionary(): void
    {
        ScenarioRunner::run('source-schema');
    }

    public function testManifestInstallsPluginAndLanguageResources(): void
    {
        $root = dirname(__DIR__, 2);
        $xml = simplexml_load_file($root.'/yooswjprojects.xml');
        self::assertSame('system', (string) $xml['group']);
        self::assertCount(1, $xml->xpath('/extension/files/folder[@plugin="yooswjprojects" and .="src"]'));
        self::assertSame('plg_system_yooswjprojects', (string) $xml->media['destination']);
        self::assertNotEmpty($xml->xpath('/extension/media/folder[.="languages"]'));
        foreach (['catalog_language' => 'language', 'profile_menu' => 'menuitem', 'projects_menu' => 'menuitem'] as $name => $type) {
            self::assertCount(1, $xml->xpath("//field[@name='$name' and @type='$type']"));
        }
    }
}
