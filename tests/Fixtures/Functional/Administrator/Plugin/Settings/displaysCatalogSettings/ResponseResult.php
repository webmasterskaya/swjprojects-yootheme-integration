<?php

declare(strict_types=1);

namespace Tests\Fixtures\Functional\Administrator\Plugin\Settings\displaysCatalogSettings;

use JoomlaCodeception\Contract\FixtureProviderInterface;
use JoomlaCodeception\Contract\ResponseResultInterface;
use JoomlaCodeception\Dto\ResponseExpectation;

final readonly class ResponseResult implements ResponseResultInterface
{
    public function response(FixtureProviderInterface $fixtureProvider): ResponseExpectation
    {
        return new ResponseExpectation(
            contentTypeContains: 'text/html',
            contains: ['jform[params][catalog_language]', 'jform[params][profile_menu]', 'jform[params][projects_menu]'],
            noSideEffects: true,
            watchedTables: ['#__swjprojects_projects'],
        );
    }
}
