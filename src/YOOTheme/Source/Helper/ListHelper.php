<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper;

use Joomla\CMS\MVC\Model\ListModel;

final class ListHelper
{
    /** Empty and zero mean "all" in Builder. A malformed selection must never broaden a query. */
    public static function filterId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        return $id === false ? null : $id;
    }

    /** SWJProjects appends list.direction to the entire order clause. Break ties before LIMIT/OFFSET. */
    public static function order(ListModel $model, array $args, array $columns, string $primaryKey, string $defaultDirection = 'asc'): void
    {
        $column = $columns[$args['ordering'] ?? ''] ?? reset($columns);
        $direction = ($args['direction'] ?? $defaultDirection) === 'desc' ? 'DESC' : 'ASC';

        // Only the model-specific column allowlist and fixed primary key enter the SQL.
        $model->setState('list.ordering', $column.' '.$direction.', '.$primaryKey);
        $model->setState('list.direction', 'ASC');
    }

    /**
     * Builder offsets are absolute. Joomla's ListModel::getStart() otherwise
     * rounds partial or out-of-range results back to the last page.
     */
    public static function items(ListModel $model, array $args): array
    {
        $limit = max(0, (int) ($args['limit'] ?? 10));
        $offset = max(0, (int) ($args['offset'] ?? 0));

        if ($offset > 0) {
            $remaining = $model->getTotal() - $offset;

            if ($remaining <= 0) {
                return [];
            }

            $limit = $limit ? min($limit, $remaining) : $remaining;
        }

        $model->setState('list.limit', $limit);
        $model->setState('list.start', $offset);

        return $model->getItems() ?: [];
    }
}
