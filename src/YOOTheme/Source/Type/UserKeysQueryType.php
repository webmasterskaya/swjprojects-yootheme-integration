<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;

final class UserKeysQueryType
{
    private const VIEW = 'com_swjprojects.userkeys';

    public static function config(): array
    {
        $page = ['view' => [self::VIEW], 'group' => trans('Page')];

        return ['fields' => [
            'swjKeysPage' => [
                'type' => 'SWJKeysPage',
                'metadata' => $page + ['label' => trans('SWJProjects - Keys Page')],
                'extensions' => ['call' => self::class.'::page'],
            ],
            'swjUserKeys' => [
                'type' => ['listOf' => 'SWJUserKey'],
                'metadata' => $page + ['label' => trans('SWJProjects - User Keys')],
                'extensions' => ['call' => self::class.'::keys'],
            ],
        ]];
    }

    public static function page($root): ?object
    {
        return ($root['template'] ?? '') === self::VIEW ? ($root['keysPage'] ?? null) : null;
    }

    public static function keys($root): array
    {
        return ($root['template'] ?? '') === self::VIEW ? ($root['userKeys'] ?? []) : [];
    }
}
