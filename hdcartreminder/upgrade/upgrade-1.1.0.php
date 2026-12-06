<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade HDCartReminder to 1.1.0:
 *  - Sync language-agnostic mail templates for all active shop languages
 *  - Ensure default greeting and CTA labels exist for every active language
 *
 * @param HDCartReminder $module
 */
function upgrade_module_1_1_0($module): bool
{
    $module->syncAllActiveLanguageTemplates();
    $module->ensureDefaultLangConfigs();

    return true;
}
