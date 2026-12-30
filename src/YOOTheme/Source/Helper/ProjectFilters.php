<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper;

use Joomla\Database\DatabaseDriver;

use function Joomla\Plugin\System\YooSWJProjects\YOOTheme\trans;
use function YOOtheme\app;

final class ProjectFilters
{
    /** Decode the component's Registry JSON without depending on database-specific JSON functions. */
    public static function types(): array
    {
        $db = app(DatabaseDriver::class);
        $query = CatalogQuery::projects($db)->select(['p.id', 'p.joomla'])->where('p.visible = 1');
        $types = [];
        foreach ($db->setQuery($query)->loadObjectList() as $item) {
            $type = json_decode((string) $item->joomla, true)['type'] ?? '';
            if (is_string($type) && preg_match('/^[a-z][a-z0-9_-]*$/D', $type)) {
                $types[$type][] = (int) $item->id;
            }
        }
        ksort($types);

        return $types;
    }

    public static function label(string $type): string
    {
        return trans(ucfirst($type));
    }

    public static function fields(bool $assignment): array
    {
        $any = [['value' => '', 'text' => trans('All')]];
        $current = $assignment ? [] : [['value' => 'current', 'text' => trans('From current URL')]];
        $select = static fn ($label, $options) => [
            'type' => 'select', 'label' => trans($label), 'options' => array_merge($any, $options),
        ];

        return [
            'maintainer' => $select('Maintainer', [
                ...$current, ['evaluate' => "yootheme.builder['com_swjprojects.maintainers']"],
            ]),
            'download_type' => $select('Download Type', [
                ['value' => 'free', 'text' => trans('Free')],
                ['value' => 'paid', 'text' => trans('Paid')],
            ]),
            'joomla_type' => $select('Joomla Extension Type', [
                ...$current, ['evaluate' => "yootheme.builder['com_swjprojects.types']"],
            ]),
        ];
    }

    /** Re-read the owner because version/document models only include a partial project. */
    public static function assignment(int $id): array
    {
        $db = app(DatabaseDriver::class);
        $query = CatalogQuery::projects($db)
            ->select(['p.download_type', 'p.joomla', 'p.maintainer_id'])
            ->where('p.id = '.$id);
        $owner = $db->setQuery($query)->loadObject();

        return [
            'project_id' => (string) $id,
            'download_type' => $owner->download_type ?? '',
            'joomla_type' => json_decode($owner->joomla ?? '', true)['type'] ?? '',
            'maintainer' => (string) ($owner->maintainer_id ?? ''),
        ];
    }
}
