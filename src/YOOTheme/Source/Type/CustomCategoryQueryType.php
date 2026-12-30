<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\CategoriesHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ListHelper;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

class CustomCategoryQueryType
{
    public static function config(): array
    {
        return [
            'fields' => [
                'swjCategory' => [
                    'type' => 'ProjectCategory',

                    'args' => [
                        'id' => [
                            'type' => 'String',
                        ],
                    ],

                    'metadata' => [
                        'label' => trans('SWJProjects - Custom Category'),
                        'group' => trans('Custom'),
                        'fields' => [
                            'id' => [
                                'label' => trans('Category'),
                                'description' => trans('Select one of the SWJProjects categories.'),
                                'type' => 'select',
                                'options' => [
                                    ['value' => '', 'text' => trans('Select Category')],
                                    ['evaluate' => "yootheme.builder['com_swjprojects.categories']"],
                                ],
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
        return CategoriesHelper::get(ListHelper::filterId($args['id'] ?? 0) ?? 0);
    }
}
