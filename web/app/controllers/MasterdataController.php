<?php
class MasterdataController {
    private $masterDataModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        // Access control: Admin & Super Admin only
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }
        $this->masterDataModel = new MasterData();
    }

    public function index() {
        $tab    = isset($_GET['tab']) ? trim($_GET['tab']) : 'perusahaan';
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';

        if (!in_array($tab, ['perusahaan', 'departemen', 'jabatan'])) {
            $tab = 'perusahaan';
        }

        $companies   = $this->masterDataModel->getCompanies($tab === 'perusahaan' ? $search : '');
        $departments = $this->masterDataModel->getDepartments($tab === 'departemen' ? $search : '');
        $positions   = $this->masterDataModel->getPositions($tab === 'jabatan' ? $search : '');

        $message = $_SESSION['masterdata_success'] ?? '';
        $error   = $_SESSION['masterdata_error']   ?? '';
        unset($_SESSION['masterdata_success'], $_SESSION['masterdata_error']);

        require_once __DIR__ . '/../views/masterdata/index.php';
    }

    public function syncFromMembers() {
        if ($this->masterDataModel->seedFromMembers()) {
            $_SESSION['masterdata_success'] = 'Data Perusahaan, Departemen, dan Jabatan berhasil disinkronisasi dari data Member.';
        } else {
            $_SESSION['masterdata_error'] = 'Gagal melakukan sinkronisasi data master dari data Member.';
        }
        $tab = isset($_GET['tab']) ? $_GET['tab'] : 'perusahaan';
        header("Location: index.php?url=masterdata/index&tab=" . urlencode($tab));
        exit;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PERUSAHAAN HANDLERS
    // ─────────────────────────────────────────────────────────────────────────
    public function createCompany() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nama = trim($_POST['nama_perusahaan'] ?? '');
            $kode = trim($_POST['kode'] ?? '');

            if (empty($nama)) {
                $_SESSION['masterdata_error'] = 'Nama Perusahaan wajib diisi.';
            } else {
                if ($this->masterDataModel->createCompany($nama, $kode)) {
                    $_SESSION['masterdata_success'] = 'Perusahaan baru berhasil ditambahkan.';
                } else {
                    $_SESSION['masterdata_error'] = 'Gagal menambahkan Perusahaan baru.';
                }
            }
        }
        header("Location: index.php?url=masterdata/index&tab=perusahaan");
        exit;
    }

    public function editCompany($id = null) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
            $nama   = trim($_POST['nama_perusahaan'] ?? '');
            $kode   = trim($_POST['kode'] ?? '');
            $status = trim($_POST['status'] ?? 'aktif');

            if (empty($nama)) {
                $_SESSION['masterdata_error'] = 'Nama Perusahaan wajib diisi.';
            } else {
                if ($this->masterDataModel->updateCompany($id, $nama, $kode, $status)) {
                    $_SESSION['masterdata_success'] = 'Data Perusahaan berhasil diperbarui.';
                } else {
                    $_SESSION['masterdata_error'] = 'Gagal memperbarui data Perusahaan.';
                }
            }
        }
        header("Location: index.php?url=masterdata/index&tab=perusahaan");
        exit;
    }

    public function toggleCompany($id = null) {
        if ($id && $this->masterDataModel->toggleCompanyStatus($id)) {
            $_SESSION['masterdata_success'] = 'Status Perusahaan berhasil diubah.';
        } else {
            $_SESSION['masterdata_error'] = 'Gagal mengubah status Perusahaan.';
        }
        header("Location: index.php?url=masterdata/index&tab=perusahaan");
        exit;
    }

    public function deleteCompany($id = null) {
        if ($id && $this->masterDataModel->deleteCompany($id)) {
            $_SESSION['masterdata_success'] = 'Perusahaan berhasil dihapus.';
        } else {
            $_SESSION['masterdata_error'] = 'Gagal menghapus Perusahaan.';
        }
        header("Location: index.php?url=masterdata/index&tab=perusahaan");
        exit;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DEPARTEMEN HANDLERS
    // ─────────────────────────────────────────────────────────────────────────
    public function createDepartment() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nama = trim($_POST['nama_departemen'] ?? '');
            $kode = trim($_POST['kode'] ?? '');

            if (empty($nama)) {
                $_SESSION['masterdata_error'] = 'Nama Departemen wajib diisi.';
            } else {
                if ($this->masterDataModel->createDepartment($nama, $kode)) {
                    $_SESSION['masterdata_success'] = 'Departemen baru berhasil ditambahkan.';
                } else {
                    $_SESSION['masterdata_error'] = 'Gagal menambahkan Departemen baru.';
                }
            }
        }
        header("Location: index.php?url=masterdata/index&tab=departemen");
        exit;
    }

    public function editDepartment($id = null) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
            $nama   = trim($_POST['nama_departemen'] ?? '');
            $kode   = trim($_POST['kode'] ?? '');
            $status = trim($_POST['status'] ?? 'aktif');

            if (empty($nama)) {
                $_SESSION['masterdata_error'] = 'Nama Departemen wajib diisi.';
            } else {
                if ($this->masterDataModel->updateDepartment($id, $nama, $kode, $status)) {
                    $_SESSION['masterdata_success'] = 'Data Departemen berhasil diperbarui.';
                } else {
                    $_SESSION['masterdata_error'] = 'Gagal memperbarui data Departemen.';
                }
            }
        }
        header("Location: index.php?url=masterdata/index&tab=departemen");
        exit;
    }

    public function toggleDepartment($id = null) {
        if ($id && $this->masterDataModel->toggleDepartmentStatus($id)) {
            $_SESSION['masterdata_success'] = 'Status Departemen berhasil diubah.';
        } else {
            $_SESSION['masterdata_error'] = 'Gagal mengubah status Departemen.';
        }
        header("Location: index.php?url=masterdata/index&tab=departemen");
        exit;
    }

    public function deleteDepartment($id = null) {
        if ($id && $this->masterDataModel->deleteDepartment($id)) {
            $_SESSION['masterdata_success'] = 'Departemen berhasil dihapus.';
        } else {
            $_SESSION['masterdata_error'] = 'Gagal menghapus Departemen.';
        }
        header("Location: index.php?url=masterdata/index&tab=departemen");
        exit;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // JABATAN HANDLERS
    // ─────────────────────────────────────────────────────────────────────────
    public function createPosition() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nama = trim($_POST['nama_jabatan'] ?? '');
            $kode = trim($_POST['kode'] ?? '');

            if (empty($nama)) {
                $_SESSION['masterdata_error'] = 'Nama Jabatan wajib diisi.';
            } else {
                if ($this->masterDataModel->createPosition($nama, $kode)) {
                    $_SESSION['masterdata_success'] = 'Jabatan baru berhasil ditambahkan.';
                } else {
                    $_SESSION['masterdata_error'] = 'Gagal menambahkan Jabatan baru.';
                }
            }
        }
        header("Location: index.php?url=masterdata/index&tab=jabatan");
        exit;
    }

    public function editPosition($id = null) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
            $nama   = trim($_POST['nama_jabatan'] ?? '');
            $kode   = trim($_POST['kode'] ?? '');
            $status = trim($_POST['status'] ?? 'aktif');

            if (empty($nama)) {
                $_SESSION['masterdata_error'] = 'Nama Jabatan wajib diisi.';
            } else {
                if ($this->masterDataModel->updatePosition($id, $nama, $kode, $status)) {
                    $_SESSION['masterdata_success'] = 'Data Jabatan berhasil diperbarui.';
                } else {
                    $_SESSION['masterdata_error'] = 'Gagal memperbarui data Jabatan.';
                }
            }
        }
        header("Location: index.php?url=masterdata/index&tab=jabatan");
        exit;
    }

    public function togglePosition($id = null) {
        if ($id && $this->masterDataModel->togglePositionStatus($id)) {
            $_SESSION['masterdata_success'] = 'Status Jabatan berhasil diubah.';
        } else {
            $_SESSION['masterdata_error'] = 'Gagal mengubah status Jabatan.';
        }
        header("Location: index.php?url=masterdata/index&tab=jabatan");
        exit;
    }

    public function deletePosition($id = null) {
        if ($id && $this->masterDataModel->deletePosition($id)) {
            $_SESSION['masterdata_success'] = 'Jabatan berhasil dihapus.';
        } else {
            $_SESSION['masterdata_error'] = 'Gagal menghapus Jabatan.';
        }
        header("Location: index.php?url=masterdata/index&tab=jabatan");
        exit;
    }
}
