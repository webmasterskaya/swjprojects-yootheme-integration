<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Component\SWJProjects\Administrator\Helper\KeysHelper;
use Joomla\Component\SWJProjects\Site\Helper\RouteHelper;
use Joomla\Component\SWJProjects\Site\Model\UserkeysModel;

use function YOOtheme\app;

use YOOtheme\Config;

final class UserKeysHelper
{
    public static function view(): array
    {
        $site = Factory::getApplication();
        $user = $site->getIdentity();
        $site->allowCache(false);
        $site->setHeader('Cache-Control', 'private, no-store', true);
        $site->getDocument()->setMetadata('robots', 'noindex');
        $menu = $site->getMenu()->getActive();
        $title = ($menu->query['option'] ?? '') === 'com_swjprojects' && ($menu->query['view'] ?? '') === 'userkeys'
            ? $menu->title : Text::_('COM_SWJPROJECTS_USER_KEYS');

        $guest = $user->guest || !$user->id;
        $items = [];
        $pagination = null;
        if (!$guest && $site->isClient('site') && !app(Config::class)->get('app.isCustomizer')) {
            // HtmlView already consumed its model. A second getItems() on that instance
            // would pass hydrated project arrays to explode() in SWJProjects 2.8.
            $model = $site->bootComponent('com_swjprojects')->getMVCFactory()->createModel('Userkeys', 'Site');
            if ($model && (int) $model->getState('user.id') === (int) $user->id) {
                $items = self::ownedKeys($model, (int) $user->id);
                $pagination = $model->getPagination();
            }
        }

        $page = (object) [
            'title' => $title,
            'message' => $guest ? Text::_('COM_SWJPROJECTS_USER_KEYS_USER_NOT_LOGGED_IN_DESC')
                : ($items ? null : Text::_('JGLOBAL_NO_MATCHING_RESULTS')),
            'login' => $guest ? Text::_('JLOGIN') : null,
            'link' => $guest ? Route::_('index.php?option=com_users&view=login&return='
                .urlencode(base64_encode(Route::_(RouteHelper::getUserkeysRoute(), false))), false) : null,
        ];

        return [
            'type' => 'com_swjprojects.userkeys',
            'query' => ['lang' => strtolower($site->getLanguage()->getTag()), 'audience' => $guest ? 'guest' : 'member'],
            'params' => ['keysPage' => $page, 'userKeys' => $items, 'pagination' => $pagination],
        ];
    }

    private static function ownedKeys(UserkeysModel $model, int $userId): array
    {
        $items = [];
        $now = Factory::getDate()->toSql();
        foreach ($model->getItems() ?: [] as $row) {
            if ($userId > 0 && (int) $row->user === $userId && (int) $row->state === 1) {
                $items[] = self::projectKey($row, $now);
            }
        }

        return $items;
    }

    /** The raw key is never a selectable field. Only a signed-in owner receives the native controls. */
    private static function projectKey(object $row, string $now): object
    {
        $active = (!$row->limit || $row->limit_count > 0)
            && (empty($row->date_start) || $row->date_start <= $now)
            && (empty($row->date_end) || $row->date_end >= $now);
        $escape = static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $details = [];
        if ($row->domain) {
            $details[] = Text::_('COM_SWJPROJECTS_USER_KEYS_DOMAIN').' · '.$escape($row->domain);
        }
        foreach (['date_start', 'date_end'] as $field) {
            if ($row->$field && $row->$field !== '0000-00-00 00:00:00') {
                $details[] = Text::_('COM_SWJPROJECTS_USER_KEYS_'.strtoupper($field)).' · '
                    .HTMLHelper::_('date', $row->$field, 'DATE_FORMAT_LC4');
            }
        }
        if ($row->limit) {
            $details[] = Text::_('COM_SWJPROJECTS_USER_KEYS_KEY_LIMIT_COUNT').' · '.(int) $row->limit_count;
        }

        $actions = [];
        if ($active) {
            Text::script('COM_SWJPROJECTS_USER_KEYS_KEY_SUCCESSFULLY_COPYED');
            Text::script('COM_SWJPROJECTS_USER_KEYS_KEY_NOT_COPYED');
            $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
            if (!$wa->assetExists('script', 'com_swjprojects.userkeys.copykey')) {
                $wa->registerScript('com_swjprojects.userkeys.copykey', 'com_swjprojects/copy-userkey.js',
                    ['version' => 'auto', 'relative' => true], [], ['core']);
            }
            $wa->useScript('com_swjprojects.userkeys.copykey');
            $actions[] = '<button type="button" class="uk-button uk-button-default" data-key="'.$escape($row->key)
                .'">'.$escape(Text::_('JLIB_HTML_BATCH_COPY')).'</button>';
        }
        foreach ($row->projects ?: [] as $project) {
            $label = $escape($project->title);
            if ($project->id > 0) {
                $url = Route::_(RouteHelper::getProjectRoute($project->id, $project->catid), false);
                $label = '<a href="'.$escape($url).'">'.$label.'</a>';
                if ($active) {
                    $url = Route::_(RouteHelper::getDownloadRoute(null, null, $project->element, $row->key), false);
                    $label .= ' · <a rel="nofollow" href="'.$escape($url).'">'.$escape(Text::_('COM_SWJPROJECTS_DOWNLOAD')).'</a>';
                }
            }
            $actions[] = $label;
        }

        return (object) [
            'masked' => strlen($row->key) > 6 ? $escape(KeysHelper::maskKey($row->key)) : '*****',
            'status' => Text::_($active ? 'JENABLED' : 'JDISABLED'),
            'domain' => $escape($row->domain), 'date_start' => $row->date_start ?: null,
            'date_end' => $row->date_end ?: null, 'remaining' => $row->limit ? $row->limit_count : null,
            'details' => implode('<br>', array_merge($details, $actions)),
        ];
    }
}
