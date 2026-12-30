<?php

declare(strict_types=1);

namespace Joomla\CMS\MVC\Model;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ListHelper;
use PHPUnit\Framework\Assert;

require 'vendor/autoload.php';

final class ListModel
{
    public array $state = [];

    public function setState(string $key, mixed $value): void
    {
        $this->state[$key] = $value;
    }

    public function getTotal(): int
    {
        return 12;
    }

    public function getItems(): array
    {
        return array_slice(range(1, 12), $this->state['list.start'], $this->state['list.limit'] ?: null);
    }
}

$model = new ListModel();
$columns = ['title' => 't.title', 'hits' => 'p.hits'];
ListHelper::order($model, ['ordering' => 'hits', 'direction' => 'desc'], $columns, 'p.id');
Assert::assertSame('p.hits DESC, p.id', $model->state['list.ordering']);
Assert::assertSame('ASC', $model->state['list.direction']);
ListHelper::order($model, ['ordering' => 'other', 'direction' => 'unknown'], $columns, 'p.id');
Assert::assertSame('t.title ASC, p.id', $model->state['list.ordering']);

Assert::assertSame(range(1, 10), ListHelper::items($model, []));
Assert::assertSame(range(1, 12), ListHelper::items($model, ['limit' => 0]));
Assert::assertSame([4, 5], ListHelper::items($model, ['offset' => 3, 'limit' => 2]));
Assert::assertSame([11, 12], ListHelper::items($model, ['offset' => 10, 'limit' => 0]));
Assert::assertSame(2, $model->state['list.limit']);
Assert::assertSame([12], ListHelper::items($model, ['offset' => 11, 'limit' => 5]));
Assert::assertSame(1, $model->state['list.limit']);
Assert::assertSame([], ListHelper::items($model, ['offset' => 12]));
Assert::assertSame([], ListHelper::items($model, ['offset' => 13]));
echo 'OK';
