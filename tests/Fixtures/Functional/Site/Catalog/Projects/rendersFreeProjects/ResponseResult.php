<?php

declare(strict_types=1);

namespace Tests\Fixtures\Functional\Site\Catalog\Projects\rendersFreeProjects;

use JoomlaCodeception\Contract\FixtureProviderInterface;
use JoomlaCodeception\Contract\ResponseResultInterface;
use JoomlaCodeception\Dto\ResponseExpectation;

final readonly class ResponseResult implements ResponseResultInterface
{
    public function response(FixtureProviderInterface $fixtureProvider): ResponseExpectation
    {
        return new ResponseExpectation(
            contentTypeContains: 'text/html',
            contains: ['Atlas Pins', 'events-places/atlas-pins'],
            notContains: ['Tempo Calendar', 'events-places/tempo-calendar'],
            noSideEffects: true,
            watchedTables: ['#__swjprojects_projects', '#__swjprojects_categories'],
        );
    }
}
