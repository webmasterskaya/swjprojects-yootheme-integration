<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectFilters;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectsHelper;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

class CustomProjectsQueryType
{
    public static function config(): array
    {
        return [
            'fields' => [
                'customProjects' => [
                    'type' => ['listOf' => 'Project'],

                    'args' => [
                        'maintainer' => ['type' => 'String', 'defaultValue' => ''],
                        'download_type' => ['type' => 'String', 'defaultValue' => ''],
                        'joomla_type' => ['type' => 'String', 'defaultValue' => ''],
                        'category' => [
                            'type' => 'String',
                            'defaultValue' => '0',
                        ],
                        'ordering' => [
                            'type' => 'String',
                            'defaultValue' => 'ordering',
                        ],
                        'direction' => [
                            'type' => 'String',
                            'defaultValue' => 'asc',
                        ],
                        'limit' => [
                            'type' => 'Int',
                            'defaultValue' => 10,
                        ],
                        'offset' => [
                            'type' => 'Int',
                            'defaultValue' => 0,
                        ],
                    ],

                    'metadata' => [
                        'label' => trans('SWJProjects - Custom Projects'),
                        'group' => trans('Custom'),
                        'fields' => ProjectFilters::fields(false) + [
                            'category' => [
                                'label' => trans('Category'),
                                'type' => 'select',
                                'options' => [
                                    ['value' => '0', 'text' => trans('All Categories')],
                                    ['evaluate' => "yootheme.builder['com_swjprojects.categories']"],
                                ],
                            ],
                            'ordering' => [
                                'label' => trans('Ordering'),
                                'type' => 'select',
                                'options' => [
                                    ['value' => 'ordering', 'text' => trans('Ordering')],
                                    ['value' => 'title', 'text' => trans('Title')],
                                    ['value' => 'hits', 'text' => trans('Hits')],
                                    ['value' => 'element', 'text' => trans('Element')],
                                ],
                            ],
                            'direction' => [
                                'label' => trans('Direction'),
                                'type' => 'select',
                                'options' => [
                                    ['value' => 'asc', 'text' => trans('Ascending')],
                                    ['value' => 'desc', 'text' => trans('Descending')],
                                ],
                            ],
                            'limit' => [
                                'label' => trans('Limit'),
                                'type' => 'number',
                                'default' => 10,
                            ],
                            'offset' => [
                                'label' => trans('Start'),
                                'type' => 'number',
                                'default' => 0,
                            ],
                        ],
                    ],

                    'extensions' => [
                        'call' => __CLASS__.'::resolve',
                    ],
                ],
            ],
        ];
    }

    public static function resolve($root, array $args)
    {
        return ProjectsHelper::query($args);
    }
}
