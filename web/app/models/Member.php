<?php
class Member {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    private function buildStatusClause($status) {
        if ($status === 'non_aktif' || $status === 'non-aktif' || $status === 'nonaktif') {
            return "(status = 'non-aktif' OR status = 'non_aktif' OR status = 'nonaktif')";
        } elseif ($status === 'aktif') {
            return "(status = 'aktif' OR status IS NULL OR status = '')";
        }
        return "1=1";
    }

    public function countByStatus($status = 'aktif') {
        $statusClause = $this->buildStatusClause($status);
        $stmt = $this->db->query("SELECT COUNT(*) FROM members WHERE $statusClause");
        return (int)$stmt->fetchColumn();
    }

    public function getAll($search = '', $status = 'aktif') {
        $statusClause = $this->buildStatusClause($status);
        if (!empty($search)) {
            $stmt = $this->db->prepare("SELECT id, nik, nama_lengkap, jabatan, departemen, perusahaan, created_at, status 
                                        FROM members 
                                        WHERE $statusClause
                                          AND (LOWER(nama_lengkap) LIKE :search1 
                                            OR LOWER(nik) LIKE :search2 
                                            OR LOWER(jabatan) LIKE :search3 
                                            OR LOWER(departemen) LIKE :search4 
                                            OR LOWER(perusahaan) LIKE :search5)
                                        ORDER BY nama_lengkap ASC");
            $searchTerm = '%' . strtolower($search) . '%';
            $stmt->execute([
                ':search1' => $searchTerm,
                ':search2' => $searchTerm,
                ':search3' => $searchTerm,
                ':search4' => $searchTerm,
                ':search5' => $searchTerm,
            ]);
            return $stmt->fetchAll();
        }
        $stmt = $this->db->query("SELECT id, nik, nama_lengkap, jabatan, departemen, perusahaan, created_at, status FROM members WHERE $statusClause ORDER BY nama_lengkap ASC");
        return $stmt->fetchAll();
    }

    public function getCount($search = '', $status = 'aktif') {
        $statusClause = $this->buildStatusClause($status);
        if (!empty($search)) {
            $stmt = $this->db->prepare("SELECT COUNT(*) 
                                        FROM members 
                                        WHERE $statusClause
                                          AND (LOWER(nama_lengkap) LIKE :search1 
                                            OR LOWER(nik) LIKE :search2 
                                            OR LOWER(jabatan) LIKE :search3 
                                            OR LOWER(departemen) LIKE :search4 
                                            OR LOWER(perusahaan) LIKE :search5)");
            $searchTerm = '%' . strtolower($search) . '%';
            $stmt->execute([
                ':search1' => $searchTerm,
                ':search2' => $searchTerm,
                ':search3' => $searchTerm,
                ':search4' => $searchTerm,
                ':search5' => $searchTerm,
            ]);
            return (int)$stmt->fetchColumn();
        }
        return (int)$this->db->query("SELECT COUNT(*) FROM members WHERE $statusClause")->fetchColumn();
    }

    public function getPaginated($limit, $offset, $search = '', $status = 'aktif') {
        $statusClause = $this->buildStatusClause($status);
        if (!empty($search)) {
            $stmt = $this->db->prepare("SELECT id, nik, nama_lengkap, jabatan, departemen, perusahaan, created_at, status 
                                        FROM members 
                                        WHERE $statusClause
                                          AND (LOWER(nama_lengkap) LIKE :search1 
                                            OR LOWER(nik) LIKE :search2 
                                            OR LOWER(jabatan) LIKE :search3 
                                            OR LOWER(departemen) LIKE :search4 
                                            OR LOWER(perusahaan) LIKE :search5)
                                        ORDER BY nama_lengkap ASC 
                                        LIMIT :limit OFFSET :offset");
            $searchTerm = '%' . strtolower($search) . '%';
            $stmt->bindValue(':search1', $searchTerm, PDO::PARAM_STR);
            $stmt->bindValue(':search2', $searchTerm, PDO::PARAM_STR);
            $stmt->bindValue(':search3', $searchTerm, PDO::PARAM_STR);
            $stmt->bindValue(':search4', $searchTerm, PDO::PARAM_STR);
            $stmt->bindValue(':search5', $searchTerm, PDO::PARAM_STR);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }
        $stmt = $this->db->prepare("SELECT id, nik, nama_lengkap, jabatan, departemen, perusahaan, created_at, status 
                                    FROM members 
                                    WHERE $statusClause
                                    ORDER BY nama_lengkap ASC 
                                    LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT id, nik, nama_lengkap, jabatan, departemen, perusahaan, created_at, status FROM members WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function findExactMember($nik = '', $nama = '') {
        return $this->getByNikAndName($nik, $nama);
    }

    public function getByNikAndName($nik, $nama = '') {
        $nikClean  = strtolower(trim((string)$nik));
        $namaClean = strtolower(trim((string)$nama));

        if (!empty($nikClean) && !empty($namaClean)) {
            // 1. Exact match NIK & Exact/Partial Name
            $stmt = $this->db->prepare("SELECT id, nik, nama_lengkap, jabatan, departemen, perusahaan, status 
                                        FROM members 
                                        WHERE LOWER(TRIM(nik)) = :nik 
                                          AND (LOWER(TRIM(nama_lengkap)) = :nama OR LOWER(TRIM(nama_lengkap)) LIKE :nama_like)");
            $stmt->execute([
                ':nik'       => $nikClean,
                ':nama'      => $namaClean,
                ':nama_like' => '%' . $namaClean . '%'
            ]);
            $res = $stmt->fetch();
            if ($res) return $res;

            // 2. Fallback by NIK alone
            $stmt2 = $this->db->prepare("SELECT id, nik, nama_lengkap, jabatan, departemen, perusahaan, status 
                                         FROM members 
                                         WHERE LOWER(TRIM(nik)) = :nik");
            $stmt2->execute([':nik' => $nikClean]);
            $res2 = $stmt2->fetch();
            if ($res2) return $res2;

            // 3. Fallback by Name alone
            $stmt3 = $this->db->prepare("SELECT id, nik, nama_lengkap, jabatan, departemen, perusahaan, status 
                                         FROM members 
                                         WHERE LOWER(TRIM(nama_lengkap)) = :nama OR LOWER(TRIM(nama_lengkap)) LIKE :nama_like");
            $stmt3->execute([
                ':nama'      => $namaClean,
                ':nama_like' => '%' . $namaClean . '%'
            ]);
            return $stmt3->fetch();
        } elseif (!empty($nikClean)) {
            $stmt = $this->db->prepare("SELECT id, nik, nama_lengkap, jabatan, departemen, perusahaan, status 
                                        FROM members 
                                        WHERE LOWER(TRIM(nik)) = :nik");
            $stmt->execute([':nik' => $nikClean]);
            return $stmt->fetch();
        } elseif (!empty($namaClean)) {
            $stmt = $this->db->prepare("SELECT id, nik, nama_lengkap, jabatan, departemen, perusahaan, status 
                                        FROM members 
                                        WHERE LOWER(TRIM(nama_lengkap)) = :nama OR LOWER(TRIM(nama_lengkap)) LIKE :nama_like");
            $stmt->execute([
                ':nama'      => $namaClean,
                ':nama_like' => '%' . $namaClean . '%'
            ]);
            return $stmt->fetch();
        }

        return false;
    }

    public function create($nik, $nama_lengkap, $jabatan, $departemen, $perusahaan = null) {
        $stmt = $this->db->prepare("INSERT INTO members (nik, nama_lengkap, jabatan, departemen, perusahaan) VALUES (:nik, :nama_lengkap, :jabatan, :departemen, :perusahaan)");
        return $stmt->execute([
            ':nik'          => $nik,
            ':nama_lengkap' => $nama_lengkap,
            ':jabatan'      => $jabatan      ?: null,
            ':departemen'   => $departemen   ?: null,
            ':perusahaan'   => $perusahaan   ?: null,
        ]);
    }

    public function update($id, $nik, $nama_lengkap, $jabatan, $departemen, $perusahaan = null) {
        $stmt = $this->db->prepare("UPDATE members SET nik = :nik, nama_lengkap = :nama_lengkap, jabatan = :jabatan, departemen = :departemen, perusahaan = :perusahaan WHERE id = :id");
        return $stmt->execute([
            ':nik'          => $nik,
            ':nama_lengkap' => $nama_lengkap,
            ':jabatan'      => $jabatan      ?: null,
            ':departemen'   => $departemen   ?: null,
            ':perusahaan'   => $perusahaan   ?: null,
            ':id'           => $id,
        ]);
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM members WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function deleteAll() {
        try {
            $this->db->exec("TRUNCATE TABLE members");
            return true;
        } catch (Exception $e) {
            return $this->db->exec("DELETE FROM members") !== false;
        }
    }

    public function updateStatus($id, $status) {
        $stmt = $this->db->prepare("UPDATE members SET status = :status WHERE id = :id");
        return $stmt->execute([
            ':status' => $status,
            ':id'     => $id
        ]);
    }

    public function findByNik($nik) {
        $stmt = $this->db->prepare("SELECT * FROM members WHERE LOWER(TRIM(nik)) = :nik LIMIT 1");
        $stmt->execute([':nik' => strtolower(trim((string)$nik))]);
        return $stmt->fetch();
    }

    public function nikExists($nik, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM members WHERE nik = :nik";
        $params = [':nik' => $nik];
        
        if ($excludeId !== null) {
            $sql .= " AND id != :id";
            $params[':id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    public function getAllActive() {
        $stmt = $this->db->query("SELECT id, nik, nama_lengkap, jabatan, departemen, perusahaan FROM members WHERE status = 'aktif' ORDER BY nama_lengkap ASC");
        return $stmt->fetchAll();
    }
}
