<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\ParameterType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectFilters;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\UserKeysHelper;

use function YOOtheme\app;

/**
 * Matches com_swjprojects views to builder templates, mirroring.
 *
 * @see \YOOtheme\Builder\Joomla\Source\Listener\MatchTemplate.
 *
 * Template params feed page sources and the pagination element
 * (@see \YOOtheme\Builder\Joomla\Source\Listener\LoadTemplate renders the matched layout).
 */
class MatchTemplate
{
    /**
     * @param \YOOtheme\Theme\Joomla\LoadTemplateEvent $event
     *
     * @noinspection PhpMissingParamTypeInspection
     */
    public static function handle($event): ?array
    {
        if (!$event->getTpl() && $event->getContext() === 'com_swjprojects.userkeys'
            && in_array($event->getView()->getLayout(), ['default', 'guestuser'], true)) {
            return UserKeysHelper::view();
        }

        if ($event->getTpl() || $event->getView()->getLayout() !== 'default') {
            return null;
        }

        $view = $event->getView();
        $context = $event->getContext();
        $lang = strtolower(Factory::getApplication()->getLanguage()->getTag());

        try {
            switch ($context) {
                case 'com_swjprojects.project':
                    $item = $view->getModel()->getItem();

                    if (empty($item->id)) {
                        return null;
                    }

                    return [
                        'type' => $context,
                        'query' => ProjectFilters::assignment((int) ($item->id ?? 0)) + [
                            'catid' => static fn ($ids, $query) => self::matchCategory(
                                $item->catid,
                                $ids,
                                $query['include_child_categories'] ?? false
                            ),
                            'lang' => $lang,
                        ],
                        'params' => ['item' => $item],
                    ];

                case 'com_swjprojects.projects':
                    $model = $view->getModel();
                    $category = $model->getItem();
                    $pagination = $model->getPagination();

                    return [
                        'type' => $context,
                        'query' => [
                            'catid' => static fn ($ids, $query) => self::matchCategory(
                                $category->id ?? 0,
                                $ids,
                                $query['include_child_categories'] ?? false
                            ),
                            'pages' => $pagination->pagesCurrent === 1 ? 'first' : 'except_first',
                            'lang' => $lang,
                        ],
                        'params' => [
                            'category' => $category ?: null,
                            'items' => $model->getItems() ?: [],
                            'pagination' => $pagination,
                        ],
                    ];

                case 'com_swjprojects.version':
                    $item = $view->getModel()->getItem();

                    if (empty($item->id)) {
                        return null;
                    }

                    return [
                        'type' => $context,
                        'query' => ProjectFilters::assignment((int) ($item->project_id ?? 0)) + [
                            'catid' => static fn ($ids, $query) => self::matchCategory(
                                $item->category->id ?? 0,
                                $ids,
                                $query['include_child_categories'] ?? false
                            ),
                            'lang' => $lang,
                        ],
                        'params' => ['item' => $item],
                    ];

                case 'com_swjprojects.versions':
                    $model = $view->getModel();
                    $project = $model->getItem();
                    $pagination = $model->getPagination();

                    return [
                        'type' => $context,
                        'query' => ProjectFilters::assignment((int) ($project->id ?? 0)) + [
                            'catid' => static fn ($ids, $query) => self::matchCategory(
                                $project->catid ?? 0,
                                $ids,
                                $query['include_child_categories'] ?? false
                            ),
                            'pages' => $pagination->pagesCurrent === 1 ? 'first' : 'except_first',
                            'lang' => $lang,
                        ],
                        'params' => [
                            'project' => $project ?: null,
                            'items' => $model->getItems() ?: [],
                            'pagination' => $pagination,
                        ],
                    ];

                case 'com_swjprojects.document':
                    $item = $view->getModel()->getItem();

                    if (empty($item->id)) {
                        return null;
                    }

                    return [
                        'type' => $context,
                        'query' => ProjectFilters::assignment((int) ($item->project_id ?? 0)) + [
                            'catid' => static fn ($ids, $query) => self::matchCategory(
                                $item->category->id ?? 0,
                                $ids,
                                $query['include_child_categories'] ?? false
                            ),
                            'lang' => $lang,
                        ],
                        'params' => ['item' => $item],
                    ];

                case 'com_swjprojects.documentation':
                    $model = $view->getModel();
                    $project = $model->getItem();
                    $pagination = $model->getPagination();

                    return [
                        'type' => $context,
                        'query' => ProjectFilters::assignment((int) ($project->id ?? 0)) + [
                            'catid' => static fn ($ids, $query) => self::matchCategory(
                                $project->catid ?? 0,
                                $ids,
                                $query['include_child_categories'] ?? false
                            ),
                            'pages' => $pagination->pagesCurrent === 1 ? 'first' : 'except_first',
                            'lang' => $lang,
                        ],
                        'params' => [
                            'project' => $project ?: null,
                            'items' => $model->getItems() ?: [],
                            'pagination' => $pagination,
                        ],
                    ];
            }
        } catch (\Throwable) {
            // The component model throws on missing items (404 rendering), no template then.
            return null;
        }

        return null;
    }

    /**
     * Match the project category against selected categories, with nested set children support.
     *
     * @param int         $catid
     * @param bool|string $includeChildren
     *
     * @see     \YOOtheme\Builder\Joomla\Source\Listener\MatchTemplate::matchCategory()
     * @since   1.0.0
     */
    protected static function matchCategory($catid, $categoryIds, $includeChildren): bool
    {
        $match = in_array((int) $catid, array_map('intval', (array) $categoryIds), true);

        if (!$includeChildren || ($match && $includeChildren === 'include')) {
            return $match;
        }

        if ($match && $includeChildren === 'only') {
            return false;
        }

        /** @var DatabaseDriver $db */
        $db = app(DatabaseDriver::class);
        $query = $db->createQuery()
            ->select('COUNT(*)')
            ->from('#__swjprojects_categories AS node')
            ->innerJoin(
                '#__swjprojects_categories AS parent',
                'parent.lft < node.lft AND parent.rgt > node.rgt'
            )
            ->where('node.id = :nodeId')
            ->bind(':nodeId', $catid, ParameterType::INTEGER)
            ->whereIn('parent.id', array_map('intval', (array) $categoryIds));

        return (bool) $db->setQuery($query)->loadResult();
    }
}
