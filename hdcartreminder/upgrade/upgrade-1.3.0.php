<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade HDCartReminder to 1.3.0:
 *  - Add `source` column (manual / cron) to hdcartreminder_log
 *  - Initialize optional CRON automation defaults (disabled by default) and secret token
 *
 * @param HDCartReminder $module
 */
function upgrade_module_1_3_0($module): bool
{
    $module->ensureSchemaUpToDate();
    $module->ensureCronDefaults();

    return true;
}
