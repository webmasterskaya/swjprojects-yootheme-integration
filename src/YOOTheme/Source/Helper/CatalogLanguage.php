<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Multilanguage;
use Joomla\Component\SWJProjects\Administrator\Helper\TranslationHelper;

/** Keep the catalogue's storage locale separate from the site and Builder interface languages. */
final class CatalogLanguage
{
    public static function initialize(CMSApplication $joomla, string $locale): void
    {
        if ($locale === '' || Multilanguage::isEnabled() || !ComponentHelper::isEnabled('com_swjprojects')) {
            return;
        }

        $params = ComponentHelper::getParams('com_languages');
        $default = $params->get('site', 'en-GB');
        $language = $joomla->getLanguage();

        if (($default === $locale && $language->getTag() === $locale) || !LanguageHelper::exists($locale, JPATH_SITE)) {
            return;
        }

        // SWJProjects 2.8 caches the language pair on the first getTranslations() call.
        // Scope both inputs to that call only. Never persist either setting or change the session.
        $joomla->bootComponent('com_swjprojects');
        $catalog = new Language($locale);
        try {
            $params->set('site', $locale);
            $joomla->loadLanguage($catalog);
            TranslationHelper::getTranslations();
        } finally {
            $joomla->loadLanguage($language);
            $params->set('site', $default);
        }
    }
}
