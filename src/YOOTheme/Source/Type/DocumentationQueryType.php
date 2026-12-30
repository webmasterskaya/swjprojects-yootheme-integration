<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectsHelper;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

/**
 * Page sources for the documentation listing of a project, provided by.
 *
 * @see \Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener\MatchTemplate.
 */
class DocumentationQueryType
{
    /**
     * @var list<string>
     */
    protected static array $view = ['com_swjprojects.documentation'];

    public static function config(): array
    {
        return [
            'fields' => [
                'documents' => [
                    'type' => ['listOf' => 'ProjectDocument'],
                    'metadata' => [
                        'label' => trans('SWJProjects - Documents'),
                        'view' => static::$view,
                        'group' => trans('Page'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveDocuments',
                    ],
                ],
                'documentationProject' => [
                    'type' => 'Project',
                    'metadata' => [
                        'label' => trans('SWJProjects - Project'),
                        'view' => static::$view,
                        'group' => trans('Page'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveProject',
                    ],
                ],
            ],
        ];
    }

    public static function resolveDocuments($root)
    {
        if (in_array($root['template'] ?? '', static::$view, true)) {
            return $root['items'] ?? [];
        }
    }

    public static function resolveProject($root)
    {
        if (in_array($root['template'] ?? '', static::$view, true)) {
            return ProjectsHelper::get((int) ($root['project']->id ?? 0));
        }
    }
}
