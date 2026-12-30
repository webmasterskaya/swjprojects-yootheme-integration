<?php

/**
 * CLI smoke test for the integration on a populated Joomla site.
 * Run from the site root with the plugin enabled and its templates installed.
 */

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Component\SWJProjects\Site\Model\UserkeysModel;
use Joomla\Database\DatabaseDriver;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Controller\SourceController;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\CategoriesHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\DocumentsHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\MaintainersHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectFilters;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\ProjectsHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\UserKeysHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\VersionsHelper;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\CustomCategoryQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\CustomProjectQueryType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\ProjectType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\VersionChangelogType;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Type\VersionType;
use Joomla\Session\SessionInterface;

use function YOOtheme\app;

use YOOtheme\Builder;
use YOOtheme\Builder\Templates\TemplateHelper;
use YOOtheme\Http\Request;
use YOOtheme\Http\Response;

PHP_SAPI === 'cli' || exit;

function checkDirectory(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

define('_JEXEC', 1);
define('JPATH_BASE', getcwd());
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SERVER_PORT'] = 80;
require JPATH_BASE.'/includes/defines.php';
require JPATH_BASE.'/includes/framework.php';

$container = Factory::getContainer();
$container->alias('session', 'session.web.site')->alias(SessionInterface::class, 'session.web.site');
$site = Factory::$application = $container->get(SiteApplication::class);
$site->createExtensionNamespaceMap();
$interfaceLocale = ComponentHelper::getParams('com_languages')->get('site');
(new ReflectionMethod($site, 'initialiseApp'))->invoke($site);
(new ReflectionMethod($site, 'route'))->invoke($site);
$site->bootComponent('com_swjprojects');
$site->loadDocument();
$site->getLanguage()->load('com_swjprojects', JPATH_SITE);

$all = ProjectsHelper::query(['limit' => 0]);
checkDirectory((bool) $all, 'No published projects in fixture');
checkDirectory($site->getLanguage()->getTag() === $interfaceLocale, 'Catalogue changed the interface locale');
checkDirectory(ComponentHelper::getParams('com_languages')->get('site') === $interfaceLocale, 'Locale was not restored');

$versions = VersionsHelper::query(['limit' => 0]);
$documents = DocumentsHelper::query(['limit' => 0]);
$categories = CategoriesHelper::query(['limit' => 0]);
foreach ([$all, $versions, $documents, $categories] as $set) {
    checkDirectory((bool) $set, 'Empty catalogue collection');
    foreach ($set as $entry) {
        checkDirectory(!empty($entry->title) && !empty($entry->link), 'Missing title or URL');
    }
}
foreach ($all as $project) {
    checkDirectory(!empty($project->introtext) && ProjectType::resolveCover($project), 'Missing project translation or cover');
}
foreach ($documents as $doc) {
    checkDirectory(!empty($doc->project_title) && !empty($doc->introtext), 'Missing document translation');
}
foreach ($versions as $version) {
    $tag = VersionType::resolveTag($version);
    checkDirectory(!empty($version->project_title) && !empty($version->changelog), 'Missing version translation');
    checkDirectory(VersionType::resolveTagLabel($version) === Text::_('COM_SWJPROJECTS_VERSION_TAG_'.strtoupper($tag)), 'Wrong version label');
    foreach (VersionType::resolveChangelog($version) as $entry) {
        $key = 'COM_SWJPROJECTS_VERSION_CHANGELOG_ITEM_TYPE_'.strtoupper($entry['type']);
        checkDirectory(VersionChangelogType::resolveTypeLabel($entry) === Text::_($key), 'Wrong changelog label');
    }
}

foreach (['paid', 'free'] as $type) {
    $expected = array_filter($all, static fn ($project) => $project->download_type === $type);
    $actual = ProjectsHelper::query(['download_type' => $type, 'limit' => 0]);
    checkDirectory(array_column($actual, 'id') === array_column($expected, 'id'), 'Download type mismatch');
}
foreach (ProjectFilters::types() as $type => $ids) {
    $actual = ProjectsHelper::query(['joomla_type' => $type, 'limit' => 0]);
    checkDirectory(count($actual) === count($ids), 'Extension type count mismatch');
    foreach ($actual as $project) {
        checkDirectory($project->joomla->get('type') === $type, 'Wrong extension type');
    }
}

$people = MaintainersHelper::all();
checkDirectory((bool) $people, 'No profiles in fixture');
foreach ($people as $person) {
    $filter = ['maintainer' => (string) $person->id];
    $actual = ProjectsHelper::query($filter + ['limit' => 0]);
    checkDirectory(count($actual) === $person->total, 'Maintainer count mismatch');
    foreach ($actual as $project) {
        checkDirectory((int) $project->maintainer_id === $person->id, 'Wrong maintainer');
    }
    $page = ProjectsHelper::query($filter + ['limit' => 2, 'offset' => 1]);
    checkDirectory(array_column($page, 'id') === array_slice(array_column($actual, 'id'), 1, 2), 'Wrong offset');
}
foreach (['maintainer', 'joomla_type', 'download_type'] as $field) {
    checkDirectory(!ProjectsHelper::query([$field => 'not-in-catalog']), 'Invalid filter exposed projects');
}

// Changing the SQL limit must not reorder equal sort keys or repeat rows on the next page.
foreach ([
    [ProjectsHelper::class, 'hits'],
    [VersionsHelper::class, 'downloads'],
    [DocumentsHelper::class, 'ordering'],
    [CategoriesHelper::class, 'title'],
] as [$helper, $order]) {
    $args = ['ordering' => $order, 'direction' => 'desc'];
    $rows = $helper::query($args + ['limit' => 0]);
    $complete = array_column($rows, 'id');
    if (in_array($order, ['hits', 'downloads'], true)) {
        for ($i = 1; $i < count($rows); ++$i) {
            $previous = $rows[$i - 1];
            $current = $rows[$i];
            $previousCount = (int) $previous->$order;
            $currentCount = (int) $current->$order;
            checkDirectory($previousCount > $currentCount
                || ($previousCount === $currentCount && $previous->id < $current->id), "Wrong tie break for $order");
        }
    }
    $paged = [];
    for ($start = 0; $start < count($complete); $start += 10) {
        $page = $helper::query($args + ['limit' => 10, 'offset' => $start]);
        $paged = array_merge($paged, array_column($page, 'id'));
    }
    checkDirectory($paged === $complete && count(array_unique($paged)) === count($complete), "Unstable pages for $order");
}

foreach (['invalid', '-1', $all[0]->id.'oops'] as $bad) {
    checkDirectory(!ProjectsHelper::query(['category' => $bad]), 'Invalid project category');
    checkDirectory(!VersionsHelper::query(['project' => $bad]), 'Invalid version project');
    checkDirectory(!DocumentsHelper::query(['project' => $bad]), 'Invalid document project');
    checkDirectory(!CategoriesHelper::query(['parent' => $bad]), 'Invalid category parent');
    checkDirectory(!CustomProjectQueryType::resolve([], ['id' => $bad]), 'Invalid project ID');
    checkDirectory(!CustomCategoryQueryType::resolve([], ['id' => $bad]), 'Invalid category ID');
}

$nested = ProjectType::resolveMaintainer($all[0]);
checkDirectory($nested && $nested->link && $nested->projects_link && $nested->link_title && $nested->projects_link_title,
    'Missing nested maintainer menus on the configured site');
foreach (['link', 'projects_link'] as $field) {
    parse_str(parse_url($nested->$field, PHP_URL_QUERY) ?? '', $params);
    checkDirectory((int) ($params['swj_author'] ?? 0) === $nested->id, 'Wrong maintainer in nested link');
}

// Exercise the selector endpoint, including LIKE metacharacters in a literal search.
$wildcard = '_'.substr($all[0]->element, 1);
foreach ([$all[0]->element, '%', $wildcard, 'no-such-project-for-picker-test'] as $search) {
    $request = (new Request('GET', '/swjprojects/projects'))->withQueryParams(['search' => $search]);
    $response = SourceController::projects($request, new Response(), app(DatabaseDriver::class));
    $matches = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR)['items'];
    $matchedIds = array_map('intval', array_column($matches, 'id'));
    if ($search === $all[0]->element) {
        checkDirectory(in_array((int) $all[0]->id, $matchedIds, true), 'Picker lost a matching element');
    } elseif ($search === $wildcard) {
        checkDirectory(!in_array((int) $all[0]->id, $matchedIds, true), 'Picker treated underscore as a wildcard');
    } else {
        checkDirectory(!$matches, 'Picker returned unrelated projects');
    }
}

// Exercise the installed YOOtheme templates without creating an account or inserting any keys.
$templates = app(TemplateHelper::class);
$guest = UserKeysHelper::view();
checkDirectory(!$guest['params']['userKeys'] && $guest['params']['keysPage']->link, 'Unexpected guest response');
checkDirectory(!empty($templates->match($guest)), 'Missing guest template');
$model = new class extends UserkeysModel {
    public array $rows = [];

    public function getItems()
    {
        return $this->rows;
    }
};

$sample = (object) [
    'user' => 9876543, 'state' => 1, 'date_start' => null, 'date_end' => null,
    'limit' => false, 'limit_count' => 0, 'key' => 'synthetic-placeholder',
    'domain' => 'site.test', 'projects' => [$all[0]],
];
$other = clone $sample;
++$other->user;
$expired = clone $sample;
$expired->date_end = '2000-01-01 00:00:00';
$limited = clone $sample;
$limited->limit = true;
$future = clone $sample;
$future->date_start = '2999-01-01 00:00:00';
$disabled = clone $sample;
$disabled->state = 0;
$model->rows = [$sample, $other, $expired, $limited, $future, $disabled];
$items = (new ReflectionMethod(UserKeysHelper::class, 'ownedKeys'))->invoke(null, $model, $sample->user);
checkDirectory(count($items) === 4, 'Ownership or state filter failed');
foreach ($items as $index => $item) {
    checkDirectory(!str_contains($item->masked, $sample->key), 'Unmasked key');
    checkDirectory(str_contains($item->details, 'data-key=') === ($index === 0), 'Unexpected copy action');
    checkDirectory(str_contains($item->details, 'download_key=') === ($index === 0), 'Unexpected download action');
}

$guest['query']['audience'] = 'member';
$template = $templates->match($guest);
checkDirectory(!empty($template), 'Missing member template');
foreach ([$items, []] as $set) {
    $html = app(Builder::class)->render(json_encode($template['layout'], JSON_THROW_ON_ERROR), [
        'template' => $template['type'], 'prefix' => 'template-'.$template['id'],
        'keysPage' => (object) ['title' => 'Test'], 'userKeys' => $set, 'pagination' => null,
    ]);
    checkDirectory(substr_count($html, 'site.test') === count($set), 'Unexpected key card count');
    checkDirectory(substr_count($html, 'data-key=') === (int) (bool) $set, 'Unexpected rendered controls');
}

printf("OK, %s, %d projects, %d maintainers, %d versions, %d documents, %d categories, guest and member templates\n",
    $interfaceLocale, count($all), count($people), count($versions), count($documents), count($categories));
