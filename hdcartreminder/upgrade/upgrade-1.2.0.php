<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade HDCartReminder to 1.2.0:
 *  - Enable anti-duplicate and anti-harassment protections by default
 *    (exclude post-cart orders, deduplicate by customer, 7-day customer cooldown)
 *
 * @param HDCartReminder $module
 */
function upgrade_module_1_2_0($module): bool
{
    if (Configuration::get('HDCARTREMINDER_COOLDOWN_DAYS') === false) {
        Configuration::updateValue('HDCARTREMINDER_COOLDOWN_DAYS', '7');
    }
    if (Configuration::get('HDCARTREMINDER_EXCLUDE_ORDERED') === false) {
        Configuration::updateValue('HDCARTREMINDER_EXCLUDE_ORDERED', '1');
    }
    if (Configuration::get('HDCARTREMINDER_DEDUP_CUSTOMER') === false) {
        Configuration::updateValue('HDCARTREMINDER_DEDUP_CUSTOMER', '1');
    }

    $module->syncAllActiveLanguageTemplates();
    $module->ensureDefaultLangConfigs();

    return true;
}
