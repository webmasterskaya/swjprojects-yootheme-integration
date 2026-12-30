<?php

declare(strict_types=1);

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectFilters;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener\LoadSourceTypes;
use PHPUnit\Framework\Assert;

require 'vendor/autoload.php';

function trans(string $id): string
{
    static $labels;
    $labels ??= json_decode(file_get_contents('media/languages/ru_RU.json'), true, flags: JSON_THROW_ON_ERROR);
    Assert::assertArrayHasKey($id, $labels);
    Assert::assertMatchesRegularExpression('/[а-яё]/iu', $labels[$id], $id);

    return $labels[$id];
}

$source = new class {
    public array $objects = [];
    public array $queries = [];

    public function objectType(string $name, array $config): void
    {
        Assert::assertArrayNotHasKey($name, $this->objects);
        $this->objects[$name] = $config['fields'];
    }

    public function queryType(callable $config): void
    {
        foreach ($config()['fields'] as $name => $field) {
            Assert::assertArrayNotHasKey($name, $this->queries);
            $this->queries[$name] = $field;
        }
    }
};

LoadSourceTypes::handle($source);
Assert::assertCount(12, $source->objects);
Assert::assertEqualsCanonicalizing([
    'project', 'projects', 'projectsCategory', 'version', 'versions', 'versionsProject',
    'document', 'documents', 'documentationProject', 'swjKeysPage', 'swjUserKeys',
    'swjDirectory', 'swjMaintainer', 'swjMaintainers', 'swjExtensionTypes', 'swjCategory',
    'swjCategories', 'customProject', 'customProjects', 'customVersions', 'customDocuments',
], array_keys($source->queries));

foreach (['Query' => $source->queries] + $source->objects as $type => $fields) {
    foreach ($fields as $name => $field) {
        $path = "$type.$name";
        $target = $field['type']['listOf'] ?? $field['type'];
        if (!in_array($target, ['String', 'Int', 'Boolean', 'Float'], true)) {
            Assert::assertArrayHasKey($target, $source->objects, $path);
        }
        if ($type === 'Query' || isset($field['extensions']['call'])) {
            Assert::assertIsCallable($field['extensions']['call'], $path);
        }
        Assert::assertEqualsCanonicalizing(
            array_keys($field['args'] ?? []),
            array_keys($field['metadata']['fields'] ?? []),
            $path,
        );
    }
}

$queries = $source->queries;
Assert::assertSame(['listOf' => 'Project'], $queries['customProjects']['type']);
Assert::assertSame('String', $queries['customProject']['args']['id']['type']);
Assert::assertSame('swjprojects/projects', $queries['customProject']['metadata']['fields']['id']['route']);
Assert::assertSame(['listOf' => 'ProjectImage'], $source->objects['Project']['gallery']['type']);
Assert::assertSame(['listOf' => 'VersionChangelog'], $source->objects['ProjectVersion']['changelog']['type']);
Assert::assertEqualsCanonicalizing(
    ['masked', 'domain', 'status', 'date_start', 'date_end', 'remaining', 'details'],
    array_keys($source->objects['SWJUserKey']),
);

foreach (['maintainer', 'joomla_type'] as $filter) {
    Assert::assertContains('current', array_column($queries['customProjects']['metadata']['fields'][$filter]['options'], 'value'));
    Assert::assertNotContains('current', array_column(ProjectFilters::fields(true)[$filter]['options'], 'value'));
}
echo 'OK';
