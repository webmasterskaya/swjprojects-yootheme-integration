<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\Component\SWJProjects\Administrator\Helper\TranslationHelper;
use Joomla\Component\SWJProjects\Site\Helper\MaintainerHelper;
use Joomla\Database\DatabaseDriver;

use function YOOtheme\app;

final class MaintainersHelper
{
    /** Published profiles with at least one visible project, indexed by maintainer ID. */
    public static function all(): array
    {
        static $profiles = [];

        $site = Factory::getApplication();
        $site->bootComponent('com_swjprojects');
        if (!class_exists(MaintainerHelper::class)) {
            return [];
        }

        $current = TranslationHelper::getCurrent() ?? TranslationHelper::getDefault();
        $default = TranslationHelper::getDefault();
        $key = $current.':'.$site->getIdentity()->id;
        if (isset($profiles[$key])) {
            return $profiles[$key];
        }

        $db = app(DatabaseDriver::class);
        $query = CatalogQuery::projects($db)
            ->select(['m.id', 'm.alias', 'm.website', 'm.image', 'm.links', 't.title', 'd.title AS fallback', 'COUNT(*) AS total'])
            ->innerJoin('#__swjprojects_maintainers AS m', 'p.maintainer_id = m.id')
            ->where('p.visible = 1')
            ->group(['m.id', 'm.alias', 'm.website', 'm.image', 'm.links', 't.title', 'd.title'])
            ->leftJoin('#__swjprojects_translate_maintainers AS t', 't.id = m.id AND t.language = :current')
            ->leftJoin('#__swjprojects_translate_maintainers AS d', 'd.id = m.id AND d.language = :defaultLang')
            ->bind(':current', $current)
            ->bind(':defaultLang', $default)
            ->where('m.state = 1')
            ->order('m.id ASC');

        $items = [];
        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $item = MaintainerHelper::buildProjection((int) $row->id, $row->alias, (string) $row->title,
                (string) $row->website, (string) $row->image, $row->links, (string) $row->fallback);
            if ($item) {
                $item->total = (int) $row->total;
                $item->website = preg_match('~^https?://~i', $item->website) ? $item->website : null;
                $items[$item->id] = $item;
            }
        }

        return $profiles[$key] = $items;
    }

    public static function find(string $id): ?object
    {
        $items = self::all();
        if ($id === 'current') {
            $id = Factory::getApplication()->getInput()->getString('swj_author', (string) array_key_first($items));
        }

        return $items[$id] ?? null;
    }

    public static function withLinks(object $item, array $args): object
    {
        // Nested project.maintainer has no menu arguments. Use this site's plugin settings.
        static $defaults;
        $defaults ??= json_decode(PluginHelper::getPlugin('system', 'yooswjprojects')->params ?? '{}', true) ?: [];
        $menus = Factory::getApplication()->getMenu();
        $profile = clone $item;
        foreach (['profile_menu' => 'link', 'projects_menu' => 'projects_link'] as $arg => $field) {
            $id = (int) (($args[$arg] ?? 0) ?: ($defaults[$arg] ?? 0));
            $menu = $id > 0 && $menus->authorise($id) ? $menus->getItem($id) : null;
            $profile->{$field.'_title'} = $menu->title ?? null;
            $profile->$field = $menu
                ? Route::_('index.php?Itemid='.$id.'&swj_author='.$item->id, false) : null;
        }

        return $profile;
    }
}
