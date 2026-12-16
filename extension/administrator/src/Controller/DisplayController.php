<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator\Controller;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Toolbar\ToolbarHelper;
use OhDear\Component\OhDear\Administrator\Dashboard;
use OhDear\Component\OhDear\Administrator\Settings;
use OhDear\Component\OhDear\Administrator\View;

defined('_JEXEC') or exit;

/**
 * The Oh Dear page in the Joomla administrator. Joomla's dispatcher has already checked that the user may manage
 * the component.
 */
class DisplayController extends BaseController
{
    protected $default_view = 'dashboard';

    /**
     * @param  bool  $cachable
     * @param  array<string, mixed>  $urlparams
     */
    public function display($cachable = false, $urlparams = [])
    {
        $dashboard = $this->dashboard();
        $dashboard->handleRequest();

        $assets = $this->app->getDocument()->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_ohdear');
        $assets->useStyle('com_ohdear.admin')->useScript('com_ohdear.admin');

        ToolbarHelper::title('Oh Dear', 'heartbeat');

        $dashboard->render();

        return $this;
    }

    /**
     * The check pages poll this to learn when a check finished a new run.
     */
    public function status(): void
    {
        if (! Session::checkToken('get')) {
            $this->json(403, ['success' => false]);
        }

        $input = $this->input;
        $result = $this->dashboard()->checkStatus(
            abs((int) $input->get->getInt('check_id', 0)),
            (string) $input->get->getString('ended_at', ''),
        );

        $this->json($result['status'], $result['body']);
    }

    private function dashboard(): Dashboard
    {
        return new Dashboard(new View(JPATH_ADMINISTRATOR.'/components/com_ohdear/templates'), new Settings());
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function json(int $status, array $body): void
    {
        $this->app->setHeader('status', (string) $status, true);
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        echo json_encode($body);
        $this->app->close();
    }
}
