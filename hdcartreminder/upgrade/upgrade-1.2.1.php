<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade HDCartReminder to 1.2.1:
 *  - Initialize customizable per-language voucher texts without overwriting existing settings
 *
 * @param HDCartReminder $module
 */
function upgrade_module_1_2_1($module): bool
{
    $module->ensureDefaultLangConfigs();

    return true;
}
