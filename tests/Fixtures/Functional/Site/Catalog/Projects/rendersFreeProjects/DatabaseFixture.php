<?php

declare(strict_types=1);

namespace Tests\Fixtures\Functional\Site\Catalog\Projects\rendersFreeProjects;

use JoomlaCodeception\Contract\FixtureInterface;
use JoomlaCodeception\Contract\FixtureProviderInterface;
use JoomlaCodeception\Dto\DatabaseFixture as Row;

final readonly class DatabaseFixture implements FixtureInterface
{
    public function getFixturesData(FixtureProviderInterface $fixtureProvider): array
    {
        $node = [
            'type' => 'grid_item',
            'source' => [
                'query' => ['name' => 'customProjects', 'arguments' => ['download_type' => 'free', 'limit' => 0]],
                'props' => [
                    'title' => ['name' => 'title', 'arguments' => []],
                    'link' => ['name' => 'link', 'arguments' => []],
                ],
            ],
        ];
        foreach (['grid', 'column', 'row', 'section', 'layout'] as $type) {
            $node = ['type' => $type, 'children' => [$node]];
        }
        $node['version'] = '5.0.53';

        return [new Row('article', '#__content', [
            'title' => 'SWJProjects Codeception',
            'alias' => 'swjprojects-codeception',
            'introtext' => '',
            'fulltext' => '<!-- '.json_encode($node, JSON_THROW_ON_ERROR).' -->',
            'state' => 1, 'catid' => 2, 'access' => 1, 'language' => '*',
            'created' => '2025-01-01 00:00:00', 'modified' => '2025-01-01 00:00:00',
            'images' => '{}', 'urls' => '{}', 'attribs' => '{}', 'metadata' => '{}',
            'metakey' => '', 'metadesc' => '',
        ])];
    }
}
