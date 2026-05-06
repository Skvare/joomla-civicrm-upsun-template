<?php

/**
 * @package     Skvare.Plugin
 * @subpackage  System.SkvareUptime
 *
 * @copyright   (C) 2026 Skvare LLC <https://skvare.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Skvare\Plugin\System\SkvareUptime\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Skvare Uptime Plugin
 *
 * Exposes GET /skvare-uptime for uptime monitoring.
 * Works even when Joomla is in offline/maintenance mode.
 *
 * Response: {"up": true, "maintenance_mode": true/false}
 *
 * @since  1.0.0
 */
final class SkvareUptime extends CMSPlugin implements SubscriberInterface
{
    /**
     * Returns an array of events this plugin subscribes to.
     *
     * Using onAfterInitialise so we intercept before Joomla's offline
     * check blocks access to the front-end.
     *
     * @return array
     * @since  1.0.0
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterInitialise' => 'onAfterInitialise',
        ];
    }

    /**
     * Intercepts requests to /skvare-uptime and returns a JSON uptime response.
     *
     * @param   Event  $event  The event object.
     *
     * @return  void
     * @since   1.0.0
     */
    public function onAfterInitialise(Event $event): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';

        // Strip query string for comparison.
        $path = strtok($uri, '?');

        if (rtrim($path, '/') !== '/skvare-uptime') {
            return;
        }

        $app             = Factory::getApplication();
        $maintenanceMode = (bool) $app->get('offline', false);

        $response = [
            'up'               => true,
            'maintenance_mode' => $maintenanceMode,
        ];

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');

        echo json_encode($response);

        $app->close();
    }
}
