<?php

\defined('_JEXEC') || exit;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use Joomla\Plugin\System\YooSWJProjects\Extension\Plugin;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            static function (Container $container) {
                $plugin = PluginHelper::getPlugin('system', 'yooswjprojects');
                $subject = $container->get(DispatcherInterface::class);

                $plugin = new Plugin($subject, (array) $plugin);
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            },
        );
    }
};
