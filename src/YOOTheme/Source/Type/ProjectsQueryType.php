<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\CategoriesHelper;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

/**
 * Page sources for the projects listing of a category, provided by.
 *
 * @see \Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener\MatchTemplate.
 */
class ProjectsQueryType
{
    /**
     * @var list<string>
     */
    protected static array $view = ['com_swjprojects.projects'];

    public static function config(): array
    {
        return [
            'fields' => [
                'projects' => [
                    'type' => ['listOf' => 'Project'],
                    'metadata' => [
                        'label' => trans('SWJProjects - Projects'),
                        'view' => static::$view,
                        'group' => trans('Page'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveProjects',
                    ],
                ],
                'projectsCategory' => [
                    'type' => 'ProjectCategory',
                    'metadata' => [
                        'label' => trans('SWJProjects - Category'),
                        'view' => static::$view,
                        'group' => trans('Page'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveCategory',
                    ],
                ],
            ],
        ];
    }

    public static function resolveProjects($root)
    {
        if (in_array($root['template'] ?? '', static::$view, true)) {
            return $root['items'] ?? [];
        }
    }

    public static function resolveCategory($root)
    {
        if (in_array($root['template'] ?? '', static::$view, true)) {
            return CategoriesHelper::get((int) ($root['category']->id ?? 0));
        }
    }
}
