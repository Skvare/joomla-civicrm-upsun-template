<?php

/**
 * @package     Skvare.Plugin
 * @subpackage  System.SkvareUptime
 *
 * @copyright   (C) 2026 Skvare LLC <https://skvare.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Skvare\Plugin\System\SkvareUptime\Extension\SkvareUptime;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            function (Container $container) {
                $plugin = new SkvareUptime(
                    (array) PluginHelper::getPlugin('system', 'skvareuptime'),
                    Factory::getApplication()
                );

                return $plugin;
            }
        );
    }
};
