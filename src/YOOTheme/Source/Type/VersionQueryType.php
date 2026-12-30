<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

/**
 * Page source for the current version, provided by.
 *
 * @see \Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener\MatchTemplate.
 */
class VersionQueryType
{
    /**
     * @var list<string>
     */
    protected static array $view = ['com_swjprojects.version'];

    public static function config(): array
    {
        return [
            'fields' => [
                'version' => [
                    'type' => 'ProjectVersion',
                    'metadata' => [
                        'label' => trans('SWJProjects - Version'),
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
