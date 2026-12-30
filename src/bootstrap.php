<?php

use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Controller\SourceController;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener\LoadBuilderConfig;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener\LoadCustomizerScript;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener\LoadSourceTypes;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener\MatchTemplate;
use YOOtheme\Application;
use YOOtheme\Builder\BuilderConfig;
use YOOtheme\Translator;

\defined('_JEXEC') || exit;

require_once __DIR__.'/YOOTheme/functions.php';

return [
    'events' => [
        'source.init' => [
            LoadSourceTypes::class => 'handle',
        ],
        'builder.template' => [
            MatchTemplate::class => 'handle',
        ],
        'customizer.init' => [
            LoadCustomizerScript::class => '@handle',
        ],
        BuilderConfig::class => [
            LoadBuilderConfig::class => '@handle',
        ],
    ],

    'extend' => [
        // Only the client-side project picker needs strings in the shared Vue dictionary.
        Translator::class => static function (Translator $translator, Application $app) {
            $locale = $app->config->get('locale.code');
            $file = JPATH_ROOT.'/media/plg_system_yooswjprojects/languages/picker/'.$locale.'.json';

            if (is_file($file)) {
                $translator->addResource($file);
            }
        },
    ],
    'routes' => [
        ['get', '/swjprojects/projects', [SourceController::class, 'projects']],
    ],
];
