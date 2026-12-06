<?php
/**
 * HDCartReminder — Relance Panier Manuelle — PrestaShop 1.7.7+ / 8.x / 9.x
 *
 * Manual abandoned cart reminder module (single or batch send), dynamically multilingual
 * across all active store languages, no discount by default, optional per-send personal
 * voucher on explicit choice only.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class HDCartReminder extends Module
{
    private const TABLE_LOG = 'hdcartreminder_log';
    private const TABLE_OPTOUT = 'hdcartreminder_optout';

    private const CFG_SECRET = 'HDCARTREMINDER_SECRET';
    private const CFG_VOUCHER_PREFIX = 'HDCARTREMINDER_VOUCHER_PREFIX';
    private const CFG_VOUCHER_TYPE = 'HDCARTREMINDER_VOUCHER_TYPE';
    private const CFG_VOUCHER_VALUE = 'HDCARTREMINDER_VOUCHER_VALUE';
    private const CFG_VOUCHER_DAYS = 'HDCARTREMINDER_VOUCHER_DAYS';
    private const CFG_VOUCHER_MIN = 'HDCARTREMINDER_VOUCHER_MIN';
    private const CFG_SUBJECT = 'HDCARTREMINDER_SUBJECT';
    private const CFG_GREETING = 'HDCARTREMINDER_GREETING';
    private const CFG_INTRO = 'HDCARTREMINDER_INTRO';
    private const CFG_CTA_LABEL = 'HDCARTREMINDER_CTA_LABEL';
    private const CFG_SIGNATURE = 'HDCARTREMINDER_SIGNATURE';
    private const CFG_VOUCHER_TITLE = 'HDCARTREMINDER_VOUCHER_TITLE';
    private const CFG_VOUCHER_NOTE = 'HDCARTREMINDER_VOUCHER_NOTE';
    private const CFG_ACCENT_COLOR = 'HDCARTREMINDER_ACCENT_COLOR';
    private const CFG_COOLDOWN_DAYS = 'HDCARTREMINDER_COOLDOWN_DAYS';
    private const CFG_EXCLUDE_ORDERED = 'HDCARTREMINDER_EXCLUDE_ORDERED';
    private const CFG_DEDUP_CUSTOMER = 'HDCARTREMINDER_DEDUP_CUSTOMER';
    private const CFG_CRON_ENABLED = 'HDCARTREMINDER_CRON_ENABLED';
    private const CFG_CRON_TOKEN = 'HDCARTREMINDER_CRON_TOKEN';
    private const CFG_CRON_MIN_HOURS = 'HDCARTREMINDER_CRON_MIN_HOURS';
    private const CFG_CRON_MAX_DAYS = 'HDCARTREMINDER_CRON_MAX_DAYS';
    private const CFG_CRON_MIN_AMOUNT = 'HDCARTREMINDER_CRON_MIN_AMOUNT';
    private const CFG_CRON_MAX_PER_RUN = 'HDCARTREMINDER_CRON_MAX_PER_RUN';
    private const CFG_CRON_HOUR_START = 'HDCARTREMINDER_CRON_HOUR_START';
    private const CFG_CRON_HOUR_END = 'HDCARTREMINDER_CRON_HOUR_END';
    private const CFG_CRON_INCLUDE_VOUCHER = 'HDCARTREMINDER_CRON_INCLUDE_VOUCHER';
    private const CFG_CRON_ONLY_NEWSLETTER = 'HDCARTREMINDER_CRON_ONLY_NEWSLETTER';
    private const CFG_CRON_LAST_RUN = 'HDCARTREMINDER_CRON_LAST_RUN';
    private const ADMIN_TAB_CLASS = 'AdminHdCartReminder';

    public function __construct()
    {
        $this->name = 'hdcartreminder';
        $this->tab = 'emailing';
        $this->version = '1.3.0';
        $this->author = 'Hervé D';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7.7.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = 'HDCartReminder — Relance Panier (Manuelle & Auto CRON)';
        $this->description = 'Relance des paniers abandonnés manuelle (unitaire ou par lot) et automatique optionnelle via tâche CRON, multilingue dynamique, anti-doublons & anti-harcèlement, sans remise par défaut et avec option bon de réduction au choix.';
        $this->confirmUninstall = 'Voulez-vous vraiment désinstaller ce module ? L\'historique des relances sera supprimé.';
    }

    /**
     * @return bool
     */
    public function install()
    {
        if (!parent::install()) {
            return false;
        }

        if (!$this->createTables()) {
            return false;
        }

        if (!Configuration::get(self::CFG_SECRET)) {
            Configuration::updateValue(self::CFG_SECRET, bin2hex(random_bytes(32)));
        }

        Configuration::updateValue(self::CFG_VOUCHER_PREFIX, 'HD-');
        Configuration::updateValue(self::CFG_VOUCHER_TYPE, 'percent');
        Configuration::updateValue(self::CFG_VOUCHER_VALUE, '10');
        Configuration::updateValue(self::CFG_VOUCHER_DAYS, '7');
        Configuration::updateValue(self::CFG_VOUCHER_MIN, '0');
        Configuration::updateValue(self::CFG_ACCENT_COLOR, '#adc813');
        Configuration::updateValue(self::CFG_COOLDOWN_DAYS, '7');
        Configuration::updateValue(self::CFG_EXCLUDE_ORDERED, '1');
        Configuration::updateValue(self::CFG_DEDUP_CUSTOMER, '1');

        $this->ensureCronDefaults();
        $this->syncAllActiveLanguageTemplates();
        $this->ensureDefaultLangConfigs();
        $this->installAdminTab();

        return true;
    }

    /**
     * @return bool
     */
    public function uninstall()
    {
        $this->uninstallAdminTab();

        $db = Db::getInstance();
        $db->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE_LOG . '`');
        $db->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE_OPTOUT . '`');

        $keys = [
            self::CFG_SECRET,
            self::CFG_VOUCHER_PREFIX,
            self::CFG_VOUCHER_TYPE,
            self::CFG_VOUCHER_VALUE,
            self::CFG_VOUCHER_DAYS,
            self::CFG_VOUCHER_MIN,
            self::CFG_SUBJECT,
            self::CFG_GREETING,
            self::CFG_INTRO,
            self::CFG_CTA_LABEL,
            self::CFG_SIGNATURE,
            self::CFG_VOUCHER_TITLE,
            self::CFG_VOUCHER_NOTE,
            self::CFG_ACCENT_COLOR,
            self::CFG_COOLDOWN_DAYS,
            self::CFG_EXCLUDE_ORDERED,
            self::CFG_DEDUP_CUSTOMER,
            self::CFG_CRON_ENABLED,
            self::CFG_CRON_TOKEN,
            self::CFG_CRON_MIN_HOURS,
            self::CFG_CRON_MAX_DAYS,
            self::CFG_CRON_MIN_AMOUNT,
            self::CFG_CRON_MAX_PER_RUN,
            self::CFG_CRON_HOUR_START,
            self::CFG_CRON_HOUR_END,
            self::CFG_CRON_INCLUDE_VOUCHER,
            self::CFG_CRON_ONLY_NEWSLETTER,
            self::CFG_CRON_LAST_RUN,
        ];
        foreach ($keys as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    public function installAdminTab(): bool
    {
        $existingId = (int) Tab::getIdFromClassName(self::ADMIN_TAB_CLASS);
        if ($existingId > 0) {
            $tab = new Tab($existingId);
            $tab->active = 1;
            $tab->save();
            return true;
        }

        $parentId = (int) Tab::getIdFromClassName('AdminParentOrders');
        if ($parentId <= 0) {
            $parentId = 0;
        }

        $tab = new Tab();
        $tab->active = 1;
        $tab->class_name = self::ADMIN_TAB_CLASS;
        $tab->id_parent = $parentId;
        $tab->module = $this->name;
        $tab->name = [];
        foreach (Language::getLanguages(false) as $lang) {
            $iso = strtolower((string) $lang['iso_code']);
            $pack = $this->getLocalePack($iso);
            $tab->name[(int) $lang['id_lang']] = $pack['tab_name'];
        }

        return (bool) $tab->add();
    }

    public function uninstallAdminTab(): bool
    {
        $idTab = (int) Tab::getIdFromClassName(self::ADMIN_TAB_CLASS);
        if ($idTab <= 0) {
            return true;
        }
        $tab = new Tab($idTab);

        return Validate::isLoadedObject($tab) ? (bool) $tab->delete() : true;
    }

    public function getAccentColor(): string
    {
        $c = trim((string) Configuration::get(self::CFG_ACCENT_COLOR));

        return preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? $c : '#adc813';
    }

    public function getCooldownDays(): int
    {
        $raw = Configuration::get(self::CFG_COOLDOWN_DAYS);
        if ($raw === false || $raw === '') {
            return 7;
        }

        return max(0, min(90, (int) $raw));
    }

    public function isExcludeOrderedEnabled(): bool
    {
        $raw = Configuration::get(self::CFG_EXCLUDE_ORDERED);

        return $raw === false ? true : ((int) $raw === 1);
    }

    public function isDedupCustomerEnabled(): bool
    {
        $raw = Configuration::get(self::CFG_DEDUP_CUSTOMER);

        return $raw === false ? true : ((int) $raw === 1);
    }

    private function createTables(): bool
    {
        $db = Db::getInstance();

        $sqlLog = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE_LOG . '` (
            `id_log` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_cart` INT UNSIGNED NOT NULL,
            `id_customer` INT UNSIGNED NOT NULL,
            `id_shop` INT UNSIGNED NOT NULL DEFAULT 1,
            `id_lang` INT UNSIGNED NOT NULL DEFAULT 1,
            `email` VARCHAR(255) NOT NULL,
            `cart_total` DECIMAL(20,6) NOT NULL DEFAULT 0.000000,
            `id_cart_rule` INT UNSIGNED NOT NULL DEFAULT 0,
            `voucher_code` VARCHAR(64) NOT NULL DEFAULT "",
            `voucher_summary` VARCHAR(128) NOT NULL DEFAULT "",
            `custom_note` TEXT NULL,
            `source` VARCHAR(16) NOT NULL DEFAULT "manual",
            `date_sent` DATETIME NOT NULL,
            PRIMARY KEY (`id_log`),
            KEY `idx_cart` (`id_cart`),
            KEY `idx_customer_date` (`id_customer`, `date_sent`),
            KEY `idx_shop_date` (`id_shop`, `date_sent`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

        $sqlOptOut = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE_OPTOUT . '` (
            `id_optout` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `email` VARCHAR(255) NOT NULL,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_optout`),
            UNIQUE KEY `uniq_email` (`email`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

        return $db->execute($sqlLog) && $db->execute($sqlOptOut);
    }

    public function ensureSchemaUpToDate(): void
    {
        $db = Db::getInstance();
        $table = _DB_PREFIX_ . self::TABLE_LOG;
        $hasSource = $db->executeS('SHOW COLUMNS FROM `' . pSQL($table) . '` LIKE \'source\'');
        if (!is_array($hasSource) || empty($hasSource)) {
            $db->execute('ALTER TABLE `' . pSQL($table) . '` ADD `source` VARCHAR(16) NOT NULL DEFAULT \'manual\' AFTER `custom_note`');
        }
    }

    public function ensureCronDefaults(): void
    {
        $defaults = [
            self::CFG_CRON_ENABLED => '0',
            self::CFG_CRON_MIN_HOURS => '24',
            self::CFG_CRON_MAX_DAYS => '7',
            self::CFG_CRON_MIN_AMOUNT => '0',
            self::CFG_CRON_MAX_PER_RUN => '15',
            self::CFG_CRON_HOUR_START => '9',
            self::CFG_CRON_HOUR_END => '19',
            self::CFG_CRON_INCLUDE_VOUCHER => '0',
            self::CFG_CRON_ONLY_NEWSLETTER => '0',
        ];
        foreach ($defaults as $key => $val) {
            if (Configuration::get($key) === false) {
                Configuration::updateValue($key, $val);
            }
        }
        if (!Configuration::get(self::CFG_CRON_TOKEN)) {
            Configuration::updateValue(self::CFG_CRON_TOKEN, bin2hex(random_bytes(24)));
        }
    }

    /**
     * @return array{
     *   enabled: bool,
     *   token: string,
     *   min_hours: int,
     *   max_days: int,
     *   min_amount: float,
     *   max_per_run: int,
     *   hour_start: int,
     *   hour_end: int,
     *   include_voucher: bool,
     *   only_newsletter: bool
     * }
     */
    public function getCronConfig(): array
    {
        $this->ensureCronDefaults();

        $minHours = max(1, min(720, (int) Configuration::get(self::CFG_CRON_MIN_HOURS)));
        $maxDays = max(1, min(90, (int) Configuration::get(self::CFG_CRON_MAX_DAYS)));
        if (($maxDays * 24) <= $minHours) {
            $maxDays = (int) ceil(($minHours + 24) / 24);
        }

        $hourStart = max(0, min(23, (int) Configuration::get(self::CFG_CRON_HOUR_START)));
        $hourEnd = max(1, min(24, (int) Configuration::get(self::CFG_CRON_HOUR_END)));

        return [
            'enabled' => (int) Configuration::get(self::CFG_CRON_ENABLED) === 1,
            'token' => $this->getCronToken(),
            'min_hours' => $minHours,
            'max_days' => $maxDays,
            'min_amount' => max(0.0, (float) Configuration::get(self::CFG_CRON_MIN_AMOUNT)),
            'max_per_run' => max(1, min(100, (int) Configuration::get(self::CFG_CRON_MAX_PER_RUN))),
            'hour_start' => $hourStart,
            'hour_end' => $hourEnd,
            'include_voucher' => (int) Configuration::get(self::CFG_CRON_INCLUDE_VOUCHER) === 1,
            'only_newsletter' => (int) Configuration::get(self::CFG_CRON_ONLY_NEWSLETTER) === 1,
        ];
    }

    public function getCronToken(): string
    {
        $token = trim((string) Configuration::get(self::CFG_CRON_TOKEN));
        if ($token === '') {
            $token = bin2hex(random_bytes(24));
            Configuration::updateValue(self::CFG_CRON_TOKEN, $token);
        }

        return $token;
    }

    public function verifyCronToken(string $provided): bool
    {
        $expected = $this->getCronToken();

        return $provided !== '' && $expected !== '' && hash_equals($expected, $provided);
    }

    public function regenerateCronToken(): string
    {
        $token = bin2hex(random_bytes(24));
        Configuration::updateValue(self::CFG_CRON_TOKEN, $token);

        return $token;
    }

    public function getCronUrl(bool $dryRun = false): string
    {
        $params = ['token' => $this->getCronToken()];
        if ($dryRun) {
            $params['dry_run'] = '1';
        }

        return $this->context->link->getModuleLink($this->name, 'cron', $params, true);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getCronLastRun(): ?array
    {
        $raw = (string) Configuration::get(self::CFG_CRON_LAST_RUN);
        if ($raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Execute automated abandoned cart reminders with strict anti-harassment safeguards.
     *
     * @return array{
     *   ok: bool,
     *   dry_run: bool,
     *   skipped_reason: string,
     *   eligible_found: int,
     *   sent: int,
     *   skipped: int,
     *   errors: int,
     *   details: array<int, array<string, mixed>>,
     *   timestamp: string
     * }
     */
    public function runCronReminders(bool $dryRun = false, bool $ignoreWindow = false): array
    {
        $this->ensureSchemaUpToDate();
        $this->syncAllActiveLanguageTemplates();

        $cfg = $this->getCronConfig();
        $nowStr = date('Y-m-d H:i:s');
        $summary = [
            'ok' => true,
            'dry_run' => $dryRun,
            'skipped_reason' => '',
            'eligible_found' => 0,
            'sent' => 0,
            'skipped' => 0,
            'errors' => 0,
            'details' => [],
            'timestamp' => $nowStr,
        ];

        if (!$dryRun && !$cfg['enabled']) {
            $summary['skipped_reason'] = 'cron_disabled';
            return $summary;
        }

        if (!$dryRun && !$ignoreWindow) {
            $currentHour = (int) date('G');
            $start = $cfg['hour_start'];
            $end = $cfg['hour_end'];
            $inWindow = ($start < $end)
                ? ($currentHour >= $start && $currentHour < $end)
                : ($currentHour >= $start || $currentHour < $end);
            if (!$inWindow) {
                $summary['skipped_reason'] = 'outside_sending_window';
                return $summary;
            }
        }

        // Non-blocking exclusive lock to prevent overlapping CRON executions from double-sending
        $idShop = (int) $this->context->shop->id;
        $lockFile = rtrim(sys_get_temp_dir(), '/\\') . '/hdcartreminder_cron_shop_' . $idShop . '.lock';
        $lockHandle = @fopen($lockFile, 'c+');
        if ($lockHandle !== false && !flock($lockHandle, LOCK_EX | LOCK_NB)) {
            fclose($lockHandle);
            $summary['skipped_reason'] = 'already_running';
            return $summary;
        }

        try {
            $candidates = $this->getAbandonedCarts([
                'min_hours' => $cfg['min_hours'],
                'max_days' => $cfg['max_days'],
                'min_amount' => $cfg['min_amount'],
                'status' => 'unreminded',
                'id_lang' => 0,
                'search' => '',
                'limit' => max(50, $cfg['max_per_run'] * 3),
            ]);

            $voucherOpts = [
                'type' => (string) Configuration::get(self::CFG_VOUCHER_TYPE),
                'value' => (float) Configuration::get(self::CFG_VOUCHER_VALUE),
                'days' => (int) Configuration::get(self::CFG_VOUCHER_DAYS),
                'min_amount' => (float) Configuration::get(self::CFG_VOUCHER_MIN),
            ];

            $seenEmails = [];
            foreach ($candidates as $c) {
                if ($summary['sent'] >= $cfg['max_per_run'] && !$dryRun) {
                    break;
                }
                if ($dryRun && $summary['eligible_found'] >= $cfg['max_per_run']) {
                    break;
                }

                $emailNorm = strtolower(trim((string) $c['email']));
                if (!empty($c['is_optout']) || !empty($c['in_cooldown']) || (int) $c['reminder_count'] > 0) {
                    $summary['skipped']++;
                    continue;
                }
                if ($cfg['only_newsletter'] && empty($c['newsletter'])) {
                    $summary['skipped']++;
                    continue;
                }
                if ($emailNorm !== '' && isset($seenEmails[$emailNorm])) {
                    $summary['skipped']++;
                    continue;
                }

                $summary['eligible_found']++;
                if ($emailNorm !== '') {
                    $seenEmails[$emailNorm] = true;
                }

                if ($dryRun) {
                    $summary['details'][] = [
                        'id_cart' => (int) $c['id_cart'],
                        'email' => (string) $c['email'],
                        'customer' => trim((string) $c['firstname'] . ' ' . (string) $c['lastname']),
                        'iso_code' => (string) $c['iso_code'],
                        'date_upd' => (string) $c['date_upd'],
                        'total_formatted' => (string) $c['total_formatted'],
                        'items_count' => (int) $c['items_count'],
                        'status' => 'would_send',
                    ];
                    continue;
                }

                // Always enforce $allowResend = false in CRON mode (strict anti-harassment)
                $res = $this->sendCartReminder(
                    (int) $c['id_cart'],
                    $cfg['include_voucher'],
                    $voucherOpts,
                    '',
                    false,
                    'cron'
                );

                if ($res['ok']) {
                    $summary['sent']++;
                    $summary['details'][] = [
                        'id_cart' => (int) $c['id_cart'],
                        'email' => (string) $c['email'],
                        'status' => 'sent',
                        'message' => $res['message'],
                    ];
                } else {
                    $summary['errors']++;
                    $summary['details'][] = [
                        'id_cart' => (int) $c['id_cart'],
                        'email' => (string) $c['email'],
                        'status' => 'blocked_or_error',
                        'message' => $res['message'],
                    ];
                }
            }

            if (!$dryRun) {
                Configuration::updateValue(self::CFG_CRON_LAST_RUN, json_encode([
                    'date' => $nowStr,
                    'eligible_found' => $summary['eligible_found'],
                    'sent' => $summary['sent'],
                    'skipped' => $summary['skipped'],
                    'errors' => $summary['errors'],
                    'skipped_reason' => $summary['skipped_reason'],
                ]));
            }
        } finally {
            if ($lockHandle !== false) {
                flock($lockHandle, LOCK_UN);
                fclose($lockHandle);
            }
        }

        return $summary;
    }

    public function syncAllActiveLanguageTemplates(): void
    {
        foreach (Language::getLanguages(true) as $lang) {
            $iso = strtolower((string) ($lang['iso_code'] ?? ''));
            if ($iso !== '') {
                $this->ensureMailTemplatesForLang($iso);
            }
        }
    }

    private function ensureMailTemplatesForLang(string $iso): bool
    {
        $iso = strtolower(trim($iso));
        if (!preg_match('/^[a-z]{2,5}$/', $iso)) {
            return false;
        }

        $tplDir = $this->local_path . 'mails/_template/';
        $tplHtml = $tplDir . 'cart_reminder.html';
        $tplTxt = $tplDir . 'cart_reminder.txt';
        $tplIdx = $tplDir . 'index.php';

        if (!is_file($tplHtml) || !is_file($tplTxt)) {
            return false;
        }

        $targetDir = $this->local_path . 'mails/' . $iso . '/';
        $dstHtml = $targetDir . 'cart_reminder.html';
        $dstTxt = $targetDir . 'cart_reminder.txt';
        $dstIdx = $targetDir . 'index.php';

        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        if (is_dir($targetDir) && is_writable($targetDir)) {
            if (!is_file($dstIdx) && is_file($tplIdx)) {
                @copy($tplIdx, $dstIdx);
            }
            if (!is_file($dstHtml) || @filemtime($tplHtml) > @filemtime($dstHtml)) {
                @copy($tplHtml, $dstHtml);
            }
            if (!is_file($dstTxt) || @filemtime($tplTxt) > @filemtime($dstTxt)) {
                @copy($tplTxt, $dstTxt);
            }
        }

        return is_file($dstHtml) && is_file($dstTxt);
    }

    public function ensureDefaultLangConfigs(): void
    {
        $subjects = [];
        $greetings = [];
        $intros = [];
        $ctaLabels = [];
        $signatures = [];
        $voucherTitles = [];
        $voucherNotes = [];

        foreach (Language::getLanguages(false) as $lang) {
            $idLang = (int) $lang['id_lang'];
            $iso = strtolower((string) $lang['iso_code']);
            $pack = $this->getLocalePack($iso);
            $defaultVoucherNote = (string) $pack['voucher_use'] . ' · ' . (string) $pack['voucher_valid'] . '{date}';

            $curSubject = trim((string) Configuration::get(self::CFG_SUBJECT, $idLang));
            $curGreeting = trim((string) Configuration::get(self::CFG_GREETING, $idLang));
            $curIntro = trim((string) Configuration::get(self::CFG_INTRO, $idLang));
            $curCta = trim((string) Configuration::get(self::CFG_CTA_LABEL, $idLang));
            $curSignature = trim((string) Configuration::get(self::CFG_SIGNATURE, $idLang));
            $curVoucherTitle = trim((string) Configuration::get(self::CFG_VOUCHER_TITLE, $idLang));
            $curVoucherNote = trim((string) Configuration::get(self::CFG_VOUCHER_NOTE, $idLang));

            $subjects[$idLang] = $curSubject !== '' ? $curSubject : $pack['subject'];
            $greetings[$idLang] = $curGreeting !== '' ? $curGreeting : $pack['greeting'];
            $intros[$idLang] = $curIntro !== '' ? $curIntro : $pack['intro'];
            $ctaLabels[$idLang] = $curCta !== '' ? $curCta : $pack['cta_label'];
            $signatures[$idLang] = $curSignature !== '' ? $curSignature : $pack['signature'];
            $voucherTitles[$idLang] = $curVoucherTitle !== '' ? $curVoucherTitle : $pack['voucher_title'];
            $voucherNotes[$idLang] = $curVoucherNote !== '' ? $curVoucherNote : $defaultVoucherNote;
        }

        Configuration::updateValue(self::CFG_SUBJECT, $subjects);
        Configuration::updateValue(self::CFG_GREETING, $greetings);
        Configuration::updateValue(self::CFG_INTRO, $intros, true);
        Configuration::updateValue(self::CFG_CTA_LABEL, $ctaLabels);
        Configuration::updateValue(self::CFG_SIGNATURE, $signatures, true);
        Configuration::updateValue(self::CFG_VOUCHER_TITLE, $voucherTitles);
        Configuration::updateValue(self::CFG_VOUCHER_NOTE, $voucherNotes);
    }

    /**
     * @return array{title: string, ok: string, err: string, cta: string}
     */
    public function getOptOutMessages(string $iso): array
    {
        return $this->getLocalePack($iso)['optout_page'];
    }

    /**
     * Built-in localization dictionary for common languages, with automatic English fallback
     * so any active language in PrestaShop works out of the box and can be customized per language.
     *
     * @return array<string, mixed>
     */
    private function getLocalePack(string $iso, ?string $shopName = null): array
    {
        $iso = strtolower(trim($iso));
        $shop = trim((string) ($shopName ?? Configuration::get('PS_SHOP_NAME')));
        if ($shop === '') {
            $shop = ($iso === 'fr') ? 'notre boutique' : 'our store';
        }

        $packs = [
            'fr' => [
                'subject' => 'Votre panier vous attend sur ' . $shop,
                'greeting' => 'Bonjour {firstname},',
                'intro' => "Vous avez récemment préparé une sélection sur notre boutique et elle vous attend toujours.\nSi vous avez eu un empêchement ou une question sur un produit, nous sommes là pour vous aider !",
                'cta_label' => 'Retrouver mon panier',
                'signature' => "À très bientôt,\nL'équipe " . $shop,
                'items_heading' => 'Votre panier',
                'total_label' => 'Total produits TTC',
                'qty_label' => 'Qté',
                'sample_product' => 'Produit exemple',
                'footer_reason' => 'Vous recevez cet e-mail suite à un panier laissé en attente sur notre boutique.',
                'optout_label' => 'Ne plus recevoir de rappels de panier',
                'voucher_title' => 'Un petit geste pour finaliser votre commande',
                'voucher_use' => 'Code personnel (usage unique)',
                'voucher_valid' => 'Valable jusqu\'au ',
                'voucher_txt' => "\nVotre code privilège ({summary}) : {code} (valable jusqu'au {date})\n",
                'free_shipping' => 'Frais de port offerts',
                'voucher_rule_name' => 'Bon personnel relance panier',
                'tab_name' => 'Relance panier',
                'optout_page' => [
                    'title' => 'Désinscription des rappels de panier',
                    'ok' => 'Votre choix a bien été enregistré : vous ne recevrez plus d\'e-mails de relance de panier abandonné.',
                    'err' => 'Ce lien de désinscription est invalide ou incomplet.',
                    'cta' => 'Retourner sur la boutique',
                ],
            ],
            'en' => [
                'subject' => 'Your cart is waiting for you at ' . $shop,
                'greeting' => 'Hello {firstname},',
                'intro' => "You recently left a few items in your cart on our shop, and we saved them for you.\nIf you had any question about a product or shipping, feel free to reply — we will be happy to help!",
                'cta_label' => 'Return to my cart',
                'signature' => "See you soon,\nThe " . $shop . ' team',
                'items_heading' => 'Your cart',
                'total_label' => 'Products total (incl. tax)',
                'qty_label' => 'Qty',
                'sample_product' => 'Sample product',
                'footer_reason' => 'You received this email because you left items in your cart on our shop.',
                'optout_label' => 'Unsubscribe from cart reminders',
                'voucher_title' => 'A little gift to complete your order',
                'voucher_use' => 'Personal single-use code',
                'voucher_valid' => 'Valid until ',
                'voucher_txt' => "\nPersonal voucher ({summary}): {code} (valid until {date})\n",
                'free_shipping' => 'Free shipping',
                'voucher_rule_name' => 'Cart reminder personal voucher',
                'tab_name' => 'Cart Reminders',
                'optout_page' => [
                    'title' => 'Cart reminder unsubscribe',
                    'ok' => 'Your preference has been saved: you will no longer receive abandoned cart reminder emails.',
                    'err' => 'This unsubscribe link is invalid or incomplete.',
                    'cta' => 'Return to the store',
                ],
            ],
            'nl' => [
                'subject' => 'Uw winkelwagen wacht op u bij ' . $shop,
                'greeting' => 'Hallo {firstname},',
                'intro' => "U heeft onlangs artikelen in uw winkelwagen geplaatst en we hebben ze voor u bewaard.\nHeeft u een vraag over een product of de verzending? Neem gerust contact met ons op!",
                'cta_label' => 'Terug naar mijn winkelwagen',
                'signature' => "Tot snel,\nHet " . $shop . ' team',
                'items_heading' => 'Uw winkelwagen',
                'total_label' => 'Totaal artikelen (incl. btw)',
                'qty_label' => 'Aantal',
                'sample_product' => 'Voorbeeldproduct',
                'footer_reason' => 'U ontvangt deze e-mail omdat er nog artikelen in uw winkelwagen staan.',
                'optout_label' => 'Geen winkelwagenherinneringen meer ontvangen',
                'voucher_title' => 'Een klein cadeautje om uw bestelling af te ronden',
                'voucher_use' => 'Persoonlijke code (eenmalig gebruik)',
                'voucher_valid' => 'Geldig tot ',
                'voucher_txt' => "\nPersoonlijke kortingscode ({summary}): {code} (geldig tot {date})\n",
                'free_shipping' => 'Gratis verzending',
                'voucher_rule_name' => 'Persoonlijke kortingscode winkelwagen',
                'tab_name' => 'Winkelwagenherinnering',
                'optout_page' => [
                    'title' => 'Afmelden voor winkelwagenherinneringen',
                    'ok' => 'Uw voorkeur is opgeslagen: u ontvangt geen herinneringsmails voor uw winkelwagen meer.',
                    'err' => 'Deze afmeldlink is ongeldig of onvolledig.',
                    'cta' => 'Terug naar de winkel',
                ],
            ],
            'de' => [
                'subject' => 'Ihr Warenkorb wartet bei ' . $shop . ' auf Sie',
                'greeting' => 'Hallo {firstname},',
                'intro' => "Sie haben kürzlich Artikel in Ihrem Warenkorb hinterlegt — wir haben sie für Sie aufbewahrt.\nFalls Sie Fragen zu einem Produkt oder zum Versand haben, helfen wir Ihnen gerne weiter!",
                'cta_label' => 'Zu meinem Warenkorb',
                'signature' => "Bis bald,\nIhr Team von " . $shop,
                'items_heading' => 'Ihr Warenkorb',
                'total_label' => 'Zwischensumme (inkl. MwSt.)',
                'qty_label' => 'Menge',
                'sample_product' => 'Beispielprodukt',
                'footer_reason' => 'Sie erhalten diese E-Mail, weil noch Artikel in Ihrem Warenkorb liegen.',
                'optout_label' => 'Keine Warenkorb-Erinnerungen mehr erhalten',
                'voucher_title' => 'Ein kleines Dankeschön für Ihre Bestellung',
                'voucher_use' => 'Persönlicher Code (einmalig gültig)',
                'voucher_valid' => 'Gültig bis ',
                'voucher_txt' => "\nIhr persönlicher Gutschein ({summary}): {code} (gültig bis {date})\n",
                'free_shipping' => 'Kostenloser Versand',
                'voucher_rule_name' => 'Persönlicher Warenkorb-Gutschein',
                'tab_name' => 'Warenkorb-Erinnerung',
                'optout_page' => [
                    'title' => 'Abmeldung von Warenkorb-Erinnerungen',
                    'ok' => 'Ihre Einstellung wurde gespeichert: Sie erhalten keine Warenkorb-Erinnerungen mehr.',
                    'err' => 'Dieser Abmeldelink ist ungültig oder unvollständig.',
                    'cta' => 'Zurück zum Shop',
                ],
            ],
            'es' => [
                'subject' => 'Tu carrito te espera en ' . $shop,
                'greeting' => 'Hola {firstname},',
                'intro' => "Has dejado recientemente algunos artículos en tu carrito y los hemos guardado para ti.\nSi tienes alguna pregunta sobre un producto o el envío, estaremos encantados de ayudarte.",
                'cta_label' => 'Recuperar mi carrito',
                'signature' => "Hasta pronto,\nEl equipo de " . $shop,
                'items_heading' => 'Tu carrito',
                'total_label' => 'Total productos (IVA incl.)',
                'qty_label' => 'Cant.',
                'sample_product' => 'Producto de ejemplo',
                'footer_reason' => 'Recibes este correo porque dejaste artículos en tu carrito en nuestra tienda.',
                'optout_label' => 'No recibir más recordatorios de carrito',
                'voucher_title' => 'Un pequeño detalle para completar tu pedido',
                'voucher_use' => 'Código personal (un solo uso)',
                'voucher_valid' => 'Válido hasta el ',
                'voucher_txt' => "\nTu código personal ({summary}): {code} (válido hasta el {date})\n",
                'free_shipping' => 'Envío gratuito',
                'voucher_rule_name' => 'Cupón personal recordatorio de carrito',
                'tab_name' => 'Recordatorio de carrito',
                'optout_page' => [
                    'title' => 'Baja de recordatorios de carrito',
                    'ok' => 'Tu preferencia ha sido guardada: ya no recibirás correos de recordatorio de carrito.',
                    'err' => 'Este enlace de baja no es válido o está incompleto.',
                    'cta' => 'Volver a la tienda',
                ],
            ],
            'it' => [
                'subject' => 'Il tuo carrello ti aspetta su ' . $shop,
                'greeting' => 'Ciao {firstname},',
                'intro' => "Hai recentemente lasciato alcuni articoli nel tuo carrello e li abbiamo salvati per te.\nSe hai domande su un prodotto o sulla spedizione, saremo felici di aiutarti!",
                'cta_label' => 'Torna al mio carrello',
                'signature' => "A presto,\nIl team di " . $shop,
                'items_heading' => 'Il tuo carrello',
                'total_label' => 'Totale prodotti (IVA incl.)',
                'qty_label' => 'Qtà',
                'sample_product' => 'Prodotto di esempio',
                'footer_reason' => 'Ricevi questa email perché hai lasciato degli articoli nel carrello sul nostro negozio.',
                'optout_label' => 'Non ricevere più promemoria del carrello',
                'voucher_title' => 'Un piccolo pensiero per completare il tuo ordine',
                'voucher_use' => 'Codice personale (uso singolo)',
                'voucher_valid' => 'Valido fino al ',
                'voucher_txt' => "\nIl tuo codice personale ({summary}): {code} (valido fino al {date})\n",
                'free_shipping' => 'Spedizione gratuita',
                'voucher_rule_name' => 'Buono personale promemoria carrello',
                'tab_name' => 'Promemoria carrello',
                'optout_page' => [
                    'title' => 'Disiscrizione dai promemoria del carrello',
                    'ok' => 'La tua preferenza è stata salvata: non riceverai più email di promemoria del carrello.',
                    'err' => 'Questo link di disiscrizione non è valido o è incompleto.',
                    'cta' => 'Torna al negozio',
                ],
            ],
            'pt' => [
                'subject' => 'O seu carrinho está à sua espera na ' . $shop,
                'greeting' => 'Olá {firstname},',
                'intro' => "Deixou recentemente alguns artigos no seu carrinho e guardámo-los para si.\nSe tiver alguma dúvida sobre um produto ou envio, teremos todo o gosto em ajudar!",
                'cta_label' => 'Recuperar o meu carrinho',
                'signature' => "Até breve,\nA equipa " . $shop,
                'items_heading' => 'O seu carrinho',
                'total_label' => 'Total dos produtos (IVA incl.)',
                'qty_label' => 'Qtd.',
                'sample_product' => 'Produto de exemplo',
                'footer_reason' => 'Recebeu este e-mail por ter deixado artigos no carrinho na nossa loja.',
                'optout_label' => 'Deixar de receber lembretes de carrinho',
                'voucher_title' => 'Uma pequena atenção para concluir a sua encomenda',
                'voucher_use' => 'Código pessoal (utilização única)',
                'voucher_valid' => 'Válido até ',
                'voucher_txt' => "\nO seu código pessoal ({summary}): {code} (válido até {date})\n",
                'free_shipping' => 'Portes grátis',
                'voucher_rule_name' => 'Vale pessoal lembrete de carrinho',
                'tab_name' => 'Lembrete de carrinho',
                'optout_page' => [
                    'title' => 'Cancelar lembretes de carrinho',
                    'ok' => 'A sua preferência foi guardada: deixará de receber e-mails de lembrete de carrinho.',
                    'err' => 'Esta ligação de cancelamento é inválida ou está incompleta.',
                    'cta' => 'Voltar à loja',
                ],
            ],
            'pl' => [
                'subject' => 'Twój koszyk czeka na Ciebie w ' . $shop,
                'greeting' => 'Cześć {firstname},',
                'intro' => "Niedawno pozostawiłeś produkty w koszyku — zachowaliśmy je dla Ciebie.\nJeśli masz pytania dotyczące produktu lub dostawy, chętnie pomożemy!",
                'cta_label' => 'Wróć do koszyka',
                'signature' => "Do zobaczenia,\nZespół " . $shop,
                'items_heading' => 'Twój koszyk',
                'total_label' => 'Suma produktów (brutto)',
                'qty_label' => 'Ilość',
                'sample_product' => 'Przykładowy produkt',
                'footer_reason' => 'Otrzymujesz tę wiadomość, ponieważ w Twoim koszyku pozostały produkty.',
                'optout_label' => 'Zrezygnuj z przypomnień o koszyku',
                'voucher_title' => 'Drobny upominek na dokończenie zamówienia',
                'voucher_use' => 'Kod osobisty (jednorazowy)',
                'voucher_valid' => 'Ważny do ',
                'voucher_txt' => "\nTwój kod rabatowy ({summary}): {code} (ważny do {date})\n",
                'free_shipping' => 'Darmowa dostawa',
                'voucher_rule_name' => 'Kod rabatowy — przypomnienie o koszyku',
                'tab_name' => 'Przypomnienia o koszyku',
                'optout_page' => [
                    'title' => 'Rezygnacja z przypomnień o koszyku',
                    'ok' => 'Twoja preferencja została zapisana: nie będziesz już otrzymywać przypomnień o porzuconym koszyku.',
                    'err' => 'Ten link rezygnacji jest nieprawidłowy lub niekompletny.',
                    'cta' => 'Wróć do sklepu',
                ],
            ],
        ];

        return $packs[$iso] ?? $packs['en'];
    }

    public function getContent(): string
    {
        // Auto-ensure Orders -> Relance panier tab, schema, cron defaults and active language mail templates exist
        if ((int) Tab::getIdFromClassName(self::ADMIN_TAB_CLASS) <= 0) {
            $this->installAdminTab();
        }
        $this->ensureSchemaUpToDate();
        $this->ensureCronDefaults();
        $this->syncAllActiveLanguageTemplates();

        $notifications = [];
        $cronDryRunResult = null;
        $activeTab = (string) Tools::getValue('omcr_tab', 'carts');
        if (!in_array($activeTab, ['carts', 'history', 'cron', 'settings'], true)) {
            $activeTab = 'carts';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->hasModuleWritePostAction()) {
            if (!$this->isValidAdminToken()) {
                $notifications[] = ['type' => 'danger', 'text' => 'Jeton de sécurité invalide. Veuillez recharger la page et réessayer.'];
            } else {
                $this->handlePostActions($notifications, $activeTab, $cronDryRunResult);
            }
        }

        $filters = [
            'min_hours' => max(0, (int) Tools::getValue('filter_min_hours', 2)),
            'max_days' => max(1, (int) Tools::getValue('filter_max_days', 30)),
            'min_amount' => max(0.0, (float) str_replace(',', '.', (string) Tools::getValue('filter_min_amount', '0'))),
            'status' => (string) Tools::getValue('filter_status', 'unreminded'),
            'id_lang' => (int) Tools::getValue('filter_lang', 0),
            'search' => trim((string) Tools::getValue('filter_search', '')),
            'limit' => 80,
        ];
        if (!in_array($filters['status'], ['unreminded', 'reminded', 'all'], true)) {
            $filters['status'] = 'unreminded';
        }

        $languages = Language::getLanguages(true, (int) $this->context->shop->id);
        $langConfigs = [];
        foreach ($languages as $lang) {
            $idLang = (int) $lang['id_lang'];
            $iso = strtolower((string) $lang['iso_code']);
            $pack = $this->getLocalePack($iso);
            $defaultVoucherNote = (string) $pack['voucher_use'] . ' · ' . (string) $pack['voucher_valid'] . '{date}';
            $langConfigs[$idLang] = [
                'id_lang' => $idLang,
                'iso_code' => $iso,
                'name' => (string) $lang['name'],
                'subject' => (string) (Configuration::get(self::CFG_SUBJECT, $idLang) ?: $pack['subject']),
                'greeting' => (string) (Configuration::get(self::CFG_GREETING, $idLang) ?: $pack['greeting']),
                'intro' => (string) (Configuration::get(self::CFG_INTRO, $idLang) ?: $pack['intro']),
                'cta_label' => (string) (Configuration::get(self::CFG_CTA_LABEL, $idLang) ?: $pack['cta_label']),
                'signature' => (string) (Configuration::get(self::CFG_SIGNATURE, $idLang) ?: $pack['signature']),
                'voucher_title' => (string) (Configuration::get(self::CFG_VOUCHER_TITLE, $idLang) ?: $pack['voucher_title']),
                'voucher_note' => (string) (Configuration::get(self::CFG_VOUCHER_NOTE, $idLang) ?: $defaultVoucherNote),
            ];
        }

        $adminBase = $this->context->link->getAdminLink('AdminModules', true);
        $sep = (strpos($adminBase, '?') === false) ? '?' : '&';
        $moduleUrl = $adminBase
            . $sep . 'configure=' . urlencode($this->name)
            . '&tab_module=' . urlencode($this->tab)
            . '&module_name=' . urlencode($this->name);

        $this->context->smarty->assign([
            'omcr_module_url' => $moduleUrl,
            'omcr_token' => $this->getModuleCsrfToken(),
            'omcr_active_tab' => $activeTab,
            'omcr_notifications' => $notifications,
            'omcr_filters' => $filters,
            'omcr_languages' => $languages,
            'omcr_lang_configs' => $langConfigs,
            'omcr_stats' => $this->getDashboardStats(),
            'omcr_carts' => $this->getAbandonedCarts($filters),
            'omcr_history' => $this->getReminderHistory(100),
            'omcr_optouts' => $this->getOptOutList(50),
            'omcr_voucher_defaults' => [
                'prefix' => (string) Configuration::get(self::CFG_VOUCHER_PREFIX),
                'type' => (string) Configuration::get(self::CFG_VOUCHER_TYPE),
                'value' => (string) Configuration::get(self::CFG_VOUCHER_VALUE),
                'days' => (int) Configuration::get(self::CFG_VOUCHER_DAYS),
                'min_amount' => (string) Configuration::get(self::CFG_VOUCHER_MIN),
            ],
            'omcr_protection' => [
                'cooldown_days' => $this->getCooldownDays(),
                'exclude_ordered' => $this->isExcludeOrderedEnabled(),
                'dedup_customer' => $this->isDedupCustomerEnabled(),
            ],
            'omcr_cron' => $this->getCronConfig(),
            'omcr_cron_url' => $this->getCronUrl(false),
            'omcr_cron_dry_url' => $this->getCronUrl(true),
            'omcr_cron_cli' => 'php ' . rtrim($this->local_path, '/') . '/cron.php --token=' . $this->getCronToken(),
            'omcr_cron_last_run' => $this->getCronLastRun(),
            'omcr_cron_dry_result' => $cronDryRunResult,
            'omcr_admin_email' => (string) $this->context->employee->email,
            'omcr_accent_color' => $this->getAccentColor(),
            'omcr_version' => $this->version,
        ]);

        return $this->display(__FILE__, 'views/templates/admin/configure.tpl');
    }

    private function hasModuleWritePostAction(): bool
    {
        return Tools::isSubmit('submitOmcrSendSingle')
            || Tools::isSubmit('submitOmcrSendBatch')
            || Tools::isSubmit('submitOmcrSettings')
            || Tools::isSubmit('submitOmcrSendTest')
            || Tools::isSubmit('submitOmcrRemoveOptout')
            || Tools::isSubmit('submitOmcrCronSettings')
            || Tools::isSubmit('submitOmcrCronDryRun')
            || Tools::isSubmit('submitOmcrCronRegenToken');
    }

    private function getModuleSecret(): string
    {
        $secret = (string) Configuration::get(self::CFG_SECRET);
        if ($secret === '') {
            $secret = bin2hex(random_bytes(32));
            Configuration::updateValue(self::CFG_SECRET, $secret);
        }

        return $secret;
    }

    private function getModuleCsrfToken(): string
    {
        $idEmp = (isset($this->context->employee) && $this->context->employee)
            ? (int) $this->context->employee->id
            : 0;

        return hash_hmac('sha256', 'hdcr_admin_csrf:' . $idEmp, $this->getModuleSecret());
    }

    private function isValidAdminToken(): bool
    {
        $posted = (string) Tools::getValue('omcr_token', '');
        if ($posted === '') {
            return false;
        }

        $expectedHmac = $this->getModuleCsrfToken();
        $expectedPs = (string) Tools::getAdminTokenLite('AdminModules');

        return hash_equals($expectedHmac, $posted) || ($expectedPs !== '' && hash_equals($expectedPs, $posted));
    }

    /**
     * @param array<int, array{type: string, text: string}> $notifications
     * @param array<string, mixed>|null $cronDryRunResult
     */
    private function handlePostActions(array &$notifications, string &$activeTab, ?array &$cronDryRunResult = null): void
    {
        // 1. Send single cart reminder (without voucher by default, or with voucher if explicitly checked)
        if (Tools::isSubmit('submitOmcrSendSingle')) {
            $activeTab = 'carts';
            $idCart = (int) Tools::getValue('single_id_cart', 0);
            $includeVoucher = (int) Tools::getValue('single_include_voucher', 0) === 1;
            $allowResend = (int) Tools::getValue('single_allow_resend', 0) === 1;
            $customNote = trim((string) Tools::getValue('single_custom_note', ''));
            $voucherOpts = $this->extractVoucherOptionsFromPost('single_');

            $result = $this->sendCartReminder($idCart, $includeVoucher, $voucherOpts, $customNote, $allowResend);
            $notifications[] = [
                'type' => $result['ok'] ? 'success' : 'danger',
                'text' => $result['message'],
            ];
            return;
        }

        // 2. Send batch cart reminders (auto-deduplicates by customer email within the batch)
        if (Tools::isSubmit('submitOmcrSendBatch')) {
            $activeTab = 'carts';
            $cartIds = Tools::getValue('selected_carts', []);
            if (!is_array($cartIds) || empty($cartIds)) {
                $notifications[] = ['type' => 'warning', 'text' => 'Veuillez sélectionner au moins un panier à relancer.'];
                return;
            }

            $includeVoucher = (int) Tools::getValue('batch_include_voucher', 0) === 1;
            $allowResend = (int) Tools::getValue('batch_allow_resend', 0) === 1;
            $customNote = trim((string) Tools::getValue('batch_custom_note', ''));
            $voucherOpts = $this->extractVoucherOptionsFromPost('batch_');

            $sent = 0;
            $errors = [];
            $batchSeenEmails = [];
            foreach ($cartIds as $rawId) {
                $cid = (int) $rawId;
                $emailKey = '';
                $cartCheck = new Cart($cid);
                if (Validate::isLoadedObject($cartCheck) && (int) $cartCheck->id_customer > 0) {
                    $custCheck = new Customer((int) $cartCheck->id_customer);
                    $emailKey = strtolower(trim((string) $custCheck->email));
                    if ($emailKey !== '' && isset($batchSeenEmails[$emailKey])) {
                        $errors[] = 'Panier #' . $cid . ' ignoré (doublon : e-mail déjà relancé dans ce lot).';
                        continue;
                    }
                }

                $res = $this->sendCartReminder($cid, $includeVoucher, $voucherOpts, $customNote, $allowResend);
                if ($res['ok']) {
                    $sent++;
                    if ($emailKey !== '') {
                        $batchSeenEmails[$emailKey] = true;
                    }
                } else {
                    $errors[] = 'Panier #' . $cid . ' : ' . $res['message'];
                }
            }

            if ($sent > 0) {
                $label = $includeVoucher ? ' (avec bon de réduction)' : ' (sans remise)';
                $notifications[] = [
                    'type' => 'success',
                    'text' => $sent . ' relance(s) envoyée(s) avec succès' . $label . '.',
                ];
            }
            if (!empty($errors)) {
                $notifications[] = [
                    'type' => 'warning',
                    'text' => implode(' | ', array_slice($errors, 0, 5)),
                ];
            }
            return;
        }

        // 3. Save settings
        if (Tools::isSubmit('submitOmcrSettings')) {
            $activeTab = 'settings';
            $prefix = preg_replace('/[^A-Z0-9_-]/', '', strtoupper(trim((string) Tools::getValue('voucher_prefix', 'HD-'))));
            if ($prefix === '') {
                $prefix = 'HD-';
            }
            $type = (string) Tools::getValue('voucher_type', 'percent');
            if (!in_array($type, ['percent', 'amount', 'free_shipping'], true)) {
                $type = 'percent';
            }
            $val = max(0.0, (float) str_replace(',', '.', (string) Tools::getValue('voucher_value', '10')));
            if ($type === 'percent' && $val > 90) {
                $val = 90.0;
            }
            $days = max(1, min(365, (int) Tools::getValue('voucher_days', 7)));
            $minAmount = max(0.0, (float) str_replace(',', '.', (string) Tools::getValue('voucher_min_amount', '0')));

            Configuration::updateValue(self::CFG_VOUCHER_PREFIX, $prefix);
            Configuration::updateValue(self::CFG_VOUCHER_TYPE, $type);
            Configuration::updateValue(self::CFG_VOUCHER_VALUE, (string) $val);
            Configuration::updateValue(self::CFG_VOUCHER_DAYS, (string) $days);
            Configuration::updateValue(self::CFG_VOUCHER_MIN, (string) $minAmount);

            $accentColor = trim((string) Tools::getValue('accent_color', '#adc813'));
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) {
                $accentColor = '#adc813';
            }
            Configuration::updateValue(self::CFG_ACCENT_COLOR, $accentColor);

            $cooldownDays = max(0, min(90, (int) Tools::getValue('cooldown_days', 7)));
            $excludeOrdered = (int) Tools::getValue('exclude_ordered', 0) === 1 ? '1' : '0';
            $dedupCustomer = (int) Tools::getValue('dedup_customer', 0) === 1 ? '1' : '0';
            Configuration::updateValue(self::CFG_COOLDOWN_DAYS, (string) $cooldownDays);
            Configuration::updateValue(self::CFG_EXCLUDE_ORDERED, $excludeOrdered);
            Configuration::updateValue(self::CFG_DEDUP_CUSTOMER, $dedupCustomer);

            $subjects = [];
            $greetings = [];
            $intros = [];
            $ctaLabels = [];
            $signatures = [];
            $voucherTitles = [];
            $voucherNotes = [];
            foreach (Language::getLanguages(false) as $lang) {
                $idLang = (int) $lang['id_lang'];
                $subjects[$idLang] = Tools::getIsset('email_subject_' . $idLang)
                    ? trim((string) Tools::getValue('email_subject_' . $idLang, ''))
                    : (string) Configuration::get(self::CFG_SUBJECT, $idLang);
                $greetings[$idLang] = Tools::getIsset('email_greeting_' . $idLang)
                    ? trim((string) Tools::getValue('email_greeting_' . $idLang, ''))
                    : (string) Configuration::get(self::CFG_GREETING, $idLang);
                $intros[$idLang] = Tools::getIsset('email_intro_' . $idLang)
                    ? trim((string) Tools::getValue('email_intro_' . $idLang, ''))
                    : (string) Configuration::get(self::CFG_INTRO, $idLang);
                $ctaLabels[$idLang] = Tools::getIsset('email_cta_' . $idLang)
                    ? trim((string) Tools::getValue('email_cta_' . $idLang, ''))
                    : (string) Configuration::get(self::CFG_CTA_LABEL, $idLang);
                $signatures[$idLang] = Tools::getIsset('email_signature_' . $idLang)
                    ? trim((string) Tools::getValue('email_signature_' . $idLang, ''))
                    : (string) Configuration::get(self::CFG_SIGNATURE, $idLang);
                $voucherTitles[$idLang] = Tools::getIsset('email_voucher_title_' . $idLang)
                    ? trim((string) Tools::getValue('email_voucher_title_' . $idLang, ''))
                    : (string) Configuration::get(self::CFG_VOUCHER_TITLE, $idLang);
                $voucherNotes[$idLang] = Tools::getIsset('email_voucher_note_' . $idLang)
                    ? trim((string) Tools::getValue('email_voucher_note_' . $idLang, ''))
                    : (string) Configuration::get(self::CFG_VOUCHER_NOTE, $idLang);
            }
            Configuration::updateValue(self::CFG_SUBJECT, $subjects);
            Configuration::updateValue(self::CFG_GREETING, $greetings);
            Configuration::updateValue(self::CFG_INTRO, $intros, true);
            Configuration::updateValue(self::CFG_CTA_LABEL, $ctaLabels);
            Configuration::updateValue(self::CFG_SIGNATURE, $signatures, true);
            Configuration::updateValue(self::CFG_VOUCHER_TITLE, $voucherTitles);
            Configuration::updateValue(self::CFG_VOUCHER_NOTE, $voucherNotes);

            $this->syncAllActiveLanguageTemplates();

            $notifications[] = ['type' => 'success', 'text' => 'Paramètres enregistrés avec succès.'];
            return;
        }

        // 4. Send test email
        if (Tools::isSubmit('submitOmcrSendTest')) {
            $activeTab = 'settings';
            $testEmail = trim((string) Tools::getValue('test_email', ''));
            $testLang = (int) Tools::getValue('test_lang', (int) $this->context->language->id);
            $simVoucher = (int) Tools::getValue('test_include_voucher', 0) === 1;
            $customNote = trim((string) Tools::getValue('test_custom_note', ''));
            $voucherOpts = [
                'type' => (string) Configuration::get(self::CFG_VOUCHER_TYPE),
                'value' => (float) Configuration::get(self::CFG_VOUCHER_VALUE),
                'days' => (int) Configuration::get(self::CFG_VOUCHER_DAYS),
                'min_amount' => (float) Configuration::get(self::CFG_VOUCHER_MIN),
            ];

            if (!Validate::isEmail($testEmail)) {
                $notifications[] = ['type' => 'danger', 'text' => 'Adresse e-mail de test invalide.'];
                return;
            }

            $ok = $this->sendTestEmail($testEmail, $testLang, $simVoucher, $voucherOpts, $customNote);
            $notifications[] = $ok
                ? ['type' => 'success', 'text' => 'E-mail de test envoyé à ' . $testEmail . ($simVoucher ? ' (avec simulation de bon de réduction).' : ' (sans remise).')]
                : ['type' => 'danger', 'text' => 'Échec de l\'envoi de l\'e-mail de test. Vérifiez la configuration SMTP/Mail dans Paramètres avancés > E-mail.'];
            return;
        }

        // 5. Remove an email from opt-out list (if requested manually by customer)
        if (Tools::isSubmit('submitOmcrRemoveOptout')) {
            $activeTab = 'history';
            $idOptout = (int) Tools::getValue('remove_id_optout', 0);
            if ($idOptout > 0) {
                Db::getInstance()->delete(self::TABLE_OPTOUT, 'id_optout = ' . $idOptout);
                $notifications[] = ['type' => 'success', 'text' => 'Adresse retirée de la liste de désinscription.'];
            }
            return;
        }

        // 6. Save CRON automation settings
        if (Tools::isSubmit('submitOmcrCronSettings')) {
            $activeTab = 'cron';
            $enabled = (int) Tools::getValue('cron_enabled', 0) === 1 ? '1' : '0';
            $minHours = max(1, min(720, (int) Tools::getValue('cron_min_hours', 24)));
            $maxDays = max(1, min(90, (int) Tools::getValue('cron_max_days', 7)));
            if (($maxDays * 24) <= $minHours) {
                $maxDays = (int) ceil(($minHours + 24) / 24);
            }
            $minAmount = max(0.0, (float) str_replace(',', '.', (string) Tools::getValue('cron_min_amount', '0')));
            $maxPerRun = max(1, min(100, (int) Tools::getValue('cron_max_per_run', 15)));
            $hourStart = max(0, min(23, (int) Tools::getValue('cron_hour_start', 9)));
            $hourEnd = max(1, min(24, (int) Tools::getValue('cron_hour_end', 19)));
            $includeVoucher = (int) Tools::getValue('cron_include_voucher', 0) === 1 ? '1' : '0';
            $onlyNewsletter = (int) Tools::getValue('cron_only_newsletter', 0) === 1 ? '1' : '0';

            Configuration::updateValue(self::CFG_CRON_ENABLED, $enabled);
            Configuration::updateValue(self::CFG_CRON_MIN_HOURS, (string) $minHours);
            Configuration::updateValue(self::CFG_CRON_MAX_DAYS, (string) $maxDays);
            Configuration::updateValue(self::CFG_CRON_MIN_AMOUNT, (string) $minAmount);
            Configuration::updateValue(self::CFG_CRON_MAX_PER_RUN, (string) $maxPerRun);
            Configuration::updateValue(self::CFG_CRON_HOUR_START, (string) $hourStart);
            Configuration::updateValue(self::CFG_CRON_HOUR_END, (string) $hourEnd);
            Configuration::updateValue(self::CFG_CRON_INCLUDE_VOUCHER, $includeVoucher);
            Configuration::updateValue(self::CFG_CRON_ONLY_NEWSLETTER, $onlyNewsletter);

            $notifications[] = [
                'type' => 'success',
                'text' => $enabled === '1'
                    ? 'Paramètres CRON enregistrés : la relance automatique est ACTIVÉE.'
                    : 'Paramètres CRON enregistrés : la relance automatique est DÉSACTIVÉE.',
            ];
            return;
        }

        // 7. Dry-run simulation directly from Back-Office (zero emails sent)
        if (Tools::isSubmit('submitOmcrCronDryRun')) {
            $activeTab = 'cron';
            $cronDryRunResult = $this->runCronReminders(true, true);
            $notifications[] = [
                'type' => 'info',
                'text' => 'Simulation terminée (aucun e-mail envoyé) : ' . (int) $cronDryRunResult['eligible_found'] . ' panier(s) éligible(s) à relancer selon vos réglages actuels.',
            ];
            return;
        }

        // 8. Regenerate secret CRON token
        if (Tools::isSubmit('submitOmcrCronRegenToken')) {
            $activeTab = 'cron';
            $this->regenerateCronToken();
            $notifications[] = [
                'type' => 'warning',
                'text' => 'Nouveau jeton secret CRON généré. Pensez à mettre à jour l\'URL ou la commande dans votre planificateur CRON.',
            ];
        }
    }

    /**
     * @return array{type: string, value: float, days: int, min_amount: float}
     */
    private function extractVoucherOptionsFromPost(string $prefix): array
    {
        $type = (string) Tools::getValue($prefix . 'voucher_type', (string) Configuration::get(self::CFG_VOUCHER_TYPE));
        if (!in_array($type, ['percent', 'amount', 'free_shipping'], true)) {
            $type = 'percent';
        }
        $value = max(0.0, (float) str_replace(',', '.', (string) Tools::getValue($prefix . 'voucher_value', (string) Configuration::get(self::CFG_VOUCHER_VALUE))));
        if ($type === 'percent' && $value > 90) {
            $value = 90.0;
        }
        $days = max(1, min(365, (int) Tools::getValue($prefix . 'voucher_days', (int) Configuration::get(self::CFG_VOUCHER_DAYS))));
        $minAmount = max(0.0, (float) str_replace(',', '.', (string) Tools::getValue($prefix . 'voucher_min_amount', (string) Configuration::get(self::CFG_VOUCHER_MIN))));

        return [
            'type' => $type,
            'value' => $value,
            'days' => $days,
            'min_amount' => $minAmount,
        ];
    }

    /**
     * @param array{type?: string, value?: float, days?: int, min_amount?: float} $voucherOpts
     * @return array{ok: bool, message: string}
     */
    public function sendCartReminder(
        int $idCart,
        bool $includeVoucher = false,
        array $voucherOpts = [],
        string $customNote = '',
        bool $allowResend = false,
        string $source = 'manual'
    ): array {
        if ($idCart <= 0) {
            return ['ok' => false, 'message' => 'Identifiant panier invalide.'];
        }

        $cart = new Cart($idCart);
        if (!Validate::isLoadedObject($cart)) {
            return ['ok' => false, 'message' => 'Panier introuvable.'];
        }
        if ($cart->orderExists()) {
            return ['ok' => false, 'message' => 'Ce panier a déjà été converti en commande.'];
        }
        if ((int) $cart->id_customer <= 0) {
            return ['ok' => false, 'message' => 'Aucun client associé à ce panier.'];
        }

        $customer = new Customer((int) $cart->id_customer);
        if (!Validate::isLoadedObject($customer) || !Validate::isEmail((string) $customer->email)) {
            return ['ok' => false, 'message' => 'Client ou adresse e-mail invalide.'];
        }

        if ($this->isEmailOptedOut((string) $customer->email)) {
            return ['ok' => false, 'message' => 'Ce client s\'est désinscrit des rappels de panier (RGPD).'];
        }

        $idShop = (int) ($cart->id_shop ?: $this->context->shop->id);

        // Real-time anti-false-abandon check: has this customer (or email) ordered since this cart?
        if ($this->isExcludeOrderedEnabled()) {
            $postOrder = $this->findOrderSinceCart(
                $idShop,
                (int) $customer->id,
                (string) $customer->email,
                (string) $cart->date_upd
            );
            if ($postOrder !== null) {
                return [
                    'ok' => false,
                    'message' => 'Envoi bloqué : ce client a déjà passé une commande depuis ce panier (commande #' . (int) $postOrder['id_order'] . ' du ' . $postOrder['date_add'] . ').',
                ];
            }
        }

        if (!$allowResend && $this->getReminderCountForCart($idCart) > 0) {
            return ['ok' => false, 'message' => 'Ce panier a déjà été relancé (cochez « Autoriser la relance / ignorer le délai de repos » pour renvoyer).'];
        }

        // Real-time per-customer cooldown check (anti-harassment)
        $cooldownDays = $this->getCooldownDays();
        if (!$allowResend && $cooldownDays > 0) {
            $lastSent = $this->getLastReminderForEmail($idShop, (string) $customer->email);
            if ($lastSent !== null) {
                $lastTs = (int) strtotime($lastSent);
                $expiresAt = $lastTs + ($cooldownDays * 86400);
                if ($expiresAt > time()) {
                    $daysLeft = max(1, (int) ceil(($expiresAt - time()) / 86400));
                    return [
                        'ok' => false,
                        'message' => 'Client en délai de repos (cooldown de ' . $cooldownDays . ' j) : déjà relancé le ' . $lastSent . ' (encore ' . $daysLeft . ' j).',
                    ];
                }
            }
        }

        $products = $cart->getProducts(true);
        if (empty($products)) {
            return ['ok' => false, 'message' => 'Ce panier ne contient aucun produit disponible.'];
        }

        $idLang = (int) ($cart->id_lang ?: $customer->id_lang ?: Configuration::get('PS_LANG_DEFAULT'));
        $idCurrency = (int) ($cart->id_currency ?: Configuration::get('PS_CURRENCY_DEFAULT'));
        $currency = new Currency($idCurrency);
        $iso = strtolower((string) Language::getIsoById($idLang)) ?: 'en';
        $mailLangId = $this->resolveMailLangId($idLang);
        $shopName = trim((string) Configuration::get('PS_SHOP_NAME', null, null, $idShop));
        $pack = $this->getLocalePack($iso, $shopName);

        $cartTotalRaw = $this->computeCartProductsTotal($cart, $products);
        $cartTotalFormatted = $this->formatPrice($cartTotalRaw, $currency);

        // Optional personal single-use CartRule (ONLY when $includeVoucher === true)
        $idCartRule = 0;
        $voucherCode = '';
        $voucherSummary = '';
        $voucherBlockHtml = '';
        $voucherBlockTxt = '';

        if ($includeVoucher) {
            $created = $this->createPersonalVoucher($customer, $idCurrency, $voucherOpts, $iso);
            if ($created === null) {
                return ['ok' => false, 'message' => 'Impossible de créer le bon de réduction.'];
            }
            $idCartRule = $created['id_cart_rule'];
            $voucherCode = $created['code'];
            $voucherSummary = $created['summary'];
            $voucherBlockHtml = $this->renderVoucherBlockHtml($idLang, $voucherCode, $voucherSummary, $created['date_to'], $iso);
            $voucherBlockTxt = $this->renderVoucherBlockTxt($idLang, $voucherCode, $voucherSummary, $created['date_to'], $iso);
        }

        [$itemsHtml, $itemsTxt] = $this->renderCartItems($products, $idLang, $currency, $pack['qty_label']);

        $texts = $this->getLocalizedTexts($idLang, $iso, $shopName);
        $recoverUrl = $this->context->link->getModuleLink(
            $this->name,
            'recover',
            [
                'action' => 'recover',
                'id_cart' => $idCart,
                'token' => $this->generateCartToken($idCart),
            ],
            true,
            $idLang,
            $idShop
        );
        $optOutUrl = $this->context->link->getModuleLink(
            $this->name,
            'recover',
            [
                'action' => 'optout',
                'email' => $customer->email,
                'token' => $this->generateOptOutToken((string) $customer->email),
            ],
            true,
            $idLang,
            $idShop
        );

        $accent = $this->getAccentColor();
        $customNoteHtml = '';
        $customNoteTxt = '';
        if ($customNote !== '') {
            $escapedNote = nl2br(htmlspecialchars($customNote, ENT_QUOTES, 'UTF-8'));
            $customNoteHtml = '<div style="margin:16px 0 4px;padding:12px 14px;background-color:#fafaf5;border-left:3px solid ' . $accent . ';border-radius:4px;font-size:14px;line-height:1.55;color:#333333;">' . $escapedNote . '</div>';
            $customNoteTxt = "\n" . $customNote . "\n";
        }

        $shopUrl = $this->context->link->getPageLink('index', true, $idLang, null, false, $idShop);
        $shopLogo = $this->getShopLogoUrl($idShop);
        $greetingTxt = $this->renderGreeting($texts['greeting'], (string) $customer->firstname, (string) $customer->lastname);

        $templateVars = [
            '{lang_iso}' => htmlspecialchars($iso, ENT_QUOTES, 'UTF-8'),
            '{accent_color}' => $accent,
            '{shop_name}' => htmlspecialchars($shopName, ENT_QUOTES, 'UTF-8'),
            '{shop_name_txt}' => $shopName,
            '{shop_url}' => $shopUrl,
            '{shop_logo}' => $shopLogo,
            '{firstname}' => htmlspecialchars((string) $customer->firstname, ENT_QUOTES, 'UTF-8'),
            '{lastname}' => htmlspecialchars((string) $customer->lastname, ENT_QUOTES, 'UTF-8'),
            '{greeting}' => htmlspecialchars($greetingTxt, ENT_QUOTES, 'UTF-8'),
            '{greeting_txt}' => $greetingTxt,
            '{intro_message}' => nl2br(htmlspecialchars($texts['intro'], ENT_QUOTES, 'UTF-8')),
            '{intro_message_txt}' => $texts['intro'],
            '{custom_note_block}' => $customNoteHtml,
            '{custom_note_txt}' => $customNoteTxt,
            '{items_heading}' => htmlspecialchars($pack['items_heading'], ENT_QUOTES, 'UTF-8'),
            '{items_heading_txt}' => $pack['items_heading'],
            '{cart_items_html}' => $itemsHtml,
            '{cart_items_txt}' => $itemsTxt,
            '{total_label}' => htmlspecialchars($pack['total_label'], ENT_QUOTES, 'UTF-8'),
            '{total_label_txt}' => $pack['total_label'],
            '{cart_total}' => $cartTotalFormatted,
            '{voucher_block_html}' => $voucherBlockHtml,
            '{voucher_block_txt}' => $voucherBlockTxt,
            '{cta_label}' => htmlspecialchars($texts['cta_label'], ENT_QUOTES, 'UTF-8'),
            '{cta_label_txt}' => $texts['cta_label'],
            '{recover_url}' => $recoverUrl,
            '{signature}' => nl2br(htmlspecialchars($texts['signature'], ENT_QUOTES, 'UTF-8')),
            '{signature_txt}' => $texts['signature'],
            '{footer_reason}' => htmlspecialchars($pack['footer_reason'], ENT_QUOTES, 'UTF-8'),
            '{optout_label}' => htmlspecialchars($pack['optout_label'], ENT_QUOTES, 'UTF-8'),
            '{optout_label_txt}' => $pack['optout_label'],
            '{optout_url}' => $optOutUrl,
        ];

        $sent = (bool) Mail::send(
            $mailLangId,
            'cart_reminder',
            $texts['subject'],
            $templateVars,
            (string) $customer->email,
            trim($customer->firstname . ' ' . $customer->lastname),
            null,
            $shopName,
            null,
            null,
            $this->local_path . 'mails/',
            false,
            $idShop
        );

        if (!$sent) {
            // Roll back unused CartRule if mail failed
            if ($idCartRule > 0) {
                $cr = new CartRule($idCartRule);
                if (Validate::isLoadedObject($cr)) {
                    $cr->delete();
                }
            }
            return ['ok' => false, 'message' => 'Échec de l\'envoi de l\'e-mail vers ' . $customer->email . '.'];
        }

        $this->ensureSchemaUpToDate();
        $sourceClean = ($source === 'cron') ? 'cron' : 'manual';

        Db::getInstance()->insert(self::TABLE_LOG, [
            'id_cart' => $idCart,
            'id_customer' => (int) $customer->id,
            'id_shop' => $idShop,
            'id_lang' => $idLang,
            'email' => pSQL((string) $customer->email),
            'cart_total' => $cartTotalRaw,
            'id_cart_rule' => $idCartRule,
            'voucher_code' => pSQL($voucherCode),
            'voucher_summary' => pSQL($voucherSummary),
            'custom_note' => pSQL($customNote),
            'source' => pSQL($sourceClean),
            'date_sent' => date('Y-m-d H:i:s'),
        ]);

        $msg = 'Relance envoyée à ' . $customer->email . ' (panier #' . $idCart . ')';
        if ($voucherCode !== '') {
            $msg .= ' avec le code ' . $voucherCode . ' (' . $voucherSummary . ')';
        }
        $msg .= '.';

        return ['ok' => true, 'message' => $msg];
    }

    /**
     * @param array{type: string, value: float, days: int, min_amount: float} $voucherOpts
     */
    private function sendTestEmail(
        string $toEmail,
        int $idLang,
        bool $simulateVoucher,
        array $voucherOpts,
        string $customNote
    ): bool {
        $idShop = (int) $this->context->shop->id;
        $idCurrency = (int) Configuration::get('PS_CURRENCY_DEFAULT');
        $currency = new Currency($idCurrency);
        $iso = strtolower((string) Language::getIsoById($idLang)) ?: 'en';
        $mailLangId = $this->resolveMailLangId($idLang);
        $shopName = trim((string) Configuration::get('PS_SHOP_NAME', null, null, $idShop));
        $pack = $this->getLocalePack($iso, $shopName);
        $texts = $this->getLocalizedTexts($idLang, $iso, $shopName);

        // Grab up to 2 real active products for realistic preview
        $sampleRows = Db::getInstance()->executeS(
            'SELECT p.id_product, pl.name, pl.link_rewrite, ps.price
             FROM `' . _DB_PREFIX_ . 'product` p
             INNER JOIN `' . _DB_PREFIX_ . 'product_shop` ps ON ps.id_product = p.id_product AND ps.id_shop = ' . $idShop . '
             INNER JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON pl.id_product = p.id_product AND pl.id_shop = ' . $idShop . ' AND pl.id_lang = ' . $idLang . '
             WHERE ps.active = 1
             ORDER BY p.id_product ASC
             LIMIT 2'
        );

        $sampleProducts = [];
        $total = 0.0;
        if (is_array($sampleRows) && !empty($sampleRows)) {
            foreach ($sampleRows as $sr) {
                $idP = (int) $sr['id_product'];
                $cover = Product::getCover($idP);
                $priceTtc = (float) Product::getPriceStatic($idP, true);
                $total += $priceTtc;
                $sampleProducts[] = [
                    'id_product' => $idP,
                    'id_product_attribute' => 0,
                    'id_image' => is_array($cover) ? ($idP . '-' . (int) $cover['id_image']) : '',
                    'name' => (string) $sr['name'],
                    'attributes_small' => '',
                    'link_rewrite' => (string) $sr['link_rewrite'],
                    'cart_quantity' => 1,
                    'total_wt' => $priceTtc,
                ];
            }
        } else {
            $total = 16.00;
            $sampleProducts[] = [
                'id_product' => 0,
                'id_product_attribute' => 0,
                'id_image' => '',
                'name' => $pack['sample_product'],
                'attributes_small' => '',
                'link_rewrite' => '',
                'cart_quantity' => 1,
                'total_wt' => 16.00,
            ];
        }

        [$itemsHtml, $itemsTxt] = $this->renderCartItems($sampleProducts, $idLang, $currency, $pack['qty_label']);

        $voucherBlockHtml = '';
        $voucherBlockTxt = '';
        if ($simulateVoucher) {
            $summary = $this->formatVoucherSummary($voucherOpts, $currency, $iso);
            $dateTo = date('d/m/Y', strtotime('+' . max(1, (int) $voucherOpts['days']) . ' days'));
            $demoCode = (string) Configuration::get(self::CFG_VOUCHER_PREFIX) . 'TEST1234';
            $voucherBlockHtml = $this->renderVoucherBlockHtml($idLang, $demoCode, $summary, $dateTo, $iso);
            $voucherBlockTxt = $this->renderVoucherBlockTxt($idLang, $demoCode, $summary, $dateTo, $iso);
        }

        $accent = $this->getAccentColor();
        $customNoteHtml = '';
        $customNoteTxt = '';
        if ($customNote !== '') {
            $customNoteHtml = '<div style="margin:16px 0 4px;padding:12px 14px;background-color:#fafaf5;border-left:3px solid ' . $accent . ';border-radius:4px;font-size:14px;line-height:1.55;color:#333333;">' . nl2br(htmlspecialchars($customNote, ENT_QUOTES, 'UTF-8')) . '</div>';
            $customNoteTxt = "\n" . $customNote . "\n";
        }

        $shopUrl = $this->context->link->getPageLink('index', true, $idLang, null, false, $idShop);
        $empFirst = (string) ($this->context->employee->firstname ?: 'Client');
        $empLast = (string) ($this->context->employee->lastname ?: 'Test');
        $greetingTxt = $this->renderGreeting($texts['greeting'], $empFirst, $empLast);

        $templateVars = [
            '{lang_iso}' => htmlspecialchars($iso, ENT_QUOTES, 'UTF-8'),
            '{accent_color}' => $accent,
            '{shop_name}' => htmlspecialchars($shopName, ENT_QUOTES, 'UTF-8'),
            '{shop_name_txt}' => $shopName,
            '{shop_url}' => $shopUrl,
            '{shop_logo}' => $this->getShopLogoUrl($idShop),
            '{firstname}' => htmlspecialchars($empFirst, ENT_QUOTES, 'UTF-8'),
            '{lastname}' => htmlspecialchars($empLast, ENT_QUOTES, 'UTF-8'),
            '{greeting}' => htmlspecialchars($greetingTxt, ENT_QUOTES, 'UTF-8'),
            '{greeting_txt}' => $greetingTxt,
            '{intro_message}' => nl2br(htmlspecialchars($texts['intro'], ENT_QUOTES, 'UTF-8')),
            '{intro_message_txt}' => $texts['intro'],
            '{custom_note_block}' => $customNoteHtml,
            '{custom_note_txt}' => $customNoteTxt,
            '{items_heading}' => htmlspecialchars($pack['items_heading'], ENT_QUOTES, 'UTF-8'),
            '{items_heading_txt}' => $pack['items_heading'],
            '{cart_items_html}' => $itemsHtml,
            '{cart_items_txt}' => $itemsTxt,
            '{total_label}' => htmlspecialchars($pack['total_label'], ENT_QUOTES, 'UTF-8'),
            '{total_label_txt}' => $pack['total_label'],
            '{cart_total}' => $this->formatPrice($total, $currency),
            '{voucher_block_html}' => $voucherBlockHtml,
            '{voucher_block_txt}' => $voucherBlockTxt,
            '{cta_label}' => htmlspecialchars($texts['cta_label'], ENT_QUOTES, 'UTF-8'),
            '{cta_label_txt}' => $texts['cta_label'],
            '{recover_url}' => $shopUrl,
            '{signature}' => nl2br(htmlspecialchars($texts['signature'], ENT_QUOTES, 'UTF-8')),
            '{signature_txt}' => $texts['signature'],
            '{footer_reason}' => htmlspecialchars($pack['footer_reason'], ENT_QUOTES, 'UTF-8'),
            '{optout_label}' => htmlspecialchars($pack['optout_label'], ENT_QUOTES, 'UTF-8'),
            '{optout_label_txt}' => $pack['optout_label'],
            '{optout_url}' => $shopUrl,
        ];

        return (bool) Mail::send(
            $mailLangId,
            'cart_reminder',
            '[TEST] ' . $texts['subject'],
            $templateVars,
            $toEmail,
            null,
            null,
            $shopName,
            null,
            null,
            $this->local_path . 'mails/',
            false,
            $idShop
        );
    }

    /**
     * @param array<int, array<string, mixed>> $products
     * @return array{0: string, 1: string}
     */
    private function renderCartItems(array $products, int $idLang, Currency $currency, string $qtyLabel = 'Qty'): array
    {
        $html = '';
        $txt = '';
        $imageType = method_exists('ImageType', 'getFormattedName')
            ? ImageType::getFormattedName('cart')
            : 'cart_default';
        if (!ImageType::getByNameNType($imageType, 'products')) {
            $imageType = 'small_default';
        }
        $safeQtyLabel = htmlspecialchars($qtyLabel, ENT_QUOTES, 'UTF-8');

        foreach ($products as $p) {
            $idProduct = (int) ($p['id_product'] ?? 0);
            $idAttr = (int) ($p['id_product_attribute'] ?? 0);
            $name = (string) ($p['name'] ?? 'Product');
            $attrs = trim((string) ($p['attributes_small'] ?? ''));
            $qty = max(1, (int) ($p['cart_quantity'] ?? 1));
            $lineTotal = $this->formatPrice((float) ($p['total_wt'] ?? 0.0), $currency);

            $productUrl = $idProduct > 0
                ? $this->context->link->getProductLink($idProduct, null, null, null, $idLang, null, $idAttr)
                : $this->context->link->getPageLink('index', true, $idLang);

            $imgHtml = '';
            $rawIdImage = (string) ($p['id_image'] ?? '');
            $linkRewrite = (string) ($p['link_rewrite'] ?? '');
            if ($rawIdImage !== '' && $linkRewrite !== '' && strpos($rawIdImage, 'default') === false) {
                $imgUrl = $this->context->link->getImageLink($linkRewrite, $rawIdImage, $imageType);
                if (strpos($imgUrl, 'http') !== 0) {
                    $imgUrl = Tools::getShopProtocol() . ltrim($imgUrl, '/');
                }
                $imgHtml = '<td width="66" valign="middle" style="padding:10px 12px 10px 0;">'
                    . '<a href="' . htmlspecialchars($productUrl, ENT_QUOTES, 'UTF-8') . '">'
                    . '<img src="' . htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '" width="56" height="56" style="display:block;width:56px;height:56px;object-fit:cover;border-radius:4px;border:1px solid #ecece7;">'
                    . '</a></td>';
            }

            $attrHtml = $attrs !== ''
                ? '<div style="font-size:12px;color:#777777;margin-top:2px;">' . htmlspecialchars($attrs, ENT_QUOTES, 'UTF-8') . '</div>'
                : '';

            $html .= '<tr>'
                . $imgHtml
                . '<td valign="middle" style="padding:10px 8px 10px 0;border-bottom:1px solid #f0f0eb;">'
                . '<a href="' . htmlspecialchars($productUrl, ENT_QUOTES, 'UTF-8') . '" style="font-size:14px;font-weight:bold;color:#333333;text-decoration:none;">'
                . htmlspecialchars($name, ENT_QUOTES, 'UTF-8')
                . '</a>'
                . $attrHtml
                . '<div style="font-size:12px;color:#666666;margin-top:3px;">' . $safeQtyLabel . ' : ' . $qty . '</div>'
                . '</td>'
                . '<td valign="middle" align="right" style="padding:10px 0;border-bottom:1px solid #f0f0eb;font-size:14px;font-weight:bold;color:#333333;white-space:nowrap;">'
                . $lineTotal
                . '</td>'
                . '</tr>';

            $txt .= '- ' . $name . ($attrs !== '' ? ' (' . $attrs . ')' : '') . ' x' . $qty . ' : ' . $lineTotal . "\n";
        }

        return [$html, $txt];
    }

    /**
     * @param array{type?: string, value?: float, days?: int, min_amount?: float} $opts
     * @return array{id_cart_rule: int, code: string, summary: string, date_to: string}|null
     */
    private function createPersonalVoucher(Customer $customer, int $idCurrency, array $opts, string $iso): ?array
    {
        $type = (string) ($opts['type'] ?? Configuration::get(self::CFG_VOUCHER_TYPE));
        $value = (float) ($opts['value'] ?? Configuration::get(self::CFG_VOUCHER_VALUE));
        $days = max(1, (int) ($opts['days'] ?? Configuration::get(self::CFG_VOUCHER_DAYS)));
        $minAmount = max(0.0, (float) ($opts['min_amount'] ?? Configuration::get(self::CFG_VOUCHER_MIN)));
        $prefix = (string) (Configuration::get(self::CFG_VOUCHER_PREFIX) ?: 'HD-');

        if ($type !== 'free_shipping' && $value <= 0) {
            return null;
        }

        $code = $prefix . strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
        $dateFrom = date('Y-m-d H:i:s');
        $dateToSql = date('Y-m-d 23:59:59', strtotime('+' . $days . ' days'));
        $dateToDisplay = date('d/m/Y', strtotime('+' . $days . ' days'));

        $cartRule = new CartRule();
        $cartRule->id_customer = (int) $customer->id;
        $cartRule->date_from = $dateFrom;
        $cartRule->date_to = $dateToSql;
        $cartRule->description = 'HDCartReminder — Relance panier manuelle';
        $cartRule->quantity = 1;
        $cartRule->quantity_per_user = 1;
        $cartRule->priority = 1;
        $cartRule->partial_use = 0;
        $cartRule->code = $code;
        $cartRule->minimum_amount = $minAmount;
        $cartRule->minimum_amount_tax = 1;
        $cartRule->minimum_amount_currency = $idCurrency;
        $cartRule->minimum_amount_shipping = 0;
        $cartRule->active = 1;

        if ($type === 'percent') {
            $cartRule->reduction_percent = min(90.0, $value);
            $cartRule->reduction_amount = 0.0;
            $cartRule->free_shipping = false;
        } elseif ($type === 'amount') {
            $cartRule->reduction_amount = $value;
            $cartRule->reduction_tax = 1;
            $cartRule->reduction_currency = $idCurrency;
            $cartRule->reduction_percent = 0.0;
            $cartRule->free_shipping = false;
        } else {
            $cartRule->free_shipping = true;
            $cartRule->reduction_percent = 0.0;
            $cartRule->reduction_amount = 0.0;
        }

        $names = [];
        foreach (Language::getLanguages(false) as $lang) {
            $lIso = strtolower((string) $lang['iso_code']);
            $lPack = $this->getLocalePack($lIso);
            $names[(int) $lang['id_lang']] = $lPack['voucher_rule_name'];
        }
        $cartRule->name = $names;

        if (!$cartRule->add()) {
            return null;
        }

        $currency = new Currency($idCurrency);
        $summary = $this->formatVoucherSummary([
            'type' => $type,
            'value' => $value,
            'days' => $days,
            'min_amount' => $minAmount,
        ], $currency, $iso);

        return [
            'id_cart_rule' => (int) $cartRule->id,
            'code' => $code,
            'summary' => $summary,
            'date_to' => $dateToDisplay,
        ];
    }

    /**
     * @param array{type: string, value: float, days: int, min_amount: float} $opts
     */
    private function formatVoucherSummary(array $opts, Currency $currency, string $iso): string
    {
        if ($opts['type'] === 'free_shipping') {
            return (string) $this->getLocalePack($iso)['free_shipping'];
        }
        if ($opts['type'] === 'amount') {
            return '-' . $this->formatPrice((float) $opts['value'], $currency);
        }

        $v = rtrim(rtrim(number_format((float) $opts['value'], 2, ',', ''), '0'), ',');
        return '-' . $v . ' %';
    }

    private function renderVoucherBlockHtml(int $idLang, string $code, string $summary, string $dateTo, string $iso): string
    {
        $texts = $this->getLocalizedTexts($idLang, $iso);
        $accent = $this->getAccentColor();

        $titleRaw = $texts['voucher_title'];
        $safeSummary = '<strong>' . htmlspecialchars($summary, ENT_QUOTES, 'UTF-8') . '</strong>';
        if (strpos($titleRaw, '{summary}') !== false) {
            $titleHtml = str_replace('{summary}', $safeSummary, htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8'));
        } else {
            $titleHtml = htmlspecialchars($titleRaw, ENT_QUOTES, 'UTF-8') . ' : ' . $safeSummary;
        }

        $noteRaw = trim(str_replace('{date}', $dateTo, $texts['voucher_note']));
        $noteHtml = $noteRaw !== ''
            ? '<div style="font-size:12px;color:#777777;margin-top:8px;">' . htmlspecialchars($noteRaw, ENT_QUOTES, 'UTF-8') . '</div>'
            : '';

        return '<tr><td style="padding:14px 28px 4px;">'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f9fbef;border:1px dashed ' . $accent . ';border-radius:6px;">'
            . '<tr><td align="center" style="padding:16px;">'
            . '<div style="font-size:13px;color:#555555;margin-bottom:6px;">' . $titleHtml . '</div>'
            . '<div style="display:inline-block;background-color:#ffffff;border:1px solid ' . $accent . ';border-radius:4px;padding:8px 18px;font-family:Courier,monospace;font-size:18px;font-weight:bold;letter-spacing:0.08em;color:#333333;">' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '</div>'
            . $noteHtml
            . '</td></tr></table></td></tr>';
    }

    private function renderVoucherBlockTxt(int $idLang, string $code, string $summary, string $dateTo, string $iso): string
    {
        $texts = $this->getLocalizedTexts($idLang, $iso);
        $titleTxt = (strpos($texts['voucher_title'], '{summary}') !== false)
            ? str_replace('{summary}', $summary, $texts['voucher_title'])
            : ($texts['voucher_title'] . ' (' . $summary . ')');
        $noteTxt = trim(str_replace('{date}', $dateTo, $texts['voucher_note']));

        return "\n" . $titleTxt . ' : ' . $code . ($noteTxt !== '' ? ' (' . $noteTxt . ')' : '') . "\n";
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    private function getAbandonedCarts(array $filters): array
    {
        $idShop = (int) $this->context->shop->id;
        $minHours = (int) $filters['min_hours'];
        $maxDays = (int) $filters['max_days'];
        $minAmount = (float) $filters['min_amount'];
        $status = (string) $filters['status'];
        $idLangFilter = (int) $filters['id_lang'];
        $search = (string) $filters['search'];
        $limit = max(10, min(200, (int) $filters['limit']));

        $where = [
            'c.id_shop = ' . $idShop,
            'c.id_customer > 0',
            'o.id_order IS NULL',
            'cu.email IS NOT NULL AND cu.email != ""',
            'c.date_upd <= DATE_SUB(NOW(), INTERVAL ' . $minHours . ' HOUR)',
            'c.date_upd >= DATE_SUB(NOW(), INTERVAL ' . $maxDays . ' DAY)',
            'EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'cart_product` cp WHERE cp.id_cart = c.id_cart)',
        ];

        if ($idLangFilter > 0) {
            $where[] = 'c.id_lang = ' . $idLangFilter;
        }
        if ($search !== '') {
            $like = '\'%' . pSQL($search) . '%\'';
            $where[] = '(cu.email LIKE ' . $like . ' OR cu.firstname LIKE ' . $like . ' OR cu.lastname LIKE ' . $like . ' OR CAST(c.id_cart AS CHAR) LIKE ' . $like . ')';
        }

        if ($status === 'unreminded') {
            $where[] = 'NOT EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . self::TABLE_LOG . '` rl0 WHERE rl0.id_cart = c.id_cart)';
        } elseif ($status === 'reminded') {
            $where[] = 'EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . self::TABLE_LOG . '` rl0 WHERE rl0.id_cart = c.id_cart)';
        }

        // Load opt-out emails, recent orders and cooldown state in PHP to avoid MySQL collation mismatches
        $optOutMap = [];
        $optRows = Db::getInstance()->executeS('SELECT `email` FROM `' . _DB_PREFIX_ . self::TABLE_OPTOUT . '`');
        if (is_array($optRows)) {
            foreach ($optRows as $or) {
                $optOutMap[strtolower(trim((string) $or['email']))] = true;
            }
        }

        $excludeOrdered = $this->isExcludeOrderedEnabled();
        $dedupCustomer = $this->isDedupCustomerEnabled();
        $cooldownDays = $this->getCooldownDays();
        $ordersIndex = $this->getCustomerOrdersIndex($idShop, max(45, $maxDays + 14));
        $cooldownMap = $this->getCooldownMap($idShop, $cooldownDays);

        // Fetch a wider candidate pool so PHP-side filtering (post-order exclusion, dedup, cooldown)
        // still fills up to $limit actionable carts.
        $sqlLimit = max(300, $limit * 5);

        $sql = 'SELECT
                c.id_cart,
                c.id_customer,
                c.id_lang,
                c.id_currency,
                c.date_add,
                c.date_upd,
                cu.firstname,
                cu.lastname,
                cu.email,
                cu.newsletter,
                l.iso_code,
                (SELECT COUNT(*) FROM `' . _DB_PREFIX_ . self::TABLE_LOG . '` rl WHERE rl.id_cart = c.id_cart) AS reminder_count,
                (SELECT MAX(rl2.date_sent) FROM `' . _DB_PREFIX_ . self::TABLE_LOG . '` rl2 WHERE rl2.id_cart = c.id_cart) AS last_reminded
            FROM `' . _DB_PREFIX_ . 'cart` c
            INNER JOIN `' . _DB_PREFIX_ . 'customer` cu ON cu.id_customer = c.id_customer
            LEFT JOIN `' . _DB_PREFIX_ . 'orders` o ON o.id_cart = c.id_cart
            LEFT JOIN `' . _DB_PREFIX_ . 'lang` l ON l.id_lang = c.id_lang
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY c.date_upd DESC, c.id_cart DESC
            LIMIT ' . $sqlLimit;

        $rows = Db::getInstance()->executeS($sql);
        if (!is_array($rows)) {
            return [];
        }

        $defaultIso = strtoupper((string) Language::getIsoById((int) Configuration::get('PS_LANG_DEFAULT'))) ?: 'EN';
        $now = time();
        $result = [];
        $seenByCustomer = [];
        $seenByEmail = [];

        foreach ($rows as $row) {
            $idCustomer = (int) $row['id_customer'];
            $emailNorm = strtolower(trim((string) $row['email']));
            $cartUpdTs = (int) strtotime((string) $row['date_upd']);

            // 1. Exclude false abandoned carts if this customer/email placed an order after (or within 1h before) cart update
            $latestOrder = $this->pickLatestOrderFromIndex($idCustomer, $emailNorm, $ordersIndex);
            if ($excludeOrdered && $latestOrder !== null && $cartUpdTs > 0 && $latestOrder['ts'] >= ($cartUpdTs - 3600)) {
                continue;
            }

            // 2. Cooldown state for this customer email
            $cooldownInfo = ($cooldownDays > 0 && isset($cooldownMap[$emailNorm])) ? $cooldownMap[$emailNorm] : null;
            $inCooldown = ($cooldownInfo !== null);
            if ($status === 'unreminded' && $inCooldown) {
                continue;
            }

            // 3. Deduplicate multiple abandoned carts per customer / email (keep only the most recent valid one)
            if ($dedupCustomer) {
                $existingIdx = null;
                if ($idCustomer > 0 && isset($seenByCustomer[$idCustomer])) {
                    $existingIdx = $seenByCustomer[$idCustomer];
                } elseif ($emailNorm !== '' && isset($seenByEmail[$emailNorm])) {
                    $existingIdx = $seenByEmail[$emailNorm];
                }
                if ($existingIdx !== null) {
                    $result[$existingIdx]['hidden_duplicates']++;
                    continue;
                }
            }

            if (count($result) >= $limit) {
                break;
            }

            try {
                $cart = new Cart((int) $row['id_cart']);
                $products = $cart->getProducts(true);
            } catch (Throwable $e) {
                continue;
            }
            if (empty($products)) {
                continue;
            }
            $total = $this->computeCartProductsTotal($cart, $products);
            if ($minAmount > 0 && $total < $minAmount) {
                continue;
            }

            $currency = new Currency((int) ($row['id_currency'] ?: Configuration::get('PS_CURRENCY_DEFAULT')));
            $itemsPreview = [];
            $qtySum = 0;
            foreach ($products as $p) {
                $qty = (int) $p['cart_quantity'];
                $qtySum += $qty;
                $itemsPreview[] = [
                    'name' => (string) $p['name'],
                    'attributes' => (string) ($p['attributes_small'] ?? ''),
                    'qty' => $qty,
                    'total' => $this->formatPrice((float) $p['total_wt'], $currency),
                ];
            }

            // Informational badge if customer placed a prior order within the last 14 days
            $recentOrderId = 0;
            $recentOrderDays = 0;
            if ($latestOrder !== null && $latestOrder['ts'] > 0 && ($now - $latestOrder['ts']) <= (14 * 86400)) {
                $recentOrderId = (int) $latestOrder['id_order'];
                $recentOrderDays = max(0, (int) floor(($now - $latestOrder['ts']) / 86400));
            }

            $idx = count($result);
            $result[] = [
                'id_cart' => (int) $row['id_cart'],
                'id_customer' => $idCustomer,
                'firstname' => (string) $row['firstname'],
                'lastname' => (string) $row['lastname'],
                'email' => (string) $row['email'],
                'newsletter' => (int) $row['newsletter'] === 1,
                'iso_code' => strtoupper((string) ($row['iso_code'] ?: $defaultIso)),
                'date_upd' => (string) $row['date_upd'],
                'items_count' => $qtySum,
                'items' => $itemsPreview,
                'total_raw' => $total,
                'total_formatted' => $this->formatPrice($total, $currency),
                'reminder_count' => (int) $row['reminder_count'],
                'last_reminded' => (string) ($row['last_reminded'] ?? ''),
                'is_optout' => isset($optOutMap[$emailNorm]),
                'in_cooldown' => $inCooldown,
                'cooldown_last_sent' => $inCooldown ? (string) $cooldownInfo['date_sent'] : '',
                'cooldown_days_left' => $inCooldown ? (int) $cooldownInfo['days_left'] : 0,
                'hidden_duplicates' => 0,
                'recent_order_id' => $recentOrderId,
                'recent_order_days' => $recentOrderDays,
            ];

            if ($dedupCustomer) {
                if ($idCustomer > 0) {
                    $seenByCustomer[$idCustomer] = $idx;
                }
                if ($emailNorm !== '') {
                    $seenByEmail[$emailNorm] = $idx;
                }
            }
        }

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getReminderHistory(int $limit = 100): array
    {
        $idShop = (int) $this->context->shop->id;
        $sql = 'SELECT
                rl.*,
                cu.firstname,
                cu.lastname,
                l.iso_code,
                COALESCE(o_direct.id_order, o_later.id_order, 0) AS converted_order_id,
                COALESCE(o_direct.total_paid_tax_incl, o_later.total_paid_tax_incl, 0) AS converted_total
            FROM `' . _DB_PREFIX_ . self::TABLE_LOG . '` rl
            LEFT JOIN `' . _DB_PREFIX_ . 'customer` cu ON cu.id_customer = rl.id_customer
            LEFT JOIN `' . _DB_PREFIX_ . 'lang` l ON l.id_lang = rl.id_lang
            LEFT JOIN `' . _DB_PREFIX_ . 'orders` o_direct
                ON o_direct.id_cart = rl.id_cart AND o_direct.valid = 1
            LEFT JOIN `' . _DB_PREFIX_ . 'orders` o_later
                ON o_later.id_order = (
                    SELECT o2.id_order
                    FROM `' . _DB_PREFIX_ . 'orders` o2
                    WHERE o2.id_customer = rl.id_customer
                      AND o2.valid = 1
                      AND o2.date_add >= rl.date_sent
                      AND o2.date_add <= DATE_ADD(rl.date_sent, INTERVAL 14 DAY)
                    ORDER BY o2.date_add ASC
                    LIMIT 1
                )
            WHERE rl.id_shop = ' . $idShop . '
            ORDER BY rl.date_sent DESC
            LIMIT ' . (int) $limit;

        $rows = Db::getInstance()->executeS($sql);
        if (!is_array($rows)) {
            return [];
        }

        $currency = new Currency((int) Configuration::get('PS_CURRENCY_DEFAULT'));
        $defaultIso = strtoupper((string) Language::getIsoById((int) Configuration::get('PS_LANG_DEFAULT'))) ?: 'EN';
        foreach ($rows as &$r) {
            $r['iso_code'] = strtoupper((string) ($r['iso_code'] ?: $defaultIso));
            $r['cart_total_formatted'] = $this->formatPrice((float) $r['cart_total'], $currency);
            $r['converted_order_id'] = (int) $r['converted_order_id'];
            $r['converted_total_formatted'] = $r['converted_order_id'] > 0
                ? $this->formatPrice((float) $r['converted_total'], $currency)
                : '';
        }
        unset($r);

        return $rows;
    }

    /**
     * @return array{eligible_30d: int, total_sent: int, converted_orders: int, recovered_revenue: string}
     */
    private function getDashboardStats(): array
    {
        $db = Db::getInstance();
        $idShop = (int) $this->context->shop->id;

        $candidateRows = $db->executeS(
            'SELECT c.id_cart, c.id_customer, c.date_upd, cu.email
             FROM `' . _DB_PREFIX_ . 'cart` c
             INNER JOIN `' . _DB_PREFIX_ . 'customer` cu ON cu.id_customer = c.id_customer AND cu.email != ""
             LEFT JOIN `' . _DB_PREFIX_ . 'orders` o ON o.id_cart = c.id_cart
             WHERE c.id_shop = ' . $idShop . '
               AND c.id_customer > 0
               AND o.id_order IS NULL
               AND c.date_upd <= DATE_SUB(NOW(), INTERVAL 2 HOUR)
               AND c.date_upd >= DATE_SUB(NOW(), INTERVAL 30 DAY)
               AND EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'cart_product` cp WHERE cp.id_cart = c.id_cart)
             ORDER BY c.date_upd DESC, c.id_cart DESC'
        );

        $excludeOrdered = $this->isExcludeOrderedEnabled();
        $dedupCustomer = $this->isDedupCustomerEnabled();
        $ordersIndex = $excludeOrdered ? $this->getCustomerOrdersIndex($idShop, 45) : ['by_customer' => [], 'by_email' => []];
        $seenKeys = [];
        $eligible = 0;

        if (is_array($candidateRows)) {
            foreach ($candidateRows as $cr) {
                $idCust = (int) $cr['id_customer'];
                $emailNorm = strtolower(trim((string) $cr['email']));
                $cartUpdTs = (int) strtotime((string) $cr['date_upd']);

                if ($excludeOrdered) {
                    $latestOrder = $this->pickLatestOrderFromIndex($idCust, $emailNorm, $ordersIndex);
                    if ($latestOrder !== null && $cartUpdTs > 0 && $latestOrder['ts'] >= ($cartUpdTs - 3600)) {
                        continue;
                    }
                }

                if ($dedupCustomer) {
                    $dedupKey = $emailNorm !== '' ? ('e:' . $emailNorm) : ('c:' . $idCust);
                    if (isset($seenKeys[$dedupKey])) {
                        continue;
                    }
                    $seenKeys[$dedupKey] = true;
                }

                $eligible++;
            }
        }

        $totalSent = (int) $db->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . self::TABLE_LOG . '` WHERE id_shop = ' . $idShop
        );

        $conv = $db->getRow(
            'SELECT COUNT(DISTINCT conv.id_order) AS cnt, COALESCE(SUM(conv.total_paid_tax_incl), 0) AS rev
             FROM (
                SELECT DISTINCT o.id_order, o.total_paid_tax_incl
                FROM `' . _DB_PREFIX_ . self::TABLE_LOG . '` rl
                INNER JOIN `' . _DB_PREFIX_ . 'orders` o
                    ON o.valid = 1
                    AND (
                        o.id_cart = rl.id_cart
                        OR (o.id_customer = rl.id_customer AND o.date_add >= rl.date_sent AND o.date_add <= DATE_ADD(rl.date_sent, INTERVAL 14 DAY))
                    )
                WHERE rl.id_shop = ' . $idShop . '
             ) conv'
        );

        $currency = new Currency((int) Configuration::get('PS_CURRENCY_DEFAULT'));

        return [
            'eligible_30d' => $eligible,
            'total_sent' => $totalSent,
            'converted_orders' => (int) ($conv['cnt'] ?? 0),
            'recovered_revenue' => $this->formatPrice((float) ($conv['rev'] ?? 0.0), $currency),
        ];
    }

    /**
     * Loads recent non-canceled / non-error orders indexed by id_customer and normalized email
     * (matching in PHP avoids any MySQL collation mismatch).
     *
     * @return array{
     *   by_customer: array<int, array{id_order: int, date_add: string, ts: int}>,
     *   by_email: array<string, array{id_order: int, date_add: string, ts: int}>
     * }
     */
    private function getCustomerOrdersIndex(int $idShop, int $lookbackDays = 45): array
    {
        $stateCond = $this->getNonCanceledOrderStateSql('o');
        $days = max(1, $lookbackDays);

        $rows = Db::getInstance()->executeS(
            'SELECT o.id_order, o.id_customer, o.date_add, cu.email
             FROM `' . _DB_PREFIX_ . 'orders` o
             INNER JOIN `' . _DB_PREFIX_ . 'customer` cu ON cu.id_customer = o.id_customer
             WHERE o.id_shop = ' . $idShop . '
               AND ' . $stateCond . '
               AND o.date_add >= DATE_SUB(NOW(), INTERVAL ' . $days . ' DAY)
             ORDER BY o.date_add DESC, o.id_order DESC'
        );

        $byCustomer = [];
        $byEmail = [];
        if (is_array($rows)) {
            foreach ($rows as $r) {
                $idCust = (int) $r['id_customer'];
                $emailNorm = strtolower(trim((string) $r['email']));
                $ts = (int) strtotime((string) $r['date_add']);
                $entry = [
                    'id_order' => (int) $r['id_order'],
                    'date_add' => (string) $r['date_add'],
                    'ts' => $ts,
                ];
                if ($idCust > 0 && !isset($byCustomer[$idCust])) {
                    $byCustomer[$idCust] = $entry;
                }
                if ($emailNorm !== '' && !isset($byEmail[$emailNorm])) {
                    $byEmail[$emailNorm] = $entry;
                }
            }
        }

        return [
            'by_customer' => $byCustomer,
            'by_email' => $byEmail,
        ];
    }

    /**
     * @param array{
     *   by_customer: array<int, array{id_order: int, date_add: string, ts: int}>,
     *   by_email: array<string, array{id_order: int, date_add: string, ts: int}>
     * } $ordersIndex
     * @return array{id_order: int, date_add: string, ts: int}|null
     */
    private function pickLatestOrderFromIndex(int $idCustomer, string $emailNorm, array $ordersIndex): ?array
    {
        $byCust = ($idCustomer > 0 && isset($ordersIndex['by_customer'][$idCustomer])) ? $ordersIndex['by_customer'][$idCustomer] : null;
        $byMail = ($emailNorm !== '' && isset($ordersIndex['by_email'][$emailNorm])) ? $ordersIndex['by_email'][$emailNorm] : null;

        if ($byCust === null) {
            return $byMail;
        }
        if ($byMail === null) {
            return $byCust;
        }

        return ($byMail['ts'] > $byCust['ts']) ? $byMail : $byCust;
    }

    /**
     * Real-time check before sending: returns an order if this customer or email placed
     * a non-canceled order after (or within 1h before) the cart's last update.
     *
     * @return array{id_order: int, date_add: string}|null
     */
    private function findOrderSinceCart(int $idShop, int $idCustomer, string $email, string $cartDateUpd): ?array
    {
        $ts = (int) strtotime($cartDateUpd);
        if ($ts <= 0) {
            return null;
        }
        $threshold = date('Y-m-d H:i:s', $ts - 3600);
        $stateCond = $this->getNonCanceledOrderStateSql('o');
        $emailNorm = strtolower(trim($email));

        $whoParts = [];
        if ($idCustomer > 0) {
            $whoParts[] = 'o.id_customer = ' . $idCustomer;
        }
        if ($emailNorm !== '') {
            $whoParts[] = 'LOWER(cu.email) = \'' . pSQL($emailNorm) . '\'';
        }
        if (empty($whoParts)) {
            return null;
        }

        $row = Db::getInstance()->getRow(
            'SELECT o.id_order, o.date_add
             FROM `' . _DB_PREFIX_ . 'orders` o
             INNER JOIN `' . _DB_PREFIX_ . 'customer` cu ON cu.id_customer = o.id_customer
             WHERE o.id_shop = ' . $idShop . '
               AND ' . $stateCond . '
               AND o.date_add >= \'' . pSQL($threshold) . '\'
               AND (' . implode(' OR ', $whoParts) . ')
             ORDER BY o.date_add DESC
             LIMIT 1'
        );

        return is_array($row) && !empty($row['id_order'])
            ? ['id_order' => (int) $row['id_order'], 'date_add' => (string) $row['date_add']]
            : null;
    }

    private function getNonCanceledOrderStateSql(string $alias): string
    {
        $canceled = (int) Configuration::get('PS_OS_CANCELED');
        $error = (int) Configuration::get('PS_OS_ERROR');
        $excluded = array_values(array_filter([$canceled, $error], static function (int $v): bool {
            return $v > 0;
        }));

        if (empty($excluded)) {
            return $alias . '.valid = 1';
        }

        return '(' . $alias . '.valid = 1 OR ' . $alias . '.current_state NOT IN (' . implode(',', $excluded) . '))';
    }

    /**
     * @return array<string, array{date_sent: string, ts: int, days_left: int}>
     */
    private function getCooldownMap(int $idShop, int $cooldownDays): array
    {
        if ($cooldownDays <= 0) {
            return [];
        }

        $rows = Db::getInstance()->executeS(
            'SELECT `email`, MAX(`date_sent`) AS last_sent
             FROM `' . _DB_PREFIX_ . self::TABLE_LOG . '`
             WHERE `id_shop` = ' . $idShop . '
               AND `date_sent` >= DATE_SUB(NOW(), INTERVAL ' . $cooldownDays . ' DAY)
             GROUP BY `email`'
        );

        $map = [];
        $now = time();
        if (is_array($rows)) {
            foreach ($rows as $r) {
                $norm = strtolower(trim((string) $r['email']));
                $ts = (int) strtotime((string) $r['last_sent']);
                if ($norm === '' || $ts <= 0) {
                    continue;
                }
                if (!isset($map[$norm]) || $ts > $map[$norm]['ts']) {
                    $expiresAt = $ts + ($cooldownDays * 86400);
                    $daysLeft = max(1, (int) ceil(($expiresAt - $now) / 86400));
                    $map[$norm] = [
                        'date_sent' => (string) $r['last_sent'],
                        'ts' => $ts,
                        'days_left' => $daysLeft,
                    ];
                }
            }
        }

        return $map;
    }

    private function getLastReminderForEmail(int $idShop, string $email): ?string
    {
        $emailNorm = strtolower(trim($email));
        if ($emailNorm === '') {
            return null;
        }

        $val = Db::getInstance()->getValue(
            'SELECT MAX(`date_sent`)
             FROM `' . _DB_PREFIX_ . self::TABLE_LOG . '`
             WHERE `id_shop` = ' . $idShop . '
               AND LOWER(`email`) = \'' . pSQL($emailNorm) . '\''
        );

        return ($val !== false && $val !== null && $val !== '') ? (string) $val : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getOptOutList(int $limit = 50): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . self::TABLE_OPTOUT . '` ORDER BY date_add DESC LIMIT ' . (int) $limit
        );

        return is_array($rows) ? $rows : [];
    }

    private function getReminderCountForCart(int $idCart): int
    {
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . self::TABLE_LOG . '` WHERE id_cart = ' . $idCart
        );
    }

    public function isEmailOptedOut(string $email): bool
    {
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . self::TABLE_OPTOUT . '` WHERE email = \'' . pSQL(strtolower(trim($email))) . '\''
        ) > 0;
    }

    public function recordOptOut(string $email): void
    {
        $normalized = strtolower(trim($email));
        if ($normalized === '' || !Validate::isEmail($normalized)) {
            return;
        }
        Db::getInstance()->execute(
            'INSERT IGNORE INTO `' . _DB_PREFIX_ . self::TABLE_OPTOUT . '` (`email`, `date_add`) VALUES (\'' . pSQL($normalized) . '\', NOW())'
        );
    }

    public function generateCartToken(int $idCart): string
    {
        return hash_hmac('sha256', 'recover:' . $idCart, $this->getModuleSecret());
    }

    public function verifyCartToken(int $idCart, string $token): bool
    {
        return $token !== '' && hash_equals($this->generateCartToken($idCart), $token);
    }

    public function generateOptOutToken(string $email): string
    {
        return hash_hmac('sha256', 'optout:' . strtolower(trim($email)), $this->getModuleSecret());
    }

    public function verifyOptOutToken(string $email, string $token): bool
    {
        return $token !== '' && hash_equals($this->generateOptOutToken($email), $token);
    }

    private function resolveMailLangId(int $idLang): int
    {
        $iso = strtolower((string) Language::getIsoById($idLang));
        if ($iso !== '' && $this->ensureMailTemplatesForLang($iso)) {
            return $idLang;
        }

        // Read-only filesystem fallback: pick any installed language that already has the
        // universal placeholder template (all visible text is injected via $templateVars).
        foreach (['en', 'fr', 'nl'] as $fallbackIso) {
            $fbId = (int) Language::getIdByIso($fallbackIso);
            if ($fbId > 0 && is_file($this->local_path . 'mails/' . $fallbackIso . '/cart_reminder.html')) {
                return $fbId;
            }
        }
        foreach (Language::getLanguages(false) as $lang) {
            $lIso = strtolower((string) ($lang['iso_code'] ?? ''));
            if ($lIso !== '' && is_file($this->local_path . 'mails/' . $lIso . '/cart_reminder.html')) {
                return (int) $lang['id_lang'];
            }
        }

        return (int) Configuration::get('PS_LANG_DEFAULT');
    }

    /**
     * @return array{subject: string, greeting: string, intro: string, cta_label: string, signature: string, voucher_title: string, voucher_note: string}
     */
    private function getLocalizedTexts(int $idLang, string $iso, ?string $shopName = null): array
    {
        $pack = $this->getLocalePack($iso, $shopName);
        $defaultVoucherNote = (string) $pack['voucher_use'] . ' · ' . (string) $pack['voucher_valid'] . '{date}';

        $subject = trim((string) Configuration::get(self::CFG_SUBJECT, $idLang));
        $greeting = trim((string) Configuration::get(self::CFG_GREETING, $idLang));
        $intro = trim((string) Configuration::get(self::CFG_INTRO, $idLang));
        $ctaLabel = trim((string) Configuration::get(self::CFG_CTA_LABEL, $idLang));
        $signature = trim((string) Configuration::get(self::CFG_SIGNATURE, $idLang));
        $voucherTitle = trim((string) Configuration::get(self::CFG_VOUCHER_TITLE, $idLang));
        $voucherNote = trim((string) Configuration::get(self::CFG_VOUCHER_NOTE, $idLang));

        return [
            'subject' => $subject !== '' ? $subject : (string) $pack['subject'],
            'greeting' => $greeting !== '' ? $greeting : (string) $pack['greeting'],
            'intro' => $intro !== '' ? $intro : (string) $pack['intro'],
            'cta_label' => $ctaLabel !== '' ? $ctaLabel : (string) $pack['cta_label'],
            'signature' => $signature !== '' ? $signature : (string) $pack['signature'],
            'voucher_title' => $voucherTitle !== '' ? $voucherTitle : (string) $pack['voucher_title'],
            'voucher_note' => $voucherNote !== '' ? $voucherNote : $defaultVoucherNote,
        ];
    }

    private function renderGreeting(string $template, string $firstname, string $lastname): string
    {
        $out = str_replace(
            ['{firstname}', '{lastname}'],
            [trim($firstname), trim($lastname)],
            $template
        );
        $out = (string) preg_replace('/\s+,/', ',', trim($out));
        $out = (string) preg_replace('/\s{2,}/', ' ', $out);

        return $out;
    }

    private function getShopLogoUrl(int $idShop): string
    {
        $logo = (string) (Configuration::get('PS_LOGO_MAIL', null, null, $idShop) ?: Configuration::get('PS_LOGO', null, null, $idShop));
        $base = Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . 'img/';

        return $logo !== '' ? $base . $logo : $base . 'logo.jpg';
    }

    /**
     * @param array<int, array<string, mixed>> $products
     */
    private function computeCartProductsTotal(Cart $cart, array $products): float
    {
        try {
            return (float) $cart->getOrderTotal(true, Cart::BOTH_WITHOUT_SHIPPING);
        } catch (Throwable $e) {
            $sum = 0.0;
            foreach ($products as $p) {
                $sum += (float) ($p['total_wt'] ?? 0.0);
            }
            return $sum;
        }
    }

    private function formatPrice(float $amount, Currency $currency): string
    {
        try {
            if (method_exists($this->context, 'getCurrentLocale')) {
                $locale = $this->context->getCurrentLocale();
                if ($locale !== null && !empty($currency->iso_code)) {
                    return $locale->formatPrice($amount, (string) $currency->iso_code);
                }
            }
        } catch (Throwable $e) {
            // Fallback below
        }

        if (!empty($currency->symbol)) {
            $symbol = (string) $currency->symbol;
        } elseif (!empty($currency->sign)) {
            $symbol = (string) $currency->sign;
        } else {
            $symbol = '€';
        }

        return number_format($amount, 2, ',', ' ') . ' ' . $symbol;
    }
}
