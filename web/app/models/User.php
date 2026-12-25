<?php
class User {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->ensureSchema();
    }

    private function ensureSchema() {
        try {
            $cols = $this->db->query("SHOW COLUMNS FROM users LIKE 'jabatan'")->fetchAll();
            if (empty($cols)) {
                $this->db->exec("ALTER TABLE users 
                    ADD COLUMN jabatan VARCHAR(255) NULL DEFAULT NULL AFTER role,
                    ADD COLUMN departemen VARCHAR(255) NULL DEFAULT NULL AFTER jabatan,
                    ADD COLUMN perusahaan VARCHAR(255) NULL DEFAULT NULL AFTER departemen");
            }
            $roleCol = $this->db->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
            if ($roleCol && stripos((string)($roleCol['Type'] ?? ''), 'enum') !== false) {
                $this->db->exec("ALTER TABLE users MODIFY COLUMN role VARCHAR(100) NOT NULL DEFAULT 'karyawan'");
            }
        } catch (Exception $e) {}
    }

    public function login($nik, $password) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE nik = :nik OR username = :username LIMIT 1");
        $stmt->execute([
            ':nik' => $nik,
            ':username' => $nik
        ]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT id, username, nama_lengkap, nik, role, jabatan, departemen, perusahaan, created_at FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function verifyPasswordById($id, $password): bool {
        $stmt = $this->db->prepare("SELECT password FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $hash = $stmt->fetchColumn();
        return is_string($hash) && password_verify($password, $hash);
    }
    
    public function getAll() {
        $stmt = $this->db->query("SELECT id, username, nama_lengkap, nik, role, jabatan, departemen, perusahaan, created_at FROM users ORDER BY nama_lengkap ASC");
        return $stmt->fetchAll();
    }

    public function create($password, $nama_lengkap, $nik, $role, $jabatan = null, $departemen = null, $perusahaan = null) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare("INSERT INTO users (username, password, nama_lengkap, nik, role, jabatan, departemen, perusahaan) VALUES (:username, :password, :nama_lengkap, :nik, :role, :jabatan, :departemen, :perusahaan)");
        return $stmt->execute([
            ':username'     => $nik,
            ':password'     => $hashed_password,
            ':nama_lengkap' => $nama_lengkap,
            ':nik'          => $nik,
            ':role'         => $role,
            ':jabatan'      => !empty($jabatan) ? trim($jabatan) : null,
            ':departemen'   => !empty($departemen) ? trim($departemen) : null,
            ':perusahaan'   => !empty($perusahaan) ? trim($perusahaan) : null
        ]);
    }

    public function update($id, $nama_lengkap, $nik, $role, $password = null, $jabatan = null, $departemen = null, $perusahaan = null) {
        $jabatanVal = !empty($jabatan) ? trim($jabatan) : null;
        $departemenVal = !empty($departemen) ? trim($departemen) : null;
        $perusahaanVal = !empty($perusahaan) ? trim($perusahaan) : null;

        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $this->db->prepare("UPDATE users SET username = :username, password = :password, nama_lengkap = :nama_lengkap, nik = :nik, role = :role, jabatan = :jabatan, departemen = :departemen, perusahaan = :perusahaan WHERE id = :id");
            return $stmt->execute([
                ':username'     => $nik,
                ':password'     => $hashed_password,
                ':nama_lengkap' => $nama_lengkap,
                ':nik'          => $nik,
                ':role'         => $role,
                ':jabatan'      => $jabatanVal,
                ':departemen'   => $departemenVal,
                ':perusahaan'   => $perusahaanVal,
                ':id'           => $id
            ]);
        } else {
            $stmt = $this->db->prepare("UPDATE users SET username = :username, nama_lengkap = :nama_lengkap, nik = :nik, role = :role, jabatan = :jabatan, departemen = :departemen, perusahaan = :perusahaan WHERE id = :id");
            return $stmt->execute([
                ':username'     => $nik,
                ':nama_lengkap' => $nama_lengkap,
                ':nik'          => $nik,
                ':role'         => $role,
                ':jabatan'      => $jabatanVal,
                ':departemen'   => $departemenVal,
                ':perusahaan'   => $perusahaanVal,
                ':id'           => $id
            ]);
        }
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function usernameExists($username, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM users WHERE username = :username";
        $params = [':username' => $username];
        if ($excludeId) {
            $sql .= " AND id != :excludeId";
            $params[':excludeId'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    public function nikExists($nik, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM users WHERE (nik = :nik OR username = :username)";
        $params = [':nik' => $nik, ':username' => $nik];
        if ($excludeId) {
            $sql .= " AND id != :excludeId";
            $params[':excludeId'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }
}
