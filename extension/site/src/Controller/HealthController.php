<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Site\Controller;

use Joomla\CMS\MVC\Controller\BaseController;
use OhDear\Component\OhDear\Administrator\HealthCheck;
use OhDear\Component\OhDear\Administrator\Settings;

defined('_JEXEC') or exit;

/**
 * The health endpoint Oh Dear's application health check reads:
 * /index.php?option=com_ohdear&task=health.show&format=json
 *
 * Oh Dear's servers call it without a Joomla login. HealthCheck::handleRequest() requires the secret saved in the
 * extension settings in the oh-dear-health-check-secret header, and refuses every request with a 401 while no
 * secret is saved.
 */
class HealthController extends BaseController
{
    public function show(): void
    {
        $givenSecret = (string) $this->input->server->get('HTTP_OH_DEAR_HEALTH_CHECK_SECRET', '', 'raw');
        $result = HealthCheck::withDefaultChecks(new Settings())->handleRequest($givenSecret !== '' ? $givenSecret : null);

        $this->app->setHeader('status', (string) $result['status'], true);
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        echo json_encode($result['body']);
        $this->app->close();
    }
}
