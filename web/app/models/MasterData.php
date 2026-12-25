<?php
class MasterData {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->ensureTablesExist();
    }

    /**
     * Memastikan tabel companies, departments, dan positions tersedia di database
     */
    public function ensureTablesExist() {
        try {
            $queries = [
                "CREATE TABLE IF NOT EXISTS `companies` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `nama_perusahaan` VARCHAR(255) NOT NULL UNIQUE,
                    `kode` VARCHAR(50) NULL,
                    `status` ENUM('aktif', 'non-aktif') DEFAULT 'aktif',
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

                "CREATE TABLE IF NOT EXISTS `departments` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `nama_departemen` VARCHAR(255) NOT NULL UNIQUE,
                    `kode` VARCHAR(50) NULL,
                    `status` ENUM('aktif', 'non-aktif') DEFAULT 'aktif',
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

                "CREATE TABLE IF NOT EXISTS `positions` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `nama_jabatan` VARCHAR(255) NOT NULL UNIQUE,
                    `kode` VARCHAR(50) NULL,
                    `status` ENUM('aktif', 'non-aktif') DEFAULT 'aktif',
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

                "CREATE TABLE IF NOT EXISTS `sub_departments` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `department_id` INT NULL,
                    `nama_sub_departemen` VARCHAR(255) NOT NULL,
                    `kode` VARCHAR(50) NULL,
                    `status` ENUM('aktif', 'non-aktif') DEFAULT 'aktif',
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY `uniq_dept_sub` (`department_id`, `nama_sub_departemen`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

                "CREATE TABLE IF NOT EXISTS `fatigue_devices` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `device_id` VARCHAR(120) NOT NULL UNIQUE,
                    `device_name` VARCHAR(255) NULL,
                    `nik` VARCHAR(100) NULL,
                    `nama_driver` VARCHAR(255) NULL,
                    `perusahaan` VARCHAR(255) NULL,
                    `app_version` VARCHAR(50) NULL,
                    `status` ENUM('aktif', 'non-aktif') DEFAULT 'aktif',
                    `last_sync_at` DATETIME NULL,
                    `last_sync_status` VARCHAR(255) NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
            ];

            foreach ($queries as $q) {
                $this->db->exec($q);
            }
            try {
                $this->db->exec("ALTER TABLE `departments` ADD COLUMN `email_pic` TEXT NULL AFTER `kode`");
            } catch (Exception $e) {}
        } catch (Exception $e) {
            // Abaikan jika tabel sudah ada atau ada isu elevasi
        }
    }

    /**
     * Sinkronisasi data unik dari tabel members ke master data
     */
    public function seedFromMembers() {
        try {
            $this->db->exec("INSERT IGNORE INTO `companies` (`nama_perusahaan`) 
                             SELECT DISTINCT TRIM(`perusahaan`) FROM `members` 
                             WHERE `perusahaan` IS NOT NULL AND TRIM(`perusahaan`) != ''");

            $this->db->exec("INSERT IGNORE INTO `departments` (`nama_departemen`) 
                             SELECT DISTINCT TRIM(`departemen`) FROM `members` 
                             WHERE `departemen` IS NOT NULL AND TRIM(`departemen`) != ''");

            $this->db->exec("INSERT IGNORE INTO `positions` (`nama_jabatan`) 
                             SELECT DISTINCT TRIM(`jabatan`) FROM `members` 
                             WHERE `jabatan` IS NOT NULL AND TRIM(`jabatan`) != ''");
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PERUSAHAAN (COMPANIES)
    // ─────────────────────────────────────────────────────────────────────────
    public function getCompanies($search = '', $activeOnly = false) {
        $sql = "SELECT id, nama_perusahaan, kode, status, created_at FROM companies WHERE 1=1";
        $params = [];

        if ($activeOnly) {
            $sql .= " AND status = 'aktif'";
        }

        if (!empty($search)) {
            $sql .= " AND (LOWER(nama_perusahaan) LIKE :search OR LOWER(kode) LIKE :search2)";
            $searchTerm = '%' . strtolower($search) . '%';
            $params[':search'] = $searchTerm;
            $params[':search2'] = $searchTerm;
        }

        $sql .= " ORDER BY nama_perusahaan ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getCompanyById($id) {
        $stmt = $this->db->prepare("SELECT * FROM companies WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function createCompany($nama, $kode = null) {
        $namaClean = trim($nama);
        $kodeClean = !empty($kode) ? trim($kode) : null;
        if (empty($namaClean)) return false;

        $stmt = $this->db->prepare("INSERT INTO companies (nama_perusahaan, kode, status) VALUES (:nama, :kode, 'aktif') ON DUPLICATE KEY UPDATE status = 'aktif', kode = COALESCE(:kode_update, kode)");
        return $stmt->execute([
            ':nama' => $namaClean,
            ':kode' => $kodeClean,
            ':kode_update' => $kodeClean
        ]);
    }

    public function updateCompany($id, $nama, $kode = null, $status = 'aktif') {
        $stmt = $this->db->prepare("UPDATE companies SET nama_perusahaan = :nama, kode = :kode, status = :status WHERE id = :id");
        return $stmt->execute([
            ':nama'   => trim($nama),
            ':kode'   => !empty($kode) ? trim($kode) : null,
            ':status' => $status,
            ':id'     => $id
        ]);
    }

    public function deleteCompany($id) {
        $stmt = $this->db->prepare("DELETE FROM companies WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function toggleCompanyStatus($id) {
        $c = $this->getCompanyById($id);
        if (!$c) return false;
        $newStatus = ($c['status'] === 'aktif') ? 'non-aktif' : 'aktif';
        $stmt = $this->db->prepare("UPDATE companies SET status = :status WHERE id = :id");
        return $stmt->execute([':status' => $newStatus, ':id' => $id]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DEPARTEMEN (DEPARTMENTS)
    // ─────────────────────────────────────────────────────────────────────────
    public function getDepartments($search = '', $activeOnly = false) {
        $sql = "SELECT id, nama_departemen, kode, email_pic, status, created_at FROM departments WHERE 1=1";
        $params = [];

        if ($activeOnly) {
            $sql .= " AND status = 'aktif'";
        }

        if (!empty($search)) {
            $sql .= " AND (LOWER(nama_departemen) LIKE :search OR LOWER(kode) LIKE :search2)";
            $searchTerm = '%' . strtolower($search) . '%';
            $params[':search'] = $searchTerm;
            $params[':search2'] = $searchTerm;
        }

        $sql .= " ORDER BY nama_departemen ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getDepartmentById($id) {
        $stmt = $this->db->prepare("SELECT * FROM departments WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getDepartmentEmailsByName($deptName) {
        $clean = strtolower(trim((string)$deptName));
        if ($clean === '') return '';
        $stmt = $this->db->prepare("SELECT email_pic FROM departments WHERE LOWER(TRIM(nama_departemen)) = :nama LIMIT 1");
        $stmt->execute([':nama' => $clean]);
        return (string)($stmt->fetchColumn() ?: '');
    }

    public function createDepartment($nama, $kode = null, $emailPic = null) {
        $namaClean = trim($nama);
        $kodeClean = !empty($kode) ? trim($kode) : null;
        $emailClean = !empty($emailPic) ? trim($emailPic) : null;
        if (empty($namaClean)) return false;

        $stmt = $this->db->prepare("INSERT INTO departments (nama_departemen, kode, email_pic, status) VALUES (:nama, :kode, :email_pic, 'aktif') ON DUPLICATE KEY UPDATE status = 'aktif', kode = COALESCE(:kode_update, kode), email_pic = COALESCE(:email_update, email_pic)");
        return $stmt->execute([
            ':nama' => $namaClean,
            ':kode' => $kodeClean,
            ':email_pic' => $emailClean,
            ':kode_update' => $kodeClean,
            ':email_update' => $emailClean
        ]);
    }

    public function updateDepartment($id, $nama, $kode = null, $status = 'aktif', $emailPic = null) {
        $stmt = $this->db->prepare("UPDATE departments SET nama_departemen = :nama, kode = :kode, email_pic = :email_pic, status = :status WHERE id = :id");
        return $stmt->execute([
            ':nama'      => trim($nama),
            ':kode'      => !empty($kode) ? trim($kode) : null,
            ':email_pic' => !empty($emailPic) ? trim($emailPic) : null,
            ':status'    => $status,
            ':id'        => $id
        ]);
    }

    public function deleteDepartment($id) {
        $stmt = $this->db->prepare("DELETE FROM departments WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function toggleDepartmentStatus($id) {
        $d = $this->getDepartmentById($id);
        if (!$d) return false;
        $newStatus = ($d['status'] === 'aktif') ? 'non-aktif' : 'aktif';
        $stmt = $this->db->prepare("UPDATE departments SET status = :status WHERE id = :id");
        return $stmt->execute([':status' => $newStatus, ':id' => $id]);
    }

    // Sub departemen (sub_departments)
    public function getSubDepartments($search = '', $activeOnly = false, $departmentId = null) {
        $sql = "SELECT sd.id, sd.department_id, sd.nama_sub_departemen, sd.kode, sd.status, sd.created_at, d.nama_departemen
                FROM sub_departments sd
                LEFT JOIN departments d ON sd.department_id = d.id
                WHERE 1=1";
        $params = [];

        if ($activeOnly) {
            $sql .= " AND sd.status = 'aktif'";
        }

        if (!empty($departmentId) && intval($departmentId) > 0) {
            $sql .= " AND sd.department_id = :dept_id";
            $params[':dept_id'] = intval($departmentId);
        }

        if (!empty($search)) {
            $sql .= " AND (LOWER(sd.nama_sub_departemen) LIKE :search OR LOWER(sd.kode) LIKE :search2 OR LOWER(d.nama_departemen) LIKE :search3)";
            $searchTerm = '%' . strtolower($search) . '%';
            $params[':search'] = $searchTerm;
            $params[':search2'] = $searchTerm;
            $params[':search3'] = $searchTerm;
        }

        $sql .= " ORDER BY d.nama_departemen ASC, sd.nama_sub_departemen ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getSubDepartmentById($id) {
        $stmt = $this->db->prepare("SELECT * FROM sub_departments WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function createSubDepartment($nama, $department_id = null, $kode = null) {
        $namaClean = trim($nama);
        $deptId = (!empty($department_id) && intval($department_id) > 0) ? intval($department_id) : null;
        $kodeClean = !empty($kode) ? trim($kode) : null;
        if (empty($namaClean)) return false;

        $stmt = $this->db->prepare("INSERT INTO sub_departments (department_id, nama_sub_departemen, kode, status) VALUES (:dept_id, :nama, :kode, 'aktif') ON DUPLICATE KEY UPDATE status = 'aktif', kode = COALESCE(:kode_update, kode)");
        return $stmt->execute([
            ':dept_id' => $deptId,
            ':nama' => $namaClean,
            ':kode' => $kodeClean,
            ':kode_update' => $kodeClean
        ]);
    }

    public function updateSubDepartment($id, $nama, $department_id = null, $kode = null, $status = 'aktif') {
        $deptId = (!empty($department_id) && intval($department_id) > 0) ? intval($department_id) : null;
        $stmt = $this->db->prepare("UPDATE sub_departments SET department_id = :dept_id, nama_sub_departemen = :nama, kode = :kode, status = :status WHERE id = :id");
        return $stmt->execute([
            ':dept_id' => $deptId,
            ':nama'    => trim($nama),
            ':kode'    => !empty($kode) ? trim($kode) : null,
            ':status'  => $status,
            ':id'      => $id
        ]);
    }

    public function deleteSubDepartment($id) {
        $stmt = $this->db->prepare("DELETE FROM sub_departments WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function toggleSubDepartmentStatus($id) {
        $sd = $this->getSubDepartmentById($id);
        if (!$sd) return false;
        $newStatus = ($sd['status'] === 'aktif') ? 'non-aktif' : 'aktif';
        $stmt = $this->db->prepare("UPDATE sub_departments SET status = :status WHERE id = :id");
        return $stmt->execute([':status' => $newStatus, ':id' => $id]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // JABATAN (POSITIONS)
    // ─────────────────────────────────────────────────────────────────────────
    public function getPositions($search = '', $activeOnly = false) {
        $sql = "SELECT id, nama_jabatan, kode, status, created_at FROM positions WHERE 1=1";
        $params = [];

        if ($activeOnly) {
            $sql .= " AND status = 'aktif'";
        }

        if (!empty($search)) {
            $sql .= " AND (LOWER(nama_jabatan) LIKE :search OR LOWER(kode) LIKE :search2)";
            $searchTerm = '%' . strtolower($search) . '%';
            $params[':search'] = $searchTerm;
            $params[':search2'] = $searchTerm;
        }

        $sql .= " ORDER BY nama_jabatan ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getPositionById($id) {
        $stmt = $this->db->prepare("SELECT * FROM positions WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function createPosition($nama, $kode = null) {
        $namaClean = trim($nama);
        $kodeClean = !empty($kode) ? trim($kode) : null;
        if (empty($namaClean)) return false;

        $stmt = $this->db->prepare("INSERT INTO positions (nama_jabatan, kode, status) VALUES (:nama, :kode, 'aktif') ON DUPLICATE KEY UPDATE status = 'aktif', kode = COALESCE(:kode_update, kode)");
        return $stmt->execute([
            ':nama' => $namaClean,
            ':kode' => $kodeClean,
            ':kode_update' => $kodeClean
        ]);
    }

    public function updatePosition($id, $nama, $kode = null, $status = 'aktif') {
        $stmt = $this->db->prepare("UPDATE positions SET nama_jabatan = :nama, kode = :kode, status = :status WHERE id = :id");
        return $stmt->execute([
            ':nama'   => trim($nama),
            ':kode'   => !empty($kode) ? trim($kode) : null,
            ':status' => $status,
            ':id'     => $id
        ]);
    }

    public function deletePosition($id) {
        $stmt = $this->db->prepare("DELETE FROM positions WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function togglePositionStatus($id) {
        $p = $this->getPositionById($id);
        if (!$p) return false;
        $newStatus = ($p['status'] === 'aktif') ? 'non-aktif' : 'aktif';
        $stmt = $this->db->prepare("UPDATE positions SET status = :status WHERE id = :id");
        return $stmt->execute([':status' => $newStatus, ':id' => $id]);
    }

    /**
     * Otomatis mendaftarkan entitas baru jika belum ada di master data
     */
    public function autoRegister($perusahaan = null, $departemen = null, $jabatan = null) {
        if (!empty($perusahaan)) {
            $this->createCompany($perusahaan);
        }
        if (!empty($departemen)) {
            $this->createDepartment($departemen);
        }
        if (!empty($jabatan)) {
            $this->createPosition($jabatan);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DEVICE TERKONEKSI FATIGUE CHECK (JAM TIDUR DRIVER)
    // ─────────────────────────────────────────────────────────────────────────
    private function ensureFatigueLockColumn() {
        static $checked = false;
        if ($checked) return;
        $checked = true;
        try {
            $cols = $this->db->query("SHOW COLUMNS FROM fatigue_devices LIKE 'is_locked'")->fetchAll();
            if (empty($cols)) {
                $this->db->exec("ALTER TABLE fatigue_devices ADD COLUMN is_locked TINYINT(1) NOT NULL DEFAULT 1 AFTER status");
            }
        } catch (Exception $e) {}
    }

    public function getFatigueDevices($search = '') {
        $this->ensureFatigueLockColumn();
        $sql = "SELECT * FROM fatigue_devices WHERE 1=1";
        $params = [];
        if (!empty($search)) {
            $sql .= " AND (LOWER(device_id) LIKE :s1 OR LOWER(COALESCE(device_name, '')) LIKE :s2 OR LOWER(COALESCE(nik, '')) LIKE :s3 OR LOWER(COALESCE(nama_driver, '')) LIKE :s4)";
            $term = '%' . strtolower(trim($search)) . '%';
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
        }
        $sql .= " ORDER BY COALESCE(last_sync_at, updated_at) DESC, id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function registerOrUpdateFatigueDevice(array $data): array {
        $this->ensureFatigueLockColumn();
        $deviceId = trim((string)($data['device_id'] ?? ''));
        if ($deviceId === '') {
            return ['allowed' => true, 'is_locked' => false];
        }

        $chk = $this->db->prepare("SELECT id, status, is_locked, nik, nama_driver FROM fatigue_devices WHERE device_id = :did LIMIT 1");
        $chk->execute([':did' => $deviceId]);
        $existing = $chk->fetch();

        $incomingNik = trim((string)($data['nik'] ?? ''));

        // Cek apakah NIK ini sudah terdaftar di perangkat HP lain (1 NIK = 1 Perangkat)
        if ($incomingNik !== '') {
            $nikChk = $this->db->prepare("SELECT id, device_id, device_name, nama_driver FROM fatigue_devices WHERE UPPER(TRIM(nik)) = UPPER(:nik) AND device_id != :did LIMIT 1");
            $nikChk->execute([':nik' => $incomingNik, ':did' => $deviceId]);
            $otherDev = $nikChk->fetch();
            if ($otherDev) {
                $otherName = trim((string)($otherDev['device_name'] ?? '')) ?: $otherDev['device_id'];
                return [
                    'allowed'   => false,
                    'is_locked' => false,
                    'message'   => "NIK {$incomingNik} sudah terdaftar pada perangkat lain ({$otherName}). Hubungi Admin OHS untuk menghapus perangkat lama di Master Data -> Device Fatigue sebelum menggunakan HP baru.",
                ];
            }
        }

        if ($existing) {
            if (($existing['status'] ?? 'aktif') !== 'aktif') {
                return ['allowed' => false, 'is_locked' => true, 'message' => 'Perangkat ini telah dinonaktifkan oleh Admin OHS.'];
            }
            $isLocked    = ((int)($existing['is_locked'] ?? 1)) === 1;
            $existingNik = trim((string)($existing['nik'] ?? ''));

            if ($isLocked && $existingNik !== '' && $incomingNik !== '' && strcasecmp($existingNik, $incomingNik) !== 0) {
                $lockedOwner = $existing['nama_driver'] ?: $existingNik;
                return [
                    'allowed'   => false,
                    'is_locked' => true,
                    'message'   => "Perangkat ini terkunci untuk {$lockedOwner} (NIK: {$existingNik}). Minta Admin OHS membuka kunci di Master Data -> Device Fatigue.",
                ];
            }

            $explicitVerify = !empty($data['explicit_verify']);
            $nikChanged = ($incomingNik !== '' && strcasecmp($existingNik, $incomingNik) !== 0);
            $shouldRelock = (!$isLocked && $incomingNik !== '' && ($explicitVerify || $nikChanged));
            $relockSql = $shouldRelock ? ", is_locked = 1" : "";
            $finalLocked = $shouldRelock ? true : $isLocked;
            $updSync = !empty($data['update_sync_time']);
            $sql = "UPDATE fatigue_devices SET
                        device_name = COALESCE(NULLIF(:dname, ''), device_name),
                        nik = COALESCE(NULLIF(:nik, ''), nik),
                        nama_driver = COALESCE(NULLIF(:ndrv, ''), nama_driver),
                        perusahaan = COALESCE(NULLIF(:comp, ''), perusahaan),
                        app_version = COALESCE(NULLIF(:ver, ''), app_version)"
                 . $relockSql
                 . ($updSync ? ", last_sync_at = NOW(), last_sync_status = :lstat" : "")
                 . " WHERE id = :id";
            $params = [
                ':dname' => trim((string)($data['device_name'] ?? '')),
                ':nik'   => $incomingNik,
                ':ndrv'  => trim((string)($data['nama_driver'] ?? '')),
                ':comp'  => trim((string)($data['perusahaan'] ?? '')),
                ':ver'   => trim((string)($data['app_version'] ?? '')),
                ':id'    => $existing['id']
            ];
            if ($updSync) {
                $params[':lstat'] = $data['last_sync_status'] ?? 'Berhasil';
            }
            $this->db->prepare($sql)->execute($params);
            return ['allowed' => true, 'is_locked' => $finalLocked];
        }

        $stmt = $this->db->prepare("
            INSERT INTO fatigue_devices (device_id, device_name, nik, nama_driver, perusahaan, app_version, status, is_locked, last_sync_at, last_sync_status)
            VALUES (:did, :dname, :nik, :ndrv, :comp, :ver, 'aktif', 1, :lsat, :lstat)
        ");
        $updSync = !empty($data['update_sync_time']);
        $stmt->execute([
            ':did'   => $deviceId,
            ':dname' => trim((string)($data['device_name'] ?? '')) ?: 'Perangkat Android',
            ':nik'   => $incomingNik ?: null,
            ':ndrv'  => trim((string)($data['nama_driver'] ?? '')) ?: null,
            ':comp'  => trim((string)($data['perusahaan'] ?? '')) ?: null,
            ':ver'   => trim((string)($data['app_version'] ?? '')) ?: null,
            ':lsat'  => $updSync ? date('Y-m-d H:i:s') : null,
            ':lstat' => $updSync ? ($data['last_sync_status'] ?? 'Berhasil') : 'Terhubung',
        ]);
        return ['allowed' => true, 'is_locked' => true];
    }

    public function toggleFatigueDeviceStatus($id) {
        $stmt = $this->db->prepare("SELECT id, status FROM fatigue_devices WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) return false;
        $newStatus = ($row['status'] === 'aktif') ? 'non-aktif' : 'aktif';
        return $this->db->prepare("UPDATE fatigue_devices SET status = :st WHERE id = :id")
            ->execute([':st' => $newStatus, ':id' => $id]);
    }

    public function toggleFatigueDeviceLock($id) {
        $this->ensureFatigueLockColumn();
        $stmt = $this->db->prepare("SELECT id, is_locked FROM fatigue_devices WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) return false;
        $newLock = ((int)($row['is_locked'] ?? 1) === 1) ? 0 : 1;
        return $this->db->prepare("UPDATE fatigue_devices SET is_locked = :lk WHERE id = :id")
            ->execute([':lk' => $newLock, ':id' => $id]);
    }

    public function deleteFatigueDevice($id) {
        return $this->db->prepare("DELETE FROM fatigue_devices WHERE id = :id")->execute([':id' => $id]);
    }

    public function getFatigueDeviceLockState(string $deviceId): array {
        $this->ensureFatigueLockColumn();
        $did = trim($deviceId);
        if ($did === '') {
            return ['found' => false, 'is_locked' => false, 'active' => true];
        }
        $stmt = $this->db->prepare("SELECT status, is_locked FROM fatigue_devices WHERE device_id = :did LIMIT 1");
        $stmt->execute([':did' => $did]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['found' => false, 'is_locked' => false, 'active' => true];
        }
        return [
            'found'     => true,
            'is_locked' => ((int)($row['is_locked'] ?? 1)) === 1,
            'active'    => ($row['status'] ?? 'aktif') === 'aktif',
        ];
    }
}
