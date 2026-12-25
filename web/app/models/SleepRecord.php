<?php
class SleepRecord {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->ensureTableExists();
    }

    public function ensureTableExists() {
        $sql = "CREATE TABLE IF NOT EXISTS `driver_sleep_records` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `tanggal` DATE NOT NULL,
            `shift` VARCHAR(50) NOT NULL DEFAULT 'Shift 1 (Pagi)',
            `nik` VARCHAR(100) NOT NULL,
            `nama_driver` VARCHAR(255) NOT NULL,
            `perusahaan` VARCHAR(255) NULL,
            `departemen` VARCHAR(255) NULL,
            `no_unit` VARCHAR(100) NULL,
            `jam_mulai_tidur` TIME NOT NULL,
            `jam_bangun` TIME NOT NULL,
            `durasi_tidur` DECIMAL(5,2) NOT NULL DEFAULT 0,
            `status_fit` VARCHAR(50) NOT NULL DEFAULT 'FIT',
            `catatan` TEXT NULL,
            `evidence_path` TEXT NULL,
            `sumber` VARCHAR(80) NOT NULL DEFAULT 'Manual',
            `dicatat_oleh` VARCHAR(255) NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_sleep_tanggal` (`tanggal`),
            INDEX `idx_sleep_nik` (`nik`),
            INDEX `idx_sleep_status` (`status_fit`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $this->db->exec($sql);
        try {
            $this->db->exec("ALTER TABLE `driver_sleep_records` ADD COLUMN `sumber` VARCHAR(80) NOT NULL DEFAULT 'Manual' AFTER `catatan`");
        } catch (Exception $e) {}
        try {
            $this->db->exec("ALTER TABLE `driver_sleep_records` ADD COLUMN `evidence_path` TEXT NULL AFTER `catatan`");
        } catch (Exception $e) {}

        // Sinkronkan status_fit data lama agar sesuai ambang batas terbaru (FIT >= 6.0, Pantauan 5.0-5.9, UNFIT < 5.0)
        // dan hitung ulang akumulasi tambahan tidur (06:00-18:00) jika sudah ada tidur malam (18:00 H-1 - 06:00 H) pada periode yang sama
        try {
            $this->db->exec("
                UPDATE `driver_sleep_records`
                SET `status_fit` = CASE
                    WHEN `durasi_tidur` >= 6.0 THEN 'FIT'
                    WHEN `durasi_tidur` >= 5.0 THEN 'PERLU PANTAUAN'
                    ELSE 'UNFIT'
                END
                WHERE `status_fit` NOT IN ('ISTIRAHAT SIANG', 'ISTIRAHAT MALAM')
                  AND (
                        (`durasi_tidur` >= 6.0 AND `status_fit` != 'FIT')
                     OR (`durasi_tidur` >= 5.0 AND `durasi_tidur` < 6.0 AND `status_fit` != 'PERLU PANTAUAN')
                     OR (`durasi_tidur` < 5.0 AND `status_fit` != 'UNFIT')
                  )
            ");
            $this->db->exec("
                UPDATE `driver_sleep_records` d
                JOIN (
                    SELECT LOWER(TRIM(nik)) AS nik_key, tanggal, SUM(durasi_tidur) AS night_hrs
                    FROM `driver_sleep_records`
                    WHERE (TIME(`jam_mulai_tidur`) >= '18:00:00' OR TIME(`jam_mulai_tidur`) < '06:00:00')
                      AND `status_fit` NOT IN ('ISTIRAHAT SIANG', 'ISTIRAHAT MALAM')
                    GROUP BY LOWER(TRIM(nik)), tanggal
                ) n ON LOWER(TRIM(d.nik)) = n.nik_key AND d.tanggal = n.tanggal
                SET
                    d.`status_fit` = CASE
                        WHEN (n.night_hrs + d.`durasi_tidur`) >= 6.0 THEN 'FIT'
                        WHEN (n.night_hrs + d.`durasi_tidur`) >= 5.0 THEN 'PERLU PANTAUAN'
                        ELSE 'UNFIT'
                    END,
                    d.`catatan` = CASE
                        WHEN (d.`catatan` IS NULL OR d.`catatan` = '' OR d.`catatan` LIKE 'Tambahan tidur (Akumulasi:%')
                        THEN CONCAT('Tambahan tidur (Akumulasi: ', ROUND(n.night_hrs, 1), ' + ', ROUND(d.`durasi_tidur`, 1), ' = ', ROUND(n.night_hrs + d.`durasi_tidur`, 1), ' Jam)')
                        ELSE d.`catatan`
                    END
                WHERE TIME(d.`jam_mulai_tidur`) >= '06:00:00'
                  AND TIME(d.`jam_mulai_tidur`) < '18:00:00'
                  AND TIME(d.`jam_bangun`) >= '06:00:00'
                  AND TIME(d.`jam_bangun`) <= '18:00:00'
                  AND d.`status_fit` NOT IN ('ISTIRAHAT SIANG', 'ISTIRAHAT MALAM')
                  AND n.night_hrs > 0
                  AND n.night_hrs < 6.0
                  AND d.`status_fit` != CASE
                        WHEN (n.night_hrs + d.`durasi_tidur`) >= 6.0 THEN 'FIT'
                        WHEN (n.night_hrs + d.`durasi_tidur`) >= 5.0 THEN 'PERLU PANTAUAN'
                        ELSE 'UNFIT'
                      END
            ");
        } catch (Exception $e) {}
    }

    public static function calculateSleepDuration(string $startTime, string $endTime): float {
        $startParts = explode(':', $startTime);
        $endParts   = explode(':', $endTime);
        if (count($startParts) < 2 || count($endParts) < 2) {
            return 0.0;
        }
        $startMins = ((int)$startParts[0] * 60) + (int)$startParts[1];
        $endMins   = ((int)$endParts[0] * 60) + (int)$endParts[1];
        if ($endMins <= $startMins) {
            $endMins += 24 * 60; // Lintas tengah malam
        }
        return round(($endMins - $startMins) / 60, 2);
    }

    public static function isDaytimeBreakWindow(float $hours, string $startTime = '', string $endTime = ''): bool {
        if ($hours <= 0 || $hours >= 2.5 || $startTime === '' || $endTime === '') {
            return false;
        }
        $startParts = explode(':', $startTime);
        $endParts   = explode(':', $endTime);
        if (count($startParts) < 2 || count($endParts) < 2) {
            return false;
        }
        $startHour = (int)$startParts[0];
        $endHour   = (int)$endParts[0];
        $startMins = ($startHour * 60) + (int)$startParts[1];
        $endMins   = ($endHour * 60) + (int)$endParts[1];
        // Tidur singkat pada jam istirahat siang (11:00 - 15:59, tidak lintas hari, < 2.5 jam)
        return $endMins > $startMins
            && $startHour >= 11 && $startHour <= 14
            && $endHour >= 11 && $endHour <= 15;
    }

    public static function isNightBreakWindow(float $hours, string $startTime = '', string $endTime = ''): bool {
        if ($hours <= 0 || $hours >= 2.5 || $startTime === '' || $endTime === '') {
            return false;
        }
        $startParts = explode(':', $startTime);
        $endParts   = explode(':', $endTime);
        if (count($startParts) < 2 || count($endParts) < 2) {
            return false;
        }
        $startHour = (int)$startParts[0];
        $endHour   = (int)$endParts[0];
        // Tidur singkat pada jam istirahat kerja malam (23:00 - 03:59, < 2.5 jam)
        $startOk = ($startHour >= 23 || $startHour <= 3);
        $endOk   = ($endHour >= 23 || $endHour <= 4);
        return $startOk && $endOk;
    }

    public function hasMainSleepForShift(string $nik, string $tanggal, string $shift): bool {
        if ($nik === '' || $tanggal === '') {
            return false;
        }
        if ($shift === 'Shift 2 (Malam)') {
            // Untuk istirahat malam, tidur utama siangnya bisa di tanggal yang sama atau H-1
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM driver_sleep_records
                WHERE LOWER(TRIM(nik)) = :nik
                  AND tanggal IN (:tgl, DATE_SUB(:tgl2, INTERVAL 1 DAY))
                  AND durasi_tidur >= 2.5
                  AND status_fit NOT IN ('ISTIRAHAT SIANG', 'ISTIRAHAT MALAM')
            ");
            $stmt->execute([
                ':nik'  => strtolower(trim($nik)),
                ':tgl'  => $tanggal,
                ':tgl2' => $tanggal,
            ]);
            return (int)$stmt->fetchColumn() > 0;
        }

        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM driver_sleep_records
            WHERE LOWER(TRIM(nik)) = :nik
              AND tanggal = :tgl
              AND durasi_tidur >= 2.5
              AND status_fit NOT IN ('ISTIRAHAT SIANG', 'ISTIRAHAT MALAM')
        ");
        $stmt->execute([
            ':nik' => strtolower(trim($nik)),
            ':tgl' => $tanggal,
        ]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Cek apakah sesi tidur berada pada rentang tambahan siang (06:00 - 18:00 pada hari yang sama)
     */
    public static function isDayAdditionalWindow(string $startTime, string $endTime): bool {
        $startParts = explode(':', $startTime);
        $endParts   = explode(':', $endTime);
        if (count($startParts) < 2 || count($endParts) < 2) {
            return false;
        }
        $startMins = ((int)$startParts[0] * 60) + (int)$startParts[1];
        $endMins   = ((int)$endParts[0] * 60) + (int)$endParts[1];
        return $endMins > $startMins && $startMins >= 360 && $endMins <= 1080;
    }

    /**
     * Total jam tidur malam (18:00 H-1 s/d 06:00 H) pada tanggal periode yang sama
     */
    public function getNightSleepHoursForPeriod(string $nik, string $tanggal, ?int $excludeId = null): float {
        if ($nik === '' || $tanggal === '') {
            return 0.0;
        }
        $sql = "
            SELECT COALESCE(SUM(durasi_tidur), 0)
            FROM driver_sleep_records
            WHERE LOWER(TRIM(nik)) = :nik
              AND tanggal = :tgl
              AND (TIME(jam_mulai_tidur) >= '18:00:00' OR TIME(jam_mulai_tidur) < '06:00:00')
              AND status_fit NOT IN ('ISTIRAHAT SIANG', 'ISTIRAHAT MALAM')
        ";
        $params = [
            ':nik' => strtolower(trim($nik)),
            ':tgl' => $tanggal,
        ];
        if ($excludeId !== null) {
            $sql .= " AND id != :ex_id";
            $params[':ex_id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return round((float)$stmt->fetchColumn(), 2);
    }

    public function resolveStatusWithContext(float $hours, string $startTime, string $endTime, string $nik = '', string $tanggal = '', ?int $excludeId = null, ?string &$autoNote = null): string {
        $autoNote = null;
        if ($nik !== '' && $tanggal !== '' && self::isDayAdditionalWindow($startTime, $endTime)) {
            $nightHours = $this->getNightSleepHoursForPeriod($nik, $tanggal, $excludeId);
            if ($nightHours > 0) {
                if ($nightHours >= 6.0 && self::isDaytimeBreakWindow($hours, $startTime, $endTime)) {
                    return 'ISTIRAHAT SIANG';
                }
                if ($nightHours < 6.0) {
                    $accumulated = round($nightHours + $hours, 2);
                    $autoNote = "Tambahan tidur (Akumulasi: " . round($nightHours, 1) . " + " . round($hours, 1) . " = " . round($accumulated, 1) . " Jam)";
                    return self::determineFitStatus($accumulated);
                }
            }
        }
        if (self::isDaytimeBreakWindow($hours, $startTime, $endTime)) {
            if ($nik === '' || $tanggal === '' || $this->hasMainSleepForShift($nik, $tanggal, 'Shift 1 (Pagi)')) {
                return 'ISTIRAHAT SIANG';
            }
        }
        if (self::isNightBreakWindow($hours, $startTime, $endTime) && $nik !== '' && $tanggal !== '') {
            if ($this->hasMainSleepForShift($nik, $tanggal, 'Shift 2 (Malam)')) {
                return 'ISTIRAHAT MALAM';
            }
        }
        return self::determineFitStatus($hours);
    }

    public static function determineFitStatus(float $hours, string $startTime = '', string $endTime = ''): string {
        if ($hours >= 6.0) {
            return 'FIT';
        }
        if ($hours >= 5.0) {
            return 'PERLU PANTAUAN';
        }
        return 'UNFIT';
    }

    private function buildWhereClause($startDate, $endDate, $statusFilter, $search, &$params): string {
        $where = ['1=1'];
        if (!empty($startDate)) {
            $where[] = 'tanggal >= :start_date';
            $params[':start_date'] = $startDate;
        }
        if (!empty($endDate)) {
            $where[] = 'tanggal <= :end_date';
            $params[':end_date'] = $endDate;
        }
        if (!empty($statusFilter) && $statusFilter !== 'all') {
            if ($statusFilter === 'no_rest') {
                $where[] = "status_fit NOT IN ('ISTIRAHAT SIANG', 'ISTIRAHAT MALAM')";
            } else {
                $where[] = 'status_fit = :status_fit';
                $params[':status_fit'] = $statusFilter;
            }
        }
        if (!empty($search)) {
            $where[] = '(LOWER(nama_driver) LIKE :s1 OR LOWER(nik) LIKE :s2 OR LOWER(COALESCE(no_unit, \'\')) LIKE :s3 OR LOWER(COALESCE(perusahaan, \'\')) LIKE :s4)';
            $term = '%' . strtolower(trim($search)) . '%';
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
        }
        return implode(' AND ', $where);
    }

    public function getSummary($startDate = '', $endDate = '', $search = ''): array {
        $params = [];
        $whereSql = $this->buildWhereClause($startDate, $endDate, 'all', $search, $params);
        $sql = "SELECT
                    COUNT(*) AS total_cek,
                    SUM(CASE WHEN status_fit = 'FIT' THEN 1 ELSE 0 END) AS total_fit,
                    SUM(CASE WHEN status_fit = 'PERLU PANTAUAN' THEN 1 ELSE 0 END) AS total_pantauan,
                    SUM(CASE WHEN status_fit = 'UNFIT' THEN 1 ELSE 0 END) AS total_unfit,
                    ROUND(AVG(CASE WHEN status_fit NOT IN ('ISTIRAHAT SIANG', 'ISTIRAHAT MALAM') THEN durasi_tidur ELSE NULL END), 2) AS avg_durasi
                FROM driver_sleep_records
                WHERE {$whereSql}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return [
            'total_cek'      => (int)($row['total_cek'] ?? 0),
            'total_fit'      => (int)($row['total_fit'] ?? 0),
            'total_pantauan' => (int)($row['total_pantauan'] ?? 0),
            'total_unfit'    => (int)($row['total_unfit'] ?? 0),
            'avg_durasi'     => (float)($row['avg_durasi'] ?? 0),
        ];
    }

    public function getCount($startDate = '', $endDate = '', $statusFilter = 'all', $search = ''): int {
        $params = [];
        $whereSql = $this->buildWhereClause($startDate, $endDate, $statusFilter, $search, $params);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM driver_sleep_records WHERE {$whereSql}");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function getPaginated($limit, $offset, $startDate = '', $endDate = '', $statusFilter = 'all', $search = ''): array {
        $params = [];
        $whereSql = $this->buildWhereClause($startDate, $endDate, $statusFilter, $search, $params);
        $sql = "SELECT * FROM driver_sleep_records WHERE {$whereSql} ORDER BY tanggal DESC, id DESC LIMIT :lim OFFSET :off";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAllForExport($startDate = '', $endDate = '', $statusFilter = 'all', $search = ''): array {
        $params = [];
        $whereSql = $this->buildWhereClause($startDate, $endDate, $statusFilter, $search, $params);
        $stmt = $this->db->prepare("SELECT * FROM driver_sleep_records WHERE {$whereSql} ORDER BY tanggal DESC, id DESC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create(array $data): bool {
        $durasi = self::calculateSleepDuration($data['jam_mulai_tidur'], $data['jam_bangun']);
        $autoNote = null;
        $status = $this->resolveStatusWithContext($durasi, $data['jam_mulai_tidur'], $data['jam_bangun'], (string)($data['nik'] ?? ''), (string)($data['tanggal'] ?? ''), null, $autoNote);
        $catatan = trim((string)($data['catatan'] ?? ''));
        if ($catatan === '' && $autoNote !== null) {
            $catatan = $autoNote;
        }

        $stmt = $this->db->prepare("
            INSERT INTO driver_sleep_records
            (tanggal, shift, nik, nama_driver, perusahaan, departemen, no_unit, jam_mulai_tidur, jam_bangun, durasi_tidur, status_fit, catatan, evidence_path, sumber, dicatat_oleh)
            VALUES
            (:tanggal, :shift, :nik, :nama_driver, :perusahaan, :departemen, :no_unit, :jam_mulai_tidur, :jam_bangun, :durasi_tidur, :status_fit, :catatan, :evidence_path, :sumber, :dicatat_oleh)
        ");
        return $stmt->execute([
            ':tanggal'         => $data['tanggal'],
            ':shift'           => $data['shift'],
            ':nik'             => $data['nik'],
            ':nama_driver'     => $data['nama_driver'],
            ':perusahaan'      => $data['perusahaan'] ?: null,
            ':departemen'      => $data['departemen'] ?: null,
            ':no_unit'         => $data['no_unit'] ?: null,
            ':jam_mulai_tidur' => $data['jam_mulai_tidur'],
            ':jam_bangun'      => $data['jam_bangun'],
            ':durasi_tidur'    => $durasi,
            ':status_fit'      => $status,
            ':catatan'         => $catatan ?: null,
            ':evidence_path'   => !empty($data['evidence_path']) ? $data['evidence_path'] : null,
            ':sumber'          => !empty($data['sumber']) ? $data['sumber'] : 'Manual',
            ':dicatat_oleh'    => $data['dicatat_oleh'] ?: null,
        ]);
    }

    public function upsertFromSync(array $data): bool {
        $durasi = self::calculateSleepDuration($data['jam_mulai_tidur'], $data['jam_bangun']);
        $resolvedStatus = $this->resolveStatusWithContext($durasi, $data['jam_mulai_tidur'], $data['jam_bangun'], (string)($data['nik'] ?? ''), (string)($data['tanggal'] ?? ''));
        $isNap = in_array($resolvedStatus, ['ISTIRAHAT SIANG', 'ISTIRAHAT MALAM'], true) ? 1 : 0;
        $isDayExtra = (!$isNap && self::isDayAdditionalWindow($data['jam_mulai_tidur'], $data['jam_bangun'])) ? 1 : 0;

        $slotClause = $isNap
            ? "status_fit IN ('ISTIRAHAT SIANG', 'ISTIRAHAT MALAM')"
            : ($isDayExtra
                ? "status_fit NOT IN ('ISTIRAHAT SIANG', 'ISTIRAHAT MALAM') AND TIME(jam_mulai_tidur) >= '06:00:00' AND TIME(jam_mulai_tidur) < '18:00:00'"
                : "status_fit NOT IN ('ISTIRAHAT SIANG', 'ISTIRAHAT MALAM') AND (TIME(jam_mulai_tidur) >= '18:00:00' OR TIME(jam_mulai_tidur) < '06:00:00')");

        $chk = $this->db->prepare("
            SELECT id FROM driver_sleep_records
            WHERE LOWER(TRIM(nik)) = :nik
              AND tanggal = :tanggal
              AND {$slotClause}
            LIMIT 1
        ");
        $chk->execute([
            ':nik'     => strtolower(trim((string)$data['nik'])),
            ':tanggal' => $data['tanggal'],
        ]);
        $existingId = $chk->fetchColumn();
        if ($existingId) {
            return $this->update((int)$existingId, $data);
        }
        return $this->create($data);
    }

    public function update(int $id, array $data): bool {
        $durasi = self::calculateSleepDuration($data['jam_mulai_tidur'], $data['jam_bangun']);
        $autoNote = null;
        $status = $this->resolveStatusWithContext($durasi, $data['jam_mulai_tidur'], $data['jam_bangun'], (string)($data['nik'] ?? ''), (string)($data['tanggal'] ?? ''), $id, $autoNote);
        $catatan = trim((string)($data['catatan'] ?? ''));
        if ($catatan === '' && $autoNote !== null) {
            $catatan = $autoNote;
        }

        $evidenceSql = !empty($data['evidence_path']) ? ", evidence_path = :evidence_path" : "";
        $stmt = $this->db->prepare("
            UPDATE driver_sleep_records SET
                tanggal = :tanggal,
                shift = :shift,
                nik = :nik,
                nama_driver = :nama_driver,
                perusahaan = :perusahaan,
                departemen = :departemen,
                no_unit = :no_unit,
                jam_mulai_tidur = :jam_mulai_tidur,
                jam_bangun = :jam_bangun,
                durasi_tidur = :durasi_tidur,
                status_fit = :status_fit,
                catatan = :catatan{$evidenceSql}
            WHERE id = :id
        ");
        $params = [
            ':id'              => $id,
            ':tanggal'         => $data['tanggal'],
            ':shift'           => $data['shift'],
            ':nik'             => $data['nik'],
            ':nama_driver'     => $data['nama_driver'],
            ':perusahaan'      => $data['perusahaan'] ?: null,
            ':departemen'      => $data['departemen'] ?: null,
            ':no_unit'         => $data['no_unit'] ?: null,
            ':jam_mulai_tidur' => $data['jam_mulai_tidur'],
            ':jam_bangun'      => $data['jam_bangun'],
            ':durasi_tidur'    => $durasi,
            ':status_fit'      => $status,
            ':catatan'         => $catatan ?: null,
        ];
        if (!empty($data['evidence_path'])) {
            $params[':evidence_path'] = $data['evidence_path'];
        }
        return $stmt->execute($params);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM driver_sleep_records WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
