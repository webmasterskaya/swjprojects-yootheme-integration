<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

/**
 * Page source for the current project, provided by.
 *
 * @see \Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener\MatchTemplate.
 */
class ProjectQueryType
{
    /**
     * @var list<string>
     */
    protected static array $view = ['com_swjprojects.project'];

    public static function config(): array
    {
        return [
            'fields' => [
                'project' => [
                    'type' => 'Project',
                    'metadata' => [
                        'label' => trans('SWJProjects - Project'),
                        'view' => static::$view,
                        'group' => trans('Page'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolve',
                    ],
                ],
            ],
        ];
    }

    public static function resolve($root)
    {
        if (in_array($root['template'] ?? '', static::$view, true)) {
            return $root['item'] ?? null;
        }
    }
}
