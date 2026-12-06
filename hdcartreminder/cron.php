<?php
/**
 * CLI / Direct CRON runner for HDCartReminder.
 *
 * Usage (CLI):
 *   php /path/to/modules/hdcartreminder/cron.php --token=YOUR_SECRET_TOKEN [--dry-run] [--id-shop=1]
 *
 * Usage (HTTP fallback):
 *   https://<your-shop>/modules/hdcartreminder/cron.php?token=YOUR_SECRET_TOKEN[&dry_run=1]
 */

$isCli = (PHP_SAPI === 'cli');
$token = '';
$dryRun = false;
$idShop = 0;

if ($isCli) {
    $opts = getopt('', ['token:', 'dry-run', 'id-shop::']);
    $token = isset($opts['token']) ? trim((string) $opts['token']) : '';
    $dryRun = isset($opts['dry-run']);
    $idShop = isset($opts['id-shop']) ? (int) $opts['id-shop'] : 0;
} else {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $token = isset($_GET['token']) ? trim((string) $_GET['token']) : '';
    $dryRun = isset($_GET['dry_run']) && (int) $_GET['dry_run'] === 1;
    $idShop = isset($_GET['id_shop']) ? (int) $_GET['id_shop'] : 0;
}

$rootDir = dirname(__DIR__, 2);
if (!is_file($rootDir . '/config/config.inc.php')) {
    $err = ['ok' => false, 'error' => 'PrestaShop bootstrap not found.'];
    if (!$isCli) {
        http_response_code(500);
    }
    echo json_encode($err) . PHP_EOL;
    exit(1);
}

require_once $rootDir . '/config/config.inc.php';
require_once $rootDir . '/init.php';

if ($idShop > 0) {
    $shop = new Shop($idShop);
    if (Validate::isLoadedObject($shop)) {
        Context::getContext()->shop = $shop;
        Shop::setContext(Shop::CONTEXT_SHOP, (int) $shop->id);
    }
} elseif (!isset(Context::getContext()->shop) || !Validate::isLoadedObject(Context::getContext()->shop)) {
    $defaultShopId = (int) Configuration::get('PS_SHOP_DEFAULT') ?: 1;
    Context::getContext()->shop = new Shop($defaultShopId);
    Shop::setContext(Shop::CONTEXT_SHOP, $defaultShopId);
}

/** @var HDCartReminder|false $module */
$module = Module::getInstanceByName('hdcartreminder');
if (!$module instanceof HDCartReminder || !Module::isInstalled('hdcartreminder') || !Module::isEnabled('hdcartreminder')) {
    $err = ['ok' => false, 'error' => 'Module hdcartreminder is not active.'];
    if (!$isCli) {
        http_response_code(503);
    }
    echo json_encode($err) . PHP_EOL;
    exit(1);
}

if (!$module->verifyCronToken($token)) {
    $err = ['ok' => false, 'error' => 'invalid_token'];
    if (!$isCli) {
        http_response_code(403);
    }
    echo json_encode($err) . PHP_EOL;
    exit(1);
}

try {
    $result = $module->runCronReminders($dryRun, $dryRun);
    echo json_encode($result, JSON_UNESCAPED_UNICODE | ($isCli ? JSON_PRETTY_PRINT : 0)) . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    $err = ['ok' => false, 'error' => $e->getMessage()];
    if (!$isCli) {
        http_response_code(500);
    }
    echo json_encode($err, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit(1);
}
