<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\VersionsHelper;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

class CustomVersionsQueryType
{
    public static function config(): array
    {
        return [
            'fields' => [
                'customVersions' => [
                    'type' => ['listOf' => 'ProjectVersion'],

                    'args' => [
                        'project' => [
                            'type' => 'String',
                            'defaultValue' => '0',
                        ],
                        'ordering' => [
                            'type' => 'String',
                            'defaultValue' => 'date',
                        ],
                        'direction' => [
                            'type' => 'String',
                            'defaultValue' => 'desc',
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
                        'label' => trans('SWJProjects - Custom Versions'),
                        'group' => trans('Custom'),
                        'fields' => [
                            'project' => [
                                'label' => trans('Project'),
                                'type' => 'select',
                                'options' => [
                                    ['value' => '0', 'text' => trans('All Projects')],
                                    ['evaluate' => "yootheme.builder['com_swjprojects.projects']"],
                                ],
                            ],
                            'ordering' => [
                                'label' => trans('Ordering'),
                                'type' => 'select',
                                'options' => [
                                    ['value' => 'date', 'text' => trans('Date')],
                                    ['value' => 'downloads', 'text' => trans('Downloads')],
                                ],
                            ],
                            'direction' => [
                                'label' => trans('Direction'),
                                'type' => 'select',
                                'options' => [
                                    ['value' => 'desc', 'text' => trans('Descending')],
                                    ['value' => 'asc', 'text' => trans('Ascending')],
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
        return VersionsHelper::query($args);
    }
}
