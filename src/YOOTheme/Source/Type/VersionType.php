<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use Joomla\CMS\Factory;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectsHelper;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

/**
 * Fields fed by VersionsHelper::query() only (site VersionsModel items).
 */
class VersionType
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
                'version' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Version'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveVersionString',
                    ],
                ],
                'changelog' => [
                    'type' => ['listOf' => 'VersionChangelog'],
                    'metadata' => [
                        'label' => trans('Changelog'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveChangelog',
                    ],
                ],
                'tag_label' => [
                    'type' => 'String',
                    'metadata' => ['label' => trans('Release status')],
                    'extensions' => ['call' => self::class.'::resolveTagLabel'],
                ],
                'tag' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Tag'),
                    ],
                    'extensions' => [
                        'call' => __CLASS__.'::resolveTag',
                    ],
                ],
                'date' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Date'),
                    ],
                ],
                'downloads' => [
                    'type' => 'Int',
                    'metadata' => [
                        'label' => trans('Downloads'),
                    ],
                ],
                'link' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Link'),
                    ],
                ],
                'download' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Download Link'),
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
                'label' => trans('SWJProjects - Version'),
            ],
        ];
    }

    public static function resolveChangelog($item)
    {
        return array_values((array) ($item->changelog ?? []));
    }

    public static function resolveVersionString($item)
    {
        // VersionsModel::getItems() composes the version string on $item->version->version.
        return $item->version->version ?? null;
    }

    public static function resolveTag($item)
    {
        // List items carry the raw tag column, the single item model composes a tag object.
        return is_string($item->tag ?? null) ? $item->tag : ($item->tag->key ?? null);
    }

    public static function resolveTagLabel($item): ?string
    {
        $tag = self::resolveTag($item);

        return self::translateCode('COM_SWJPROJECTS_VERSION_TAG_', $tag);
    }

    /** Article layouts may render SWJProjects sources without loading the component language file. */
    public static function translateCode(string $prefix, ?string $code): ?string
    {
        if (!$code) {
            return null;
        }

        $language = Factory::getApplication()->getLanguage();
        $key = $prefix.strtoupper($code);
        if (!$language->hasKey($key)) {
            $language->load('com_swjprojects', JPATH_SITE);
        }

        return $language->hasKey($key) ? $language->_($key) : $code;
    }

    public static function resolveProject($item)
    {
        return ProjectsHelper::get((int) $item->project_id);
    }
}
