<?php
class Setting {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Get application settings (single row).
     */
    public function get() {
        $this->ensureSchema();
        $stmt = $this->db->query("SELECT * FROM app_settings WHERE id = 1");
        $settings = $stmt->fetch();
        if (!$settings) {
            // Auto-seed if missing
            $this->db->exec("INSERT INTO app_settings (id, app_name_short, app_name_long, company_name_short, company_name_long) VALUES (1, 'BMC PORTAL', 'Occupational Health & Safety Portal', 'BMC', 'BMC Project') ON DUPLICATE KEY UPDATE id=id");
            $stmt = $this->db->query("SELECT * FROM app_settings WHERE id = 1");
            $settings = $stmt->fetch();
        }
        return $settings;
    }

    public function ensureSchema() {
        try {
            $this->db->exec("ALTER TABLE `app_settings` ADD COLUMN `mine_permit_nama_pejabat` VARCHAR(255) NULL DEFAULT 'AHMAD SULTON'");
        } catch (Exception $e) {}
        try {
            $this->db->exec("ALTER TABLE `app_settings` ADD COLUMN `mine_permit_jabatan_pejabat` VARCHAR(255) NULL DEFAULT 'PJS KEPALA TEKNIK TAMBANG'");
        } catch (Exception $e) {}
        try {
            $this->db->exec("ALTER TABLE `app_settings` ADD COLUMN `mine_permit_ttd_pejabat` VARCHAR(255) NULL");
        } catch (Exception $e) {}
        try {
            $this->db->exec("ALTER TABLE `app_settings` ADD COLUMN `smtp_config` TEXT NULL");
        } catch (Exception $e) {}
        try {
            $this->db->exec("ALTER TABLE `app_settings` ADD COLUMN `sleeptime_api_token` VARCHAR(128) NULL");
        } catch (Exception $e) {}
        try {
            $chk = $this->db->query("SELECT sleeptime_api_token FROM `app_settings` WHERE id = 1")->fetchColumn();
            if (empty($chk)) {
                $newToken = bin2hex(random_bytes(24));
                $upd = $this->db->prepare("UPDATE `app_settings` SET sleeptime_api_token = :tok WHERE id = 1");
                $upd->execute([':tok' => $newToken]);
            }
        } catch (Exception $e) {}
    }

    /**
     * Update application settings.
     */
    public function update($app_name_short, $app_name_long, $company_name_short, $company_name_long, $logo_path = null, $storage_provider = null, $storage_config = null) {
        $params = [
            ':ans' => $app_name_short,
            ':anl' => $app_name_long,
            ':cns' => $company_name_short,
            ':cnl' => $company_name_long,
        ];

        $logoSql = '';
        if ($logo_path !== null) {
            $logoSql = ', logo_path = :logo_path';
            $params[':logo_path'] = $logo_path;
        }

        $storageSql = '';
        if ($storage_provider !== null) {
            $storageSql = ', storage_provider = :sp, storage_config = :sc';
            $params[':sp'] = $storage_provider;
            $params[':sc'] = $storage_config;
        }

        $stmt = $this->db->prepare(
            "UPDATE app_settings SET app_name_short = :ans, app_name_long = :anl, company_name_short = :cns, company_name_long = :cnl"
            . $logoSql . $storageSql . " WHERE id = 1"
        );
        return $stmt->execute($params);
    }

    /**
     * Update storage settings only.
     */
    public function updateStorage($storage_provider, $storage_config) {
        $stmt = $this->db->prepare(
            "UPDATE app_settings SET storage_provider = :sp, storage_config = :sc WHERE id = 1"
        );
        return $stmt->execute([
            ':sp' => $storage_provider,
            ':sc' => $storage_config
        ]);
    }

    /**
     * Update SMTP email settings only.
     */
    public function updateSmtp($smtp_config) {
        $this->ensureSchema();
        $stmt = $this->db->prepare("UPDATE app_settings SET smtp_config = :smtp WHERE id = 1");
        return $stmt->execute([':smtp' => $smtp_config]);
    }

    /**
     * Update Mine Permit Officer settings.
     */
    public function updateMinePermitOfficer($nama_pejabat, $jabatan_pejabat, $ttd_pejabat = null) {
        $this->ensureSchema();
        $params = [
            ':np' => $nama_pejabat,
            ':jp' => $jabatan_pejabat
        ];
        $ttdSql = '';
        if ($ttd_pejabat !== null) {
            $ttdSql = ', mine_permit_ttd_pejabat = :tp';
            $params[':tp'] = $ttd_pejabat;
        }

        $stmt = $this->db->prepare(
            "UPDATE app_settings SET mine_permit_nama_pejabat = :np, mine_permit_jabatan_pejabat = :jp" . $ttdSql . " WHERE id = 1"
        );
        return $stmt->execute($params);
    }

    /**
     * Delete Mine Permit Officer Signature.
     */
    public function deleteMinePermitOfficerSignature() {
        $this->ensureSchema();
        $stmt = $this->db->prepare("UPDATE app_settings SET mine_permit_ttd_pejabat = NULL WHERE id = 1");
        return $stmt->execute();
    }

    /**
     * Load settings into session for global access across all pages.
     */
    public static function load() {
        $setting = new self();
        $data = $setting->get();
        $_SESSION['app_settings'] = [
            'app_name_short'            => $data['app_name_short']            ?? 'BMC PORTAL',
            'app_name_long'             => $data['app_name_long']             ?? 'Occupational Health & Safety Portal',
            'company_name_short'        => $data['company_name_short']        ?? 'BMC',
            'company_name_long'         => $data['company_name_long']         ?? 'BMC Project',
            'logo_path'                 => $data['logo_path']                 ?? null,
            'storage_provider'          => $data['storage_provider']          ?? 'local',
            'storage_config'            => isset($data['storage_config']) ? json_decode($data['storage_config'], true) : [],
            'smtp_config'               => isset($data['smtp_config']) ? (json_decode($data['smtp_config'], true) ?: []) : [],
            'sleeptime_api_token'       => $data['sleeptime_api_token'] ?? '',
            'mine_permit_nama_pejabat'   => !empty($data['mine_permit_nama_pejabat']) ? $data['mine_permit_nama_pejabat'] : 'AHMAD SULTON',
            'mine_permit_jabatan_pejabat' => !empty($data['mine_permit_jabatan_pejabat']) ? $data['mine_permit_jabatan_pejabat'] : 'PJS KEPALA TEKNIK TAMBANG',
            'mine_permit_ttd_pejabat'    => $data['mine_permit_ttd_pejabat']    ?? null,
        ];
    }
}
