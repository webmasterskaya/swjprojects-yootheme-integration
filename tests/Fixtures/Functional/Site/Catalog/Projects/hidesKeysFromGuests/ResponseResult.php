<?php

declare(strict_types=1);

namespace Tests\Fixtures\Functional\Site\Catalog\Projects\hidesKeysFromGuests;

use JoomlaCodeception\Contract\FixtureProviderInterface;
use JoomlaCodeception\Contract\ResponseResultInterface;
use JoomlaCodeception\Dto\ResponseExpectation;

final readonly class ResponseResult implements ResponseResultInterface
{
    public function response(FixtureProviderInterface $fixtureProvider): ResponseExpectation
    {
        return new ResponseExpectation(
            contentTypeContains: 'text/html',
            contains: ['Мои ключи'],
            notContains: ['data-key=', 'download_key='],
        );
    }
}
