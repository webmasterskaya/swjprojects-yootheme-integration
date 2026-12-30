<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

/**
 * Page source for the current document, provided by.
 *
 * @see \Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener\MatchTemplate.
 */
class DocumentQueryType
{
    /**
     * @var list<string>
     */
    protected static array $view = ['com_swjprojects.document'];

    public static function config(): array
    {
        return [
            'fields' => [
                'document' => [
                    'type' => 'ProjectDocument',
                    'metadata' => [
                        'label' => trans('SWJProjects - Document'),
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
