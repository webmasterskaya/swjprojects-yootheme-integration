<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectsHelper;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

/**
 * Fields fed by DocumentsHelper::query() only (site DocumentationModel items).
 */
class DocumentType
{
    public static function config(): array
    {
        return [
            'fields' => [
                'title' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Title'),
                        'filters' => ['limit', 'preserve'],
                    ],
                ],
                'introtext' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Introtext'),
                        'filters' => ['limit', 'preserve'],
                    ],
                ],
                'fulltext' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Fulltext'),
                        'filters' => ['limit', 'preserve'],
                    ],
                ],
                'link' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Link'),
                    ],
                ],
                'project_title' => [
                    'type' => 'String',
                    'metadata' => ['label' => trans('Project title')],
                ],
                'project' => [
                    'type' => 'Project',
                    'metadata' => [
                        'label' => trans('Project'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveProject',
                    ],
                ],
                'slug' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Slug'),
                    ],
                ],
                'id' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('ID'),
                    ],
                ],
                'alias' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Alias'),
                    ],
                ],
            ],

            'metadata' => [
                'type' => true,
                'label' => trans('SWJProjects - Document'),
            ],
        ];
    }

    public static function resolveProject($item)
    {
        return ProjectsHelper::get((int) $item->project_id);
    }
}
