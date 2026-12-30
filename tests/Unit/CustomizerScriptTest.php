<?php

declare(strict_types=1);

namespace Tests\Unit;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener\LoadCustomizerScript;
use PHPUnit\Framework\TestCase;

final class CustomizerScriptTest extends TestCase
{
    public function testUpgradeUsesRegisteredBundleInsteadOfFirstFileOnDisk(): void
    {
        $dir = sys_get_temp_dir().'/swj-assets-'.bin2hex(random_bytes(6));
        mkdir($dir.'/js', 0o700, true);
        $find = new \ReflectionMethod(LoadCustomizerScript::class, 'findScript');
        try {
            file_put_contents($dir.'/joomla.asset.json', json_encode(['assets' => [[
                'name' => 'plg_system_yooswjprojects.projects-picker',
                'uri' => 'plg_system_yooswjprojects/projects-picker.bbbbbbbbbbbb.js',
            ]]], JSON_THROW_ON_ERROR));
            touch($dir.'/js/projects-picker.aaaaaaaaaaaa.min.js');
            self::assertNull($find->invoke(null, $dir));

            touch($dir.'/js/projects-picker.bbbbbbbbbbbb.js');
            self::assertStringStartsWith('projects-picker.bbbbbbbbbbbb.js?v=', $find->invoke(null, $dir));

            touch($dir.'/js/projects-picker.bbbbbbbbbbbb.min.js');
            self::assertStringStartsWith('projects-picker.bbbbbbbbbbbb.min.js?v=', $find->invoke(null, $dir));
        } finally {
            foreach (glob($dir.'/js/*.js') as $file) {
                unlink($file);
            }
            unlink($dir.'/joomla.asset.json');
            rmdir($dir.'/js');
            rmdir($dir);
        }
    }
}
