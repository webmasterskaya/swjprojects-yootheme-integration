<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

/**
 * A single version changelog entry, shaped by.
 *
 * @see \Joomla\Component\SWJProjects\Site\Model\VersionsModel::getItems().
 */
class VersionChangelogType
{
    public static function config(): array
    {
        return [
            'fields' => [
                'type_label' => [
                    'type' => 'String',
                    'metadata' => ['label' => trans('Change type label')],
                    'extensions' => ['call' => self::class.'::resolveTypeLabel'],
                ],
                'type' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Type'),
                    ],
                ],
                'title' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Title'),
                        'filters' => ['limit', 'preserve'],
                    ],
                ],
                'description' => [
                    'type' => 'String',
                    'metadata' => [
                        'label' => trans('Description'),
                        'filters' => ['limit', 'preserve'],
                    ],
                ],
            ],

            'metadata' => [
                'type' => true,
                'label' => trans('SWJProjects - Changelog Entry'),
            ],
        ];
    }

    public static function resolveTypeLabel($item): ?string
    {
        $entry = (array) $item;

        return VersionType::translateCode('COM_SWJPROJECTS_VERSION_CHANGELOG_ITEM_TYPE_', $entry['type'] ?? null);
    }
}
