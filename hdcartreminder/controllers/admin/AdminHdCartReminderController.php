<?php
/**
 * Admin shortcut controller under Orders -> Relance panier.
 * Redirects cleanly to the HDCartReminder module configuration screen.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminHdCartReminderController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
    }

    public function initContent()
    {
        $adminBase = $this->context->link->getAdminLink('AdminModules', true);
        $sep = (strpos($adminBase, '?') === false) ? '?' : '&';
        $url = $adminBase
            . $sep . 'configure=hdcartreminder'
            . '&tab_module=emailing'
            . '&module_name=hdcartreminder';

        Tools::redirectAdmin($url);
    }
}
