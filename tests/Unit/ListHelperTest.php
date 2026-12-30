<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Attribute\DataProvider;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ListHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\CustomCategoryQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\CustomProjectQueryType;
use PHPUnit\Framework\TestCase;
use Tests\Support\ScenarioRunner;

final class ListHelperTest extends TestCase
{
    public static function filters(): iterable
    {
        yield 'unset' => [null, 0];
        yield 'empty' => ['', 0];
        yield 'zero' => ['0', 0];
        yield 'integer' => [42, 42];
        yield 'selected ID' => ['42', 42];
        yield 'negative' => ['-1', null];
        yield 'trailing text' => ['2abc', null];
        yield 'fraction' => [1.5, null];
        yield 'boolean' => [true, null];
        yield 'array' => [['2'], null];
        yield 'overflow' => [(string) PHP_INT_MAX.'0', null];
    }

    #[DataProvider('filters')]
    public function testFilterDistinguishesAllFromInvalidSelection(mixed $value, ?int $expected): void
    {
        self::assertSame($expected, ListHelper::filterId($value));
        if (!$expected) {
            self::assertNull(CustomProjectQueryType::resolve([], ['id' => $value]));
            self::assertNull(CustomCategoryQueryType::resolve([], ['id' => $value]));
        }
    }

    public function testOrderingAndAbsoluteOffsets(): void
    {
        ScenarioRunner::run('list-model');
    }
}
