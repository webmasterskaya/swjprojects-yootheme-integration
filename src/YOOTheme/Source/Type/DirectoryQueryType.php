<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\MaintainersHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectFilters;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

final class DirectoryQueryType
{
    public static function config(): array
    {
        $menuArgs = $menuFields = [];
        foreach (['profile_menu' => 'Profile menu ID', 'projects_menu' => 'Projects menu ID'] as $name => $label) {
            $menuArgs[$name] = ['type' => 'Int', 'defaultValue' => 0];
            $menuFields[$name] = ['type' => 'number', 'label' => trans($label), 'default' => 0];
        }

        $custom = ['group' => trans('Custom')];

        return ['fields' => [
            'swjDirectory' => [
                'type' => 'SWJDirectory',
                'metadata' => $custom + ['label' => trans('SWJProjects - Directory')],
                'extensions' => ['call' => self::class.'::directory'],
            ],
            'swjMaintainers' => [
                'type' => ['listOf' => 'SWJMaintainer'],
                'args' => $menuArgs + [
                    'limit' => ['type' => 'Int', 'defaultValue' => 0],
                    'offset' => ['type' => 'Int', 'defaultValue' => 0],
                ],
                'metadata' => $custom + [
                    'label' => trans('SWJProjects - Maintainers'),
                    'fields' => $menuFields + [
                        'limit' => ['type' => 'number', 'label' => trans('Limit'), 'default' => 0],
                        'offset' => ['type' => 'number', 'label' => trans('Start'), 'default' => 0],
                    ],
                ],
                'extensions' => ['call' => self::class.'::maintainers'],
            ],
            'swjMaintainer' => [
                'type' => 'SWJMaintainer',
                'args' => ['id' => ['type' => 'String', 'defaultValue' => 'current']] + $menuArgs,
                'metadata' => $custom + [
                    'label' => trans('SWJProjects - Maintainer'),
                    'fields' => ['id' => [
                        'type' => 'select', 'label' => trans('Maintainer'),
                        'options' => [
                            ['value' => 'current', 'text' => trans('From current URL')],
                            ['evaluate' => "yootheme.builder['com_swjprojects.maintainers']"],
                        ],
                    ]] + $menuFields,
                ],
                'extensions' => ['call' => self::class.'::maintainer'],
            ],
            'swjExtensionTypes' => [
                'type' => ['listOf' => 'SWJExtensionType'],
                'metadata' => $custom + ['label' => trans('SWJProjects - Extension Types')],
                'extensions' => ['call' => self::class.'::types'],
            ],
        ]];
    }

    public static function directory(): object
    {
        $site = Factory::getApplication();
        $menu = $site->getMenu()->getActive();
        $type = $site->getInput()->getString('swj_type', '');
        $invalid = ($type !== '' && !isset(ProjectFilters::types()[$type]))
            || ($site->getInput()->exists('swj_author') && !MaintainersHelper::find('current'));

        return (object) [
            'title' => $menu->title ?? null,
            'message' => $invalid ? Text::_('JGLOBAL_NO_MATCHING_RESULTS') : null,
            'link' => $menu ? Route::_('index.php?Itemid='.(int) $menu->id, false) : null,
        ];
    }

    public static function maintainers($root, array $args): array
    {
        $limit = max(0, (int) ($args['limit'] ?? 0));
        $items = array_slice(MaintainersHelper::all(), max(0, (int) ($args['offset'] ?? 0)), $limit ?: null);

        return array_map(static fn ($item) => MaintainersHelper::withLinks($item, $args), $items);
    }

    public static function maintainer($root, array $args): ?object
    {
        $item = MaintainersHelper::find($args['id'] ?? 'current');

        return $item ? MaintainersHelper::withLinks($item, $args) : null;
    }

    public static function types(): array
    {
        $menu = Factory::getApplication()->getMenu()->getActive();
        $types = ProjectFilters::types();
        $items = [];
        if ($menu && $types) {
            $items[] = (object) [
                'title' => Text::_('JALL'), 'type' => '', 'total' => array_sum(array_map('count', $types)),
                'link' => Route::_('index.php?Itemid='.(int) $menu->id, false),
            ];
        }
        foreach ($types as $type => $ids) {
            $items[] = (object) [
                'title' => ProjectFilters::label($type),
                'type' => $type,
                'total' => count($ids),
                'link' => $menu ? Route::_('index.php?Itemid='.(int) $menu->id.'&swj_type='.$type, false) : null,
            ];
        }

        return $items;
    }
}
