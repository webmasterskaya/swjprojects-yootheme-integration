<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\Database\DatabaseDriver;

use function YOOtheme\app;

class UsersHelper
{
    public static function getAuthorsList(): array
    {
        /** @var DatabaseDriver $db */
        $db = app(DatabaseDriver::class);

        return $db->setQuery(
            $db->createQuery()
                ->select(['DISTINCT(m.user_id) AS value', 'u.name AS text'])
                ->from('#__usergroups AS ug1')
                ->innerJoin('#__usergroups AS ug2', 'ug2.lft >= ug1.lft AND ug1.rgt >= ug2.rgt')
                ->innerJoin('#__user_usergroup_map AS m', 'ug2.id = m.group_id')
                ->innerJoin('#__users AS u', 'u.id = m.user_id')
                ->whereIn(
                    'ug1.id',
                    array_filter(
                        array_map(static fn ($group) => $group->id, UserGroupsHelper::getInstance()->getAll()),
                        static fn ($id) => Access::checkGroup($id, 'core.create', 'com_swjprojects')
                            || Access::checkGroup($id, 'core.admin'),
                    ),
                )
        )->loadObjectList() ?: [];
    }
}
