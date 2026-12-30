<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper;

use Joomla\CMS\Factory;
use Joomla\Component\SWJProjects\Administrator\Helper\TranslationHelper;
use Joomla\Component\SWJProjects\Site\Helper\ImagesHelper;
use Joomla\Database\DatabaseDriver;
use Joomla\Registry\Registry;

use function YOOtheme\app;

/**
 * Projects data access for YOOtheme sources.
 *
 * Delegates to the component's own site models (@see \Joomla\Component\SWJProjects\Site\Model\ProjectsModel
 * and @see \Joomla\Component\SWJProjects\Site\Model\ProjectModel) so translations, payment fallback,
 * images, routes and the latest version are shaped exactly like on the component's frontend pages.
 */
class ProjectsHelper
{
    /**
     * Whitelisted ordering aliases mapped to safe SQL columns of ProjectsModel::getListQuery().
     *
     * @var array<string, string>
     */
    private const ORDERING = [
        'ordering' => 'p.ordering',
        'title' => 't_p.title',
        'hits' => 'p.hits',
        'element' => 'p.element',
    ];

    /**
     * Get the option list for the builder config (selects and pickers).
     *
     * @since   1.0.0
     */
    public static function getProjectsList(): array
    {
        $translate = TranslationHelper::getCurrent() ?? TranslationHelper::getDefault();

        /** @var DatabaseDriver $db */
        $db = app(DatabaseDriver::class);

        return $db->setQuery(
            CatalogQuery::projects($db)
                ->select(['p.id', 'p.element', 't_p.title'])
                ->leftJoin(
                    '#__swjprojects_translate_projects AS t_p',
                    't_p.id = p.id AND t_p.language = :translate'
                )
                ->bind(':translate', $translate)
                ->order('p.ordering ASC, p.id ASC')
        )->loadObjectList() ?: [];
    }

    /**
     * Query a filtered, ordered and paginated projects collection.
     *
     * @param array $args category, download_type, maintainer, joomla_type, ordering, direction, limit, offset
     *
     * @since   1.0.0
     */
    public static function query(array $args): array
    {
        if (!self::boot()) {
            return [];
        }

        $download = $args['download_type'] ?? '';
        if (!in_array($download, ['', 'all', 'free', 'paid'], true)) {
            return [];
        }

        $model = new FilteredProjectsModel(['name' => 'Projects']);
        $model->setDatabase(app(DatabaseDriver::class));
        $model->getState('list.limit');

        $model->setState('filter.published', 1);
        $model->setState('download_type_filter', $download ?: 'all');
        $model->setState('list.show_noauth', false);

        $author = $args['maintainer'] ?? '';
        if ($author !== '' && $author !== '0') {
            $profile = MaintainersHelper::find((string) $author);
            if (!$profile) {
                return [];
            }
            $model->setState('swj.maintainer', $profile->id);
        }

        $type = $args['joomla_type'] ?? '';
        if ($type === 'current') {
            $type = Factory::getApplication()->getInput()->getString('swj_type', '');
        }
        if ($type !== '') {
            $ids = ProjectFilters::types()[$type] ?? [];
            if (!$ids) {
                return [];
            }
            $model->setState('swj.project_ids', $ids);
        }

        $category = ListHelper::filterId($args['category'] ?? 0);
        if ($category === null) {
            return [];
        }
        $model->setState('category.id', $category);
        ListHelper::order($model, $args, self::ORDERING, 'p.id');

        return ListHelper::items($model, $args);
    }

    /**
     * Get a single published project by id.
     *
     * @since   1.0.0
     */
    public static function get(int $id): ?object
    {
        if ($id < 1) {
            return null;
        }

        $model = self::getModel('Project');

        if (!$model) {
            return null;
        }

        $model->getState('filter.published');
        $model->setState('filter.published', 1);

        try {
            $item = $model->getItem($id);
        } catch (\Throwable) {
            return null;
        }

        return $item ?: null;
    }

    /**
     * Normalize the project gallery for both resolver paths: the site item model returns
     * enriched objects, the list model returns the raw translate JSON column.
     *
     * @since   1.0.0
     */
    public static function gallery(object $item): array
    {
        if (!self::boot()) {
            return [];
        }

        $gallery = $item->gallery ?? null;

        if (is_array($gallery) && isset($gallery[0]) && is_object($gallery[0])) {
            $images = $gallery;
        } else {
            $images = ImagesHelper::getImages(
                'projects',
                (int) $item->id,
                'gallery',
                new Registry(is_string($gallery) ? $gallery : ''),
                $item->language ?? null
            );
        }

        return array_map(
            static fn ($image) => (object) [
                'src' => $image->src,
                'name' => $image->name,
                'text' => $image->text,
            ],
            (array) $images ?: []
        );
    }

    /**
     * Boot the component so its site namespaces (models, helpers) are autoloadable.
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
     * Create one of the component's site models.
     *
     * @since   1.0.0
     */
    private static function getModel(string $name): ?object
    {
        try {
            return Factory::getApplication()
                ->bootComponent('com_swjprojects')
                ->getMVCFactory()
                ->createModel($name, 'Site');
        } catch (\Throwable) {
            return null;
        }
    }
}
