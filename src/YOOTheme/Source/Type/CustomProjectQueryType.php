<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ListHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectsHelper;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

class CustomProjectQueryType
{
    public static function config(): array
    {
        return [
            'fields' => [
                'customProject' => [
                    'type' => 'Project',

                    'args' => [
                        'id' => [
                            'type' => 'String',
                        ],
                    ],

                    'metadata' => [
                        'label' => trans('SWJProjects - Custom Project'),
                        'group' => trans('Custom'),
                        'fields' => [
                            'id' => [
                                'label' => trans('Select Manually'),
                                'description' => trans('Choose a published SWJProjects project.'),
                                'type' => 'select-item',
                                'route' => 'swjprojects/projects',
                                'labels' => ['type' => mb_strtolower(trans('Project'))],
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
        return ProjectsHelper::get(ListHelper::filterId($args['id'] ?? 0) ?? 0);
    }
}
