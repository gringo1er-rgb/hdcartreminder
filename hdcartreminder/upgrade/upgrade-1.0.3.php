<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade HDCartReminder to 1.0.3:
 *  - Register Back-Office menu link under Orders -> Relance panier
 *  - Initialize configurable accent color
 *
 * @param HDCartReminder $module
 */
function upgrade_module_1_0_3($module): bool
{
    if (!Configuration::get('HDCARTREMINDER_ACCENT_COLOR')) {
        Configuration::updateValue('HDCARTREMINDER_ACCENT_COLOR', '#adc813');
    }

    return $module->installAdminTab();
}
