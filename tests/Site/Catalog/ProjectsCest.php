<?php

declare(strict_types=1);

namespace Tests\Site\Catalog;

use Tests\Support\SiteTester;

final class ProjectsCest
{
    public function rendersFreeProjects(SiteTester $I): void
    {
        $I->loadDbFixtures();
        $I->openPageFromFixture('/index.php');
        $I->seeResponseCodeIs(200);
        $I->checkResponseResults();
        $I->checkSideEffectResults();
    }

    public function hidesKeysFromGuests(SiteTester $I): void
    {
        $I->openPageFromFixture('/index.php/moi-klyuchi');
        $I->seeResponseCodeIs(200);
        $I->checkResponseResults();
        $I->seeElement('meta[name="robots"][content*="noindex"]');
        $I->see('Войти', 'main a');
    }
}
