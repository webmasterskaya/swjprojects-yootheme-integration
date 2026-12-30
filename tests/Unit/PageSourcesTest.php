<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Attribute\DataProvider;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\DocumentationQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\DocumentQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\ProjectQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\ProjectsQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\UserKeysQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\VersionQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\VersionsQueryType;
use PHPUnit\Framework\TestCase;

final class PageSourcesTest extends TestCase
{
    public static function pages(): iterable
    {
        yield 'project' => ['project', [ProjectQueryType::class, 'resolve']];
        yield 'version' => ['version', [VersionQueryType::class, 'resolve']];
        yield 'document' => ['document', [DocumentQueryType::class, 'resolve']];
        yield 'projects' => ['projects', [ProjectsQueryType::class, 'resolveProjects'], 'items'];
        yield 'versions' => ['versions', [VersionsQueryType::class, 'resolveVersions'], 'items'];
        yield 'documentation' => ['documentation', [DocumentationQueryType::class, 'resolveDocuments'], 'items'];
        yield 'keys page' => ['userkeys', [UserKeysQueryType::class, 'page'], 'keysPage'];
        yield 'private rows' => ['userkeys', [UserKeysQueryType::class, 'keys'], 'userKeys'];
    }

    #[DataProvider('pages')]
    public function testOnlyMatchingTemplateCanReadPageData(string $view, callable $resolve, string $key = 'item'): void
    {
        $item = (object) ['title' => 'Example'];
        $list = in_array($key, ['items', 'userKeys'], true);
        $value = $list ? [$item] : $item;
        $context = ['template' => 'com_swjprojects.'.$view];
        self::assertSame($value, $resolve($context + [$key => $value]));
        self::assertSame($list ? [] : null, $resolve($context));
        foreach (['com_content.article', 'com_swjprojects.other', ''] as $other) {
            self::assertSame($key === 'userKeys' ? [] : null, $resolve(['template' => $other, $key => $value]));
        }
    }
}
