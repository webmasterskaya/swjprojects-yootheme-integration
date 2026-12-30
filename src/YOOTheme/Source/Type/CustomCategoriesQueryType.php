<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\CategoriesHelper;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

class CustomCategoriesQueryType
{
    public static function config(): array
    {
        return [
            'fields' => [
                'swjCategories' => [
                    'type' => ['listOf' => 'ProjectCategory'],

                    'args' => [
                        'parent' => [
                            'type' => 'String',
                            'defaultValue' => '0',
                        ],
                        'ordering' => [
                            'type' => 'String',
                            'defaultValue' => 'lft',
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
                        'label' => trans('SWJProjects - Custom Categories'),
                        'group' => trans('Custom'),
                        'fields' => [
                            'parent' => [
                                'label' => trans('Parent Category'),
                                'description' => trans('Includes the selected category and all of its descendants.'),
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
                                    ['value' => 'lft', 'text' => trans('Ordering')],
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
        return CategoriesHelper::query($args);
    }
}
