<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\DocumentsHelper;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

class CustomDocumentsQueryType
{
    public static function config(): array
    {
        return [
            'fields' => [
                'customDocuments' => [
                    'type' => ['listOf' => 'ProjectDocument'],

                    'args' => [
                        'project' => [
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
                        'label' => trans('SWJProjects - Custom Documents'),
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
                                    ['value' => 'ordering', 'text' => trans('Ordering')],
                                    ['value' => 'title', 'text' => trans('Title')],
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
        return DocumentsHelper::query($args);
    }
}
