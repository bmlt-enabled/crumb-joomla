<?php

/**
 * @package         Crumb
 * @copyright   (C) 2026 bmlt-enabled. All rights reserved.
 * @license         GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\Service\Provider\HelperFactory;
use Joomla\CMS\Extension\Service\Provider\Module;
use Joomla\CMS\Extension\Service\Provider\ModuleDispatcherFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        // Joomla appends `\Site` to the module namespace itself, here and in the manifest.
        $container->registerServiceProvider(new ModuleDispatcherFactory('\\BmltEnabled\\Module\\Crumb'));
        $container->registerServiceProvider(new HelperFactory('\\BmltEnabled\\Module\\Crumb\\Site\\Helper'));
        $container->registerServiceProvider(new Module());
    }
};
