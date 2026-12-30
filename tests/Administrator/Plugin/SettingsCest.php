<?php

declare(strict_types=1);

namespace Tests\Administrator\Plugin;

use Tests\Support\AdministratorTester;

final class SettingsCest
{
    public function displaysCatalogSettings(AdministratorTester $I): void
    {
        $I->loadDbFixtures();
        $I->loginFromFixture();
        $id = $I->grabFromDatabase('test_extensions', 'extension_id', [
            'type' => 'plugin', 'folder' => 'system', 'element' => 'yooswjprojects', 'enabled' => 1,
        ]);
        $I->openPageFromFixture('/administrator/index.php?option=com_plugins&task=plugin.edit&extension_id='.(int) $id);
        $I->seeResponseCodeIs(200);
        $I->checkResponseResults();
        $I->checkSideEffectResults();
    }
}
