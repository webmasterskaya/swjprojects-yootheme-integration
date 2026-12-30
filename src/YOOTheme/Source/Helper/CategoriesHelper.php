<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\Component\SWJProjects\Administrator\Helper\TranslationHelper;
use Joomla\Component\SWJProjects\Site\Helper\RouteHelper;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

use function YOOtheme\app;

/**
 * Categories data access for YOOtheme sources.
 *
 * The component has no site-side categories model, so this mirrors the visibility and
 * translation behavior of @see \Joomla\Component\SWJProjects\Site\Model\ProjectsModel::getItem()
 * and ::getCategories() (published state, translate fallback to the default language, slug, route).
 */
class CategoriesHelper
{
    /**
     * Whitelisted ordering aliases mapped to safe SQL columns.
     *
     * @var array<string, string>
     */
    private const ORDERING = [
        'lft' => 'c.lft',
        'title' => 't_c.title',
    ];

    /**
     * Get the option list for the builder config (selects and pickers).
     *
     * @since   1.0.0
     */
    public static function getCategoriesList(): array
    {
        $translate = TranslationHelper::getCurrent() ?? TranslationHelper::getDefault();

        /** @var DatabaseDriver $db */
        $db = app(DatabaseDriver::class);

        return $db->setQuery(
            CatalogQuery::categories($db)
                ->select(['c.id', 'c.level', 'COALESCE(NULLIF(t_c.title, \'\'), c.alias) AS title'])
                ->leftJoin(
                    '#__swjprojects_translate_categories AS t_c',
                    't_c.id = c.id AND t_c.language = :translate'
                )
                ->bind(':translate', $translate)
                ->order('c.lft ASC')
        )->loadObjectList() ?: [];
    }

    /**
     * Query a filtered, ordered and paginated categories collection.
     *
     * @param array $args parent, ordering, direction, limit, offset
     *
     * @since   1.0.0
     */
    public static function query(array $args): array
    {
        if (!self::boot()) {
            return [];
        }

        $db = app(DatabaseDriver::class);
        $query = self::baseQuery($db);

        // Include the parent category itself and its whole subtree (nested set bounds).
        $parent = ListHelper::filterId($args['parent'] ?? 0);
        if ($parent === null) {
            return [];
        }

        if ($parent > 0) {
            $query->where('c.lft >= (SELECT p2.lft FROM #__swjprojects_categories AS p2 WHERE p2.id = :parentLft)')
                ->where('c.rgt <= (SELECT p3.rgt FROM #__swjprojects_categories AS p3 WHERE p3.id = :parentRgt)')
                ->bind(':parentLft', $parent, ParameterType::INTEGER)
                ->bind(':parentRgt', $parent, ParameterType::INTEGER);
        }

        $query->order(
            (self::ORDERING[$args['ordering'] ?? 'lft'] ?? 'c.lft')
            .' '.(($args['direction'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC').', c.id ASC'
        );

        $limit = max(0, (int) ($args['limit'] ?? 10));
        $offset = max(0, (int) ($args['offset'] ?? 0));

        // Joomla omits OFFSET in SQL without a positive LIMIT.
        $rows = $db->setQuery($query, $offset, $limit ?: ($offset ? PHP_INT_MAX : 0))->loadObjectList() ?: [];

        return array_map([self::class, 'enrich'], $rows);
    }

    /**
     * Get a single published category by id.
     *
     * @since   1.0.0
     */
    public static function get(int $id): ?object
    {
        if ($id < 2 || !self::boot()) {
            return null;
        }

        $db = app(DatabaseDriver::class);
        $query = self::baseQuery($db)
            ->where('c.id = :categoryId')
            ->bind(':categoryId', $id, ParameterType::INTEGER);

        $row = $db->setQuery($query)->loadObject();

        return $row ? self::enrich($row) : null;
    }

    /**
     * Shared select over categories with current and default language translates.
     *
     * @since   1.0.0
     */
    private static function baseQuery(DatabaseDriver $db): QueryInterface
    {
        $current = TranslationHelper::getCurrent() ?? TranslationHelper::getDefault();
        $default = TranslationHelper::getDefault();

        return CatalogQuery::categories($db)
            ->select([
                'c.id', 'c.alias', 'c.level', 'c.path', 'c.lft',
                't_c.title', 't_c.description', 'td_c.title AS default_title',
            ])
            ->leftJoin(
                '#__swjprojects_translate_categories AS t_c',
                't_c.id = c.id AND t_c.language = :currentLanguage'
            )
            ->leftJoin(
                '#__swjprojects_translate_categories AS td_c',
                'td_c.id = c.id AND td_c.language = :defaultLanguage'
            )
            ->bind(':currentLanguage', $current)
            ->bind(':defaultLanguage', $default);
    }

    /**
     * Boot the component so its site namespaces (helpers) are autoloadable.
     *
     * @since   1.0.0
     */
    private static function boot(): bool
    {
        try {
            Factory::getApplication()->bootComponent('com_swjprojects');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Apply the component's result shaping: translate fallback, description, slug, route.
     *
     * @since   1.0.0
     */
    private static function enrich(object $row): object
    {
        $row->title = (string) $row->title ?: (string) ($row->default_title ?? '') ?: $row->alias;
        $row->description = !empty($row->description) ? nl2br($row->description) : '';
        $row->slug = $row->id.':'.$row->alias;
        $row->link = Route::_(RouteHelper::getProjectsRoute($row->slug));

        return $row;
    }
}
