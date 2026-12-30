<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

/**
 * A single gallery image of a project, shaped by.
 *
 * @see \Joomla\Component\SWJProjects\Site\Helper\ImagesHelper::getImages().
 */
class ProjectImageType
{
    public static function config(): array
    {
        return [
            'fields' => [
                'src' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Source'),
                    ],
                ],
                'name' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Name'),
                    ],
                ],
                'text' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Text'),
                    ],
                ],
            ],

            'metadata' => [
                'type' => true,
                'label' => trans('SWJProjects - Image'),
            ],
        ];
    }
}
