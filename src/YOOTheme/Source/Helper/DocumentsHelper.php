<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper;

use Joomla\CMS\Factory;

/**
 * Documentation data access for YOOtheme sources.
 *
 * Delegates to the component's site list model
 * (@see \Joomla\Component\SWJProjects\Site\Model\DocumentationModel) so titles, slugs and
 * routes are shaped exactly like on the component's documentation page.
 */
class DocumentsHelper
{
    /**
     * Whitelisted ordering aliases mapped to safe SQL columns of DocumentationModel::getListQuery().
     *
     * @var array<string, string>
     */
    private const ORDERING = [
        'ordering' => 'd.ordering',
        'title' => 't_d.title',
    ];

    /**
     * Query a filtered, ordered and paginated documents collection.
     *
     * @param array $args project, ordering, direction, limit, offset
     *
     * @since   1.0.0
     */
    public static function query(array $args): array
    {
        try {
            $model = Factory::getApplication()
                ->bootComponent('com_swjprojects')
                ->getMVCFactory()
                ->createModel('Documentation', 'Site');
        } catch (\Throwable) {
            return [];
        }

        if (!$model) {
            return [];
        }

        // Populate the model state first, then override everything the query uses.
        $model->getState('list.limit');

        $model->setState('filter.published', 1);
        $project = ListHelper::filterId($args['project'] ?? 0);
        if ($project === null) {
            return [];
        }
        $model->setState('project.id', $project);
        ListHelper::order($model, $args, self::ORDERING, 'd.id');

        return ListHelper::items($model, $args);
    }
}
