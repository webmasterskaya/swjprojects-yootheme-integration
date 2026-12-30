<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

/**
 * Project urls JSON column (@see \Joomla\Component\SWJProjects\Administrator\Forms\ProjectXml urls fields).
 */
class ProjectUrlsType
{
    public static function config(): array
    {
        return [
            'fields' => [
                'demo' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Demo URL'),
                    ],
                ],
                'support' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Support URL'),
                    ],
                ],
                'github' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('GitHub URL'),
                    ],
                ],
                'jed' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('JED URL'),
                    ],
                ],
                'donate' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Donate URL'),
                    ],
                ],
                'documentation' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Documentation URL'),
                    ],
                ],
            ],

            'metadata' => [
                'type' => true,
                'label' => trans('SWJProjects - URLs'),
            ],
        ];
    }
}
