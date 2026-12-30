<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper;

use Joomla\CMS\Factory;

/**
 * Versions data access for YOOtheme sources.
 *
 * Delegates to the component's site list model
 * (@see \Joomla\Component\SWJProjects\Site\Model\VersionsModel) so version strings, tags,
 * changelogs and routes are shaped exactly like on the component's versions page.
 */
class VersionsHelper
{
    /**
     * Whitelisted ordering aliases mapped to safe SQL columns of VersionsModel::getListQuery().
     *
     * @var array<string, string>
     */
    private const ORDERING = [
        'date' => 'v.date',
        'downloads' => 'v.downloads',
    ];

    /**
     * Query a filtered, ordered and paginated versions collection.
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
                ->createModel('Versions', 'Site');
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
        ListHelper::order($model, $args, self::ORDERING, 'v.id', 'desc');

        return ListHelper::items($model, $args);
    }
}
