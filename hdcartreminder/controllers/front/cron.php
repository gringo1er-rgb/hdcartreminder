<?php
/**
 * Front CRON endpoint for HDCartReminder automated abandoned cart reminders.
 *
 * URL: https://<your-shop>/module/hdcartreminder/cron?token=<CRON_TOKEN>[&dry_run=1]
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class HdcartreminderCronModuleFrontController extends ModuleFrontController
{
    public $ssl = true;
    public $ajax = true;

    public function initContent()
    {
        parent::initContent();

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $token = trim((string) Tools::getValue('token', ''));
        if (!$this->module instanceof HDCartReminder || !$this->module->verifyCronToken($token)) {
            http_response_code(403);
            echo json_encode([
                'ok' => false,
                'error' => 'invalid_token',
            ]);
            exit;
        }

        $dryRun = (int) Tools::getValue('dry_run', 0) === 1;
        $ignoreWindow = $dryRun || ((int) Tools::getValue('ignore_window', 0) === 1);

        try {
            $result = $this->module->runCronReminders($dryRun, $ignoreWindow);
            http_response_code(200);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'error' => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
}
