<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use YOOtheme\Translation\Translator;

\defined('_JEXEC') || exit;

/**
 * Schema requests may run before the Customizer loads its dictionary. Keep keys such as
 * "Custom" and "Cover" private to SWJProjects so the theme cannot overwrite them, or vice versa.
 */
function trans(string $id): string
{
    static $translators = [];

    $app = Factory::getApplication();
    $tag = $app->isClient('api')
        ? ComponentHelper::getParams('com_languages')->get('administrator', 'en-GB')
        : $app->getLanguage()->getTag();
    $locale = str_replace('-', '_', $tag);

    if (!isset($translators[$locale])) {
        $translator = new Translator();
        $translator->setLocale($locale);
        $translator->addResource(JPATH_ROOT.'/media/plg_system_yooswjprojects/languages/'.$locale.'.json');
        $translators[$locale] = $translator;
    }

    $label = $translators[$locale]->trans($id);

    return $label === $id ? \YOOtheme\trans($id) : $label;
}
