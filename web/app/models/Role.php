<?php
class Role {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->createTableIfNotExist();
    }

    private function createTableIfNotExist() {
        $sql = "CREATE TABLE IF NOT EXISTS `roles` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `role_key` VARCHAR(50) NOT NULL UNIQUE,
            `role_name` VARCHAR(100) NOT NULL,
            `description` TEXT NULL,
            `permissions` TEXT NULL,
            `hierarchy_level` INT NOT NULL DEFAULT 10,
            `is_system` TINYINT(1) NOT NULL DEFAULT 0,
            `created_by` INT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

        $this->db->exec($sql);

        try {
            $this->db->exec("ALTER TABLE `roles` ADD COLUMN `permissions` TEXT NULL AFTER `description`");
        } catch (Exception $e) {}

        try {
            $this->db->exec("ALTER TABLE `roles` ADD COLUMN `created_by` INT NULL AFTER `is_system`");
        } catch (Exception $e) {}

        $this->seedDefaultRoles();
        $this->ensureSleeptimePermissionMigration();
    }

    private function ensureSleeptimePermissionMigration() {
        try {
            $this->db->exec("ALTER TABLE `roles` ADD COLUMN `sleeptime_migrated` TINYINT(1) NOT NULL DEFAULT 0");
        } catch (Exception $e) {}

        try {
            $stmt = $this->db->query("SELECT id, role_key, permissions FROM `roles` WHERE role_key IN ('admin', 'safety_officer') AND sleeptime_migrated = 0");
            $rows = $stmt->fetchAll();
            if (!empty($rows)) {
                $upd = $this->db->prepare("UPDATE `roles` SET `permissions` = :perms, `sleeptime_migrated` = 1 WHERE `id` = :id");
                foreach ($rows as $row) {
                    $perms = !empty($row['permissions']) ? (json_decode($row['permissions'], true) ?: []) : [];
                    if (!in_array('all', $perms, true)) {
                        foreach (['sleeptime_view', 'sleeptime_edit', 'sleeptime_delete'] as $p) {
                            if (!in_array($p, $perms, true)) {
                                $perms[] = $p;
                            }
                        }
                    }
                    $upd->execute([':perms' => json_encode(array_values($perms)), ':id' => $row['id']]);
                }
                $this->db->exec("UPDATE `roles` SET `sleeptime_migrated` = 1 WHERE `sleeptime_migrated` = 0");
            }
        } catch (Exception $e) {}
    }

    private function seedDefaultRoles() {
        $allPerms = json_encode(['all']);
        $adminPerms = json_encode([
            'dashboard_view',
            'workhours_view', 'workhours_edit', 'workhours_delete',
            'sleeptime_view', 'sleeptime_edit', 'sleeptime_delete',
            'hazard_view', 'hazard_edit', 'hazard_delete',
            'near_miss_view', 'near_miss_edit', 'near_miss_delete',
            'incident_view', 'incident_edit', 'incident_delete',
            'documents_view', 'documents_edit', 'documents_delete',
            'customform_view', 'customform_edit', 'customform_delete',
            'exambank_view', 'exambank_edit', 'exambank_delete',
            'member_view', 'member_edit', 'member_delete',
            'mine_permit_view', 'mine_permit_edit', 'mine_permit_delete',
            'user_view', 'user_edit', 'user_delete',
            'master_data_view', 'master_data_edit', 'master_data_delete'
        ]);

        $officerPerms = json_encode([
            'dashboard_view',
            'workhours_view', 'workhours_edit', 'workhours_delete',
            'sleeptime_view', 'sleeptime_edit', 'sleeptime_delete',
            'hazard_view', 'hazard_edit',
            'near_miss_view', 'near_miss_edit',
            'incident_view', 'incident_edit',
            'documents_view', 'documents_edit',
            'customform_view', 'customform_edit', 'customform_delete',
            'exambank_view', 'exambank_edit', 'exambank_delete',
            'mine_permit_view', 'mine_permit_edit', 'mine_permit_delete'
        ]);

        $karyawanPerms = json_encode([
            'dashboard_view',
            'hazard_view', 'hazard_edit',
            'near_miss_view', 'near_miss_edit',
            'incident_view', 'incident_edit',
            'documents_view'
        ]);

        $stmt = $this->db->query("SELECT COUNT(*) FROM `roles`");
        if ($stmt->fetchColumn() == 0) {
            $defaultRoles = [
                ['role_key' => 'super_admin', 'role_name' => 'Super Admin', 'description' => 'Akses tertinggi seluruh sistem portal K3 (Protected)', 'permissions' => $allPerms, 'hierarchy_level' => 40, 'is_system' => 1],
                ['role_key' => 'admin', 'role_name' => 'Admin Portal', 'description' => 'Administrator pengelola master data dan user portal', 'permissions' => $adminPerms, 'hierarchy_level' => 30, 'is_system' => 1],
                ['role_key' => 'safety_officer', 'role_name' => 'Safety Officer', 'description' => 'Petugas K3 pengelola formulir, bank soal, dan laporan', 'permissions' => $officerPerms, 'hierarchy_level' => 20, 'is_system' => 1],
                ['role_key' => 'karyawan', 'role_name' => 'Karyawan / Inspector', 'description' => 'Pengguna umum pelapor K3 dan responden formulir/ujian', 'permissions' => $karyawanPerms, 'hierarchy_level' => 10, 'is_system' => 1],
            ];

            $insertStmt = $this->db->prepare("
                INSERT INTO `roles` (`role_key`, `role_name`, `description`, `permissions`, `hierarchy_level`, `is_system`)
                VALUES (:role_key, :role_name, :description, :permissions, :hierarchy_level, :is_system)
            ");

            foreach ($defaultRoles as $role) {
                $insertStmt->execute($role);
            }
        } else {
            // Auto update system roles if permissions column is empty or NULL
            $stmtUpdateAdmin = $this->db->prepare("UPDATE `roles` SET `permissions` = :perms WHERE `role_key` = 'admin' AND (`permissions` IS NULL OR `permissions` = '' OR `permissions` = '[]')");
            $stmtUpdateAdmin->execute([':perms' => $adminPerms]);

            $stmtUpdateOfficer = $this->db->prepare("UPDATE `roles` SET `permissions` = :perms WHERE `role_key` = 'safety_officer' AND (`permissions` IS NULL OR `permissions` = '' OR `permissions` = '[]')");
            $stmtUpdateOfficer->execute([':perms' => $officerPerms]);

            $stmtUpdateKaryawan = $this->db->prepare("UPDATE `roles` SET `permissions` = :perms WHERE `role_key` = 'karyawan' AND (`permissions` IS NULL OR `permissions` = '' OR `permissions` = '[]')");
            $stmtUpdateKaryawan->execute([':perms' => $karyawanPerms]);
        }
    }

    public function getAllRoles() {
        $stmt = $this->db->query("
            SELECT r.*, u.nama_lengkap AS creator_nama, u.username AS creator_username
            FROM `roles` r
            LEFT JOIN `users` u ON r.created_by = u.id
            ORDER BY r.id ASC
        ");
        return $stmt->fetchAll();
    }

    public function getRoleById($id) {
        $stmt = $this->db->prepare("
            SELECT r.*, u.nama_lengkap AS creator_nama, u.username AS creator_username
            FROM `roles` r
            LEFT JOIN `users` u ON r.created_by = u.id
            WHERE r.id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getRoleByKey($key) {
        $stmt = $this->db->prepare("SELECT * FROM `roles` WHERE `role_key` = :role_key LIMIT 1");
        $stmt->execute([':role_key' => $key]);
        return $stmt->fetch();
    }

    public function roleKeyExists($key, $excludeId = null) {
        if ($excludeId) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM `roles` WHERE `role_key` = :role_key AND `id` != :id");
            $stmt->execute([':role_key' => $key, ':id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM `roles` WHERE `role_key` = :role_key");
            $stmt->execute([':role_key' => $key]);
        }
        return $stmt->fetchColumn() > 0;
    }

    public function createRole($key, $name, $description, $permissions = [], $hierarchy_level = 10, $createdBy = null) {
        $key = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', trim($key)));
        $permsJson = is_array($permissions) ? json_encode(array_values($permissions)) : json_encode([]);

        $stmt = $this->db->prepare("
            INSERT INTO `roles` (`role_key`, `role_name`, `description`, `permissions`, `hierarchy_level`, `is_system`, `created_by`)
            VALUES (:role_key, :role_name, :description, :permissions, :hierarchy_level, 0, :created_by)
        ");
        return $stmt->execute([
            ':role_key' => $key,
            ':role_name' => trim($name),
            ':description' => trim($description),
            ':permissions' => $permsJson,
            ':hierarchy_level' => (int)$hierarchy_level,
            ':created_by' => $createdBy
        ]);
    }

    public function updateRole($id, $name, $description, $permissions = [], $hierarchy_level = 10) {
        $role = $this->getRoleById($id);
        if (!$role) return false;

        // Protection: super_admin cannot be edited
        if ($role['role_key'] === 'super_admin') {
            return false;
        }

        $permsJson = is_array($permissions) ? json_encode(array_values($permissions)) : json_encode([]);

        $stmt = $this->db->prepare("
            UPDATE `roles`
            SET `role_name` = :role_name, `description` = :description, `permissions` = :permissions, `hierarchy_level` = :hierarchy_level
            WHERE `id` = :id
        ");
        return $stmt->execute([
            ':id' => $id,
            ':role_name' => trim($name),
            ':description' => trim($description),
            ':permissions' => $permsJson,
            ':hierarchy_level' => (int)$hierarchy_level
        ]);
    }

    public function deleteRole($id) {
        $role = $this->getRoleById($id);
        if (!$role) return false;

        // Protection: super_admin cannot be deleted
        if ($role['role_key'] === 'super_admin') {
            return false;
        }

        // Check if any user is currently using this role
        $stmtCheck = $this->db->prepare("SELECT COUNT(*) FROM `users` WHERE `role` = :role_key");
        $stmtCheck->execute([':role_key' => $role['role_key']]);
        if ($stmtCheck->fetchColumn() > 0) {
            return 'in_use';
        }

        $stmt = $this->db->prepare("DELETE FROM `roles` WHERE `id` = :id");
        return $stmt->execute([':id' => $id]);
    }
}
