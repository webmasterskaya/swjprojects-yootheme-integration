<?php

/** CLI regression check for the Russian Joomla administrator and the installed YOOtheme editor. */

use Joomla\CMS\Application\AdministratorApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\Session\SessionInterface;

use function YOOtheme\app;

use YOOtheme\Builder\Source;
use YOOtheme\Event;
use YOOtheme\Metadata;
use YOOtheme\Theme\Joomla\ThemeLoader;

PHP_SAPI === 'cli' || exit;

function verifyEditor(bool $ok, string $where): void
{
    if (!$ok) {
        throw new RuntimeException("Localization check failed at $where");
    }
}

function checkRussian(string $label, string $path): void
{
    verifyEditor((bool) preg_match('/[А-Яа-яЁё]/u', strip_tags($label)), $path);
}

// Check display text, not technical field names, expressions, filter codes or user content.
function checkMetadata(array $data, string $path): void
{
    foreach ($data as $key => $value) {
        if (is_array($value)) {
            if ($key === 'options' && !array_is_list($value)) {
                foreach (array_keys($value) as $label) {
                    checkRussian($label, "$path.options");
                }
            }
            checkMetadata($value, "$path.$key");
        } elseif (in_array($key, ['label', 'description', 'group', 'text'], true) || str_ends_with($path, '.labels')) {
            checkRussian((string) $value, "$path.$key");
        }
    }
}

// Read only the requested data. The rest of the Customizer configuration is private.
function editorData(string $name): array
{
    $script = app(Metadata::class)->get("script:$name")->value;
    $start = strpos($script, ' = {');
    verifyEditor($start !== false, $name);

    return json_decode(rtrim(substr($script, $start + 3), ';'), true, 512, JSON_THROW_ON_ERROR);
}

define('_JEXEC', 1);
chdir('administrator');
define('JPATH_BASE', getcwd());
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/administrator/index.php';
$_SERVER['SERVER_PORT'] = 80;
require JPATH_BASE.'/includes/defines.php';
require JPATH_BASE.'/includes/framework.php';

$container = Factory::getContainer();
$container->alias('session', 'session.web.administrator')->alias(SessionInterface::class, 'session.web.administrator');
$joomla = Factory::$application = $container->get(AdministratorApplication::class);
$joomla->getInput()->set('option', 'com_templates');
$joomla->getInput()->set('view', 'style');
$joomla->createExtensionNamespaceMap();
(new ReflectionMethod($joomla, 'initialiseApp'))->invoke($joomla);
$joomla->loadDocument();

ThemeLoader::initTheme();
Event::emit('customizer.init');
verifyEditor($joomla->getLanguage()->getTag() === 'ru-RU', 'administrator');
foreach (['administrator', 'site'] as $client) {
    verifyEditor(ComponentHelper::getParams('com_languages')->get($client) === 'ru-RU', $client);
}

$builder = editorData('builder-data');
$locale = editorData('config')['locales']['ru_RU'] ?? [];
verifyEditor((bool) app(Metadata::class)->get('script:customizer.swjprojects-projects-picker'), 'picker');
foreach (['Select Project', 'Search…', 'Loading…', 'No projects found.', 'Load more', 'Cancel'] as $key) {
    checkRussian($locale[$key] ?? '', "picker.$key");
}

$templates = array_filter($builder['templates'], static fn ($key) => str_starts_with($key, 'com_swjprojects.'), ARRAY_FILTER_USE_KEY);
verifyEditor(count($templates) === 7, 'template types');
checkMetadata($templates, 'templates');
foreach ($templates as $name => $template) {
    foreach ($template['fieldset']['default']['fields'] as $key => $field) {
        checkRussian($field['label'] ?? '', "$name.$key");
    }
}
foreach (['projects', 'maintainers', 'categories', 'types'] as $list) {
    $options = $builder["com_swjprojects.$list"] ?? [];
    verifyEditor((bool) $options, $list);
    foreach ($options as $option) {
        $text = trim($option['text'] ?? '');
        verifyEditor($text !== '' && !preg_match('/^(com|mod|plg|pkg)_/', $text), "$list.text");
        if ($list !== 'projects') {
            checkRussian($text, "$list.text");
        }
    }
}

$schema = app(Source::class)->queryIntrospection()->toArray();
verifyEditor(empty($schema['errors']), 'schema');
$types = array_column($schema['data']['__schema']['types'], null, 'name');
$queries = array_filter($types['Query']['fields'], static fn ($field) => str_starts_with($field['metadata']['label'] ?? '', 'SWJProjects'));
verifyEditor(count($queries) === 21, 'sources');
foreach ($queries as $field) {
    checkMetadata($field['metadata'], $field['name']);
    foreach ($field['metadata']['fields'] ?? [] as $name => $control) {
        checkRussian($control['label'] ?? '', $field['name'].'.'.$name);
    }
}

$objects = array_filter($types, static fn ($type) => str_starts_with($type['metadata']['label'] ?? '', 'SWJProjects'));
verifyEditor(count($objects) === 12, 'object types');
$count = 0;
foreach ($objects as $name => $type) {
    checkMetadata($type['metadata'], $name);
    foreach ($type['fields'] as $field) {
        checkRussian($field['metadata']['label'] ?? '', $name.'.'.$field['name']);
        checkMetadata($field['metadata'], $name.'.'.$field['name']);
        ++$count;
    }
}
verifyEditor($count >= 99, 'object fields');
printf("OK ru-RU, %d sources, %d types, %d fields, %d templates and project picker\n",
    count($queries), count($objects), $count, count($templates));
