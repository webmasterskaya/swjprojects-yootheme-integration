<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper;

use Joomla\Component\SWJProjects\Site\Service\ViewAccess;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;

/**
 * Apply the site visibility rules to direct queries used by the builder.
 * SWJProjects versions before 2.8 have no access columns or ViewAccess service.
 */
final class CatalogQuery
{
    public static function categories(DatabaseInterface $db): QueryInterface
    {
        $query = $db->createQuery()
            ->from('#__swjprojects_categories AS c')
            ->where('c.state = 1')
            ->where('c.id > 1');

        if (class_exists(ViewAccess::class)) {
            ViewAccess::restrictCategory($db, $query, 'c');
            $query->where(ViewAccess::publishedCategoryCondition($db, 'c'));
        }

        return $query;
    }

    public static function projects(DatabaseInterface $db): QueryInterface
    {
        $query = $db->createQuery()
            ->from('#__swjprojects_projects AS p')
            ->innerJoin('#__swjprojects_categories AS c', 'c.id = p.catid AND c.state = 1')
            ->where('p.state = 1');

        if (class_exists(ViewAccess::class)) {
            ViewAccess::restrictCategory($db, $query, 'c');
            ViewAccess::restrict($db, $query, ['p.access']);
            $query->where(ViewAccess::publishedCategoryCondition($db, 'c'));
        }

        return $query;
    }
}
