<?php

namespace Joomla\Plugin\System\YooSWJProjects\Extension;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Helper\CatalogLanguage;
use YOOtheme\Application;

class Plugin extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterInitialise' => 'loadYooThemeIntegration',
        ];
    }

    public function loadYooThemeIntegration(): void
    {
        if (!class_exists(Application::class, false)) {
            return;
        }

        $joomla = $this->getApplication();
        // The Customizer and item picker also run in Joomla's administrator client.
        // Leave the component's own administrator screens alone.
        if ($joomla->isClient('site') || ($joomla->isClient('administrator')
            && $joomla->getInput()->getCmd('option') !== 'com_swjprojects')) {
            CatalogLanguage::initialize($joomla, (string) $this->params->get('catalog_language', ''));
        }

        Application::getInstance()
            ->load(JPATH_PLUGINS.'/system/yooswjprojects/src/bootstrap.php');
    }
}
