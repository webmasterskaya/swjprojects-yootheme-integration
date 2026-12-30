<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener;

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\CategoriesHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\MaintainersHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectFilters;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectsHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\UsersHelper;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

use YOOtheme\Builder\BuilderConfig;

class LoadBuilderConfig
{
    /**
     * @param BuilderConfig $config
     *
     * @throws \Exception
     *
     * @noinspection PhpMissingParamTypeInspection
     */
    public function handle($config): void
    {
        $config->merge([
            'com_swjprojects.categories' => array_map(
                static fn ($category) => [
                    'value' => (string) $category->id,
                    'text' => ($category->level > 1)
                        ? str_repeat('- ', $category->level - 1).$category->title
                        : $category->title,
                ],
                CategoriesHelper::getCategoriesList()
            ),
            'com_swjprojects.projects' => array_map(
                static fn ($project) => ['value' => (string) $project->id, 'text' => $project->title ?: $project->element],
                ProjectsHelper::getProjectsList()
            ),
            'com_swjprojects.maintainers' => array_map(
                static fn ($item) => ['value' => (string) $item->id, 'text' => $item->title],
                array_values(MaintainersHelper::all())
            ),
            'com_swjprojects.types' => array_map(
                static fn ($type) => ['value' => $type, 'text' => ProjectFilters::label($type)],
                array_keys(ProjectFilters::types())
            ),
            'com_swjprojects.authors' => array_map(
                static fn ($user) => ['value' => (string) $user->value, 'text' => $user->text],
                UsersHelper::getAuthorsList(),
            ),

            // Merge the com_swjprojects template types into the core ones
            // (@see BuilderConfig::merge() uses array_replace_recursive).
            'templates' => static::getTemplates(),
        ]);
    }

    /**
     * Template types for com_swjprojects views, mirroring.
     *
     * @see \YOOtheme\Builder\Joomla\Source\Listener\LoadBuilderConfig::getTemplates().
     *
     * @return array<string, array{label: string, fieldset: array<string, mixed>}>
     *
     * @since   1.0.0
     */
    protected static function getTemplates(): array
    {
        $categoryFields = [
            'catid' => static::getCategoryField(),
            'include_child_categories' => static::getIncludeChildCategoriesField(
                trans(
                    'The template is only assigned to projects from the selected categories. Use the <kbd>shift</kbd> or <kbd>ctrl/cmd</kbd> key to select multiple categories.',
                ),
            ),
            'lang' => static::getLanguageField(),
        ];

        $singleFields = $categoryFields + [
            'project_id' => [
                'label' => trans('Project'), 'type' => 'select',
                'options' => [
                    ['value' => '', 'text' => trans('All Projects')],
                    ['evaluate' => "yootheme.builder['com_swjprojects.projects']"],
                ],
            ],
        ] + ProjectFilters::fields(true);

        $listFields = $singleFields + [
            'pages' => static::getPagesField(),
        ];

        return [
            'com_swjprojects.userkeys' => [
                'label' => trans('SWJProjects - User Keys'),
                'fieldset' => ['default' => ['fields' => [
                    'audience' => [
                        'label' => trans('Audience'), 'type' => 'select',
                        'options' => [
                            trans('All') => '', trans('Guest') => 'guest', trans('Signed in') => 'member',
                        ],
                    ],
                    'lang' => static::getLanguageField(),
                ]]],
            ],

            'com_swjprojects.project' => [
                'label' => trans('SWJProjects - Single Project'),
                'fieldset' => [
                    'default' => [
                        'fields' => $singleFields,
                    ],
                ],
            ],

            'com_swjprojects.projects' => [
                'label' => trans('SWJProjects - Projects'),
                'fieldset' => [
                    'default' => [
                        'fields' => $categoryFields + ['pages' => static::getPagesField()],
                    ],
                ],
            ],

            'com_swjprojects.version' => [
                'label' => trans('SWJProjects - Single Version'),
                'fieldset' => [
                    'default' => [
                        'fields' => $singleFields,
                    ],
                ],
            ],

            'com_swjprojects.versions' => [
                'label' => trans('SWJProjects - Project Versions'),
                'fieldset' => [
                    'default' => [
                        'fields' => $listFields,
                    ],
                ],
            ],

            'com_swjprojects.document' => [
                'label' => trans('SWJProjects - Single Document'),
                'fieldset' => [
                    'default' => [
                        'fields' => $singleFields,
                    ],
                ],
            ],

            'com_swjprojects.documentation' => [
                'label' => trans('SWJProjects - Documentation'),
                'fieldset' => [
                    'default' => [
                        'fields' => $listFields,
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @since   1.0.0
     */
    protected static function getCategoryField(): array
    {
        return [
            'label' => trans('Limit by Categories'),
            'type' => 'select',
            'default' => [],
            'options' => [['evaluate' => "yootheme.builder['com_swjprojects.categories']"]],
            'attrs' => [
                'multiple' => true,
                'class' => 'uk-height-small',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @since   1.0.0
     */
    protected static function getIncludeChildCategoriesField(string $description): array
    {
        return [
            'label' => trans('Child categories'),
            'type' => 'select',
            'description' => $description,
            'options' => [
                trans('Exclude child categories') => '',
                trans('Include child categories') => 'include',
                trans('Only include child categories') => 'only',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @since   1.0.0
     */
    protected static function getLanguageField(): array
    {
        return [
            'label' => trans('Limit by Language'),
            'type' => 'select',
            'defaultIndex' => 0,
            'options' => [['evaluate' => 'yootheme.builder.languages']],
            'show' => 'yootheme.builder.languages.length > 1 || lang',
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @since   1.0.0
     */
    protected static function getPagesField(): array
    {
        return [
            'label' => trans('Limit by Page Number'),
            'description' => trans('The template is only assigned to the selected pages.'),
            'type' => 'select',
            'options' => [
                trans('All pages') => '',
                trans('First page') => 'first',
                trans('All except first page') => 'except_first',
            ],
        ];
    }
}
