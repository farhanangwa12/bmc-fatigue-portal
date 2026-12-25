<?php
require_once __DIR__ . '/../services/ExcelImportService.php';

class MemberController {
    private $memberModel;
    private $masterDataModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        // Admin or Super Admin access only
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }
        $this->memberModel = new Member();
        $this->masterDataModel = new MasterData();
    }

    public function index() {
        $allowedLimits = [10, 20, 50, 100, 'all'];
        $limit = isset($_GET['limit']) && in_array($_GET['limit'], $allowedLimits) ? $_GET['limit'] : 10;
        
        $tab    = isset($_GET['tab']) && in_array($_GET['tab'], ['aktif', 'non_aktif']) ? $_GET['tab'] : 'aktif';
        $page   = isset($_GET['page'])   ? max(1, intval($_GET['page'])) : 1;
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        
        $activeCount   = $this->memberModel->countByStatus('aktif');
        $inactiveCount = $this->memberModel->countByStatus('non_aktif');

        $totalMembers = $this->memberModel->getCount($search, $tab);

        if ($limit === 'all') {
            $members    = $this->memberModel->getAll($search, $tab);
            $totalPages = 1;
            $page       = 1;
        } else {
            $limitInt   = intval($limit);
            $offset     = ($page - 1) * $limitInt;
            $totalPages = max(1, (int)ceil($totalMembers / $limitInt));
            $members    = $this->memberModel->getPaginated($limitInt, $offset, $search, $tab);
        }

        $message = $_SESSION['member_success'] ?? '';
        $error   = $_SESSION['member_error']   ?? '';
        unset($_SESSION['member_success'], $_SESSION['member_error']);

        require_once __DIR__ . '/../views/member/index.php';
    }

    public function create() {
        $companies   = $this->masterDataModel->getCompanies('', true);
        $departments = $this->masterDataModel->getDepartments('', true);
        $positions   = $this->masterDataModel->getPositions('', true);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nik          = trim($_POST['nik']          ?? '');
            $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
            $jabatan      = trim($_POST['jabatan']      ?? '');
            $departemen   = trim($_POST['departemen']   ?? '');
            $perusahaan   = trim($_POST['perusahaan']   ?? '');

            if (empty($nik) || empty($nama_lengkap)) {
                $_SESSION['member_error'] = 'NIK dan Nama Lengkap wajib diisi.';
                require_once __DIR__ . '/../views/member/create.php';
                return;
            }

            if ($this->memberModel->nikExists($nik)) {
                $_SESSION['member_error'] = 'NIK Member sudah terdaftar.';
                require_once __DIR__ . '/../views/member/create.php';
                return;
            }

            $this->masterDataModel->autoRegister($perusahaan, $departemen, $jabatan);

            if ($this->memberModel->create($nik, $nama_lengkap, $jabatan, $departemen, $perusahaan)) {
                $_SESSION['member_success'] = 'Member baru berhasil ditambahkan.';
                header("Location: index.php?url=member/index");
                exit;
            } else {
                $_SESSION['member_error'] = 'Gagal menyimpan member baru.';
                require_once __DIR__ . '/../views/member/create.php';
                return;
            }
        }

        require_once __DIR__ . '/../views/member/create.php';
    }

    public function edit($id = null) {
        if (!$id) {
            header("Location: index.php?url=member/index");
            exit;
        }

        $member = $this->memberModel->getById($id);
        if (!$member) {
            $_SESSION['member_error'] = 'Member tidak ditemukan.';
            header("Location: index.php?url=member/index");
            exit;
        }

        $companies   = $this->masterDataModel->getCompanies('', true);
        $departments = $this->masterDataModel->getDepartments('', true);
        $positions   = $this->masterDataModel->getPositions('', true);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nik          = trim($_POST['nik']          ?? '');
            $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
            $jabatan      = trim($_POST['jabatan']      ?? '');
            $departemen   = trim($_POST['departemen']   ?? '');
            $perusahaan   = trim($_POST['perusahaan']   ?? '');

            if (empty($nik) || empty($nama_lengkap)) {
                $_SESSION['member_error'] = 'NIK dan Nama Lengkap wajib diisi.';
                require_once __DIR__ . '/../views/member/edit.php';
                return;
            }

            if ($this->memberModel->nikExists($nik, $id)) {
                $_SESSION['member_error'] = 'NIK sudah terdaftar untuk member lain.';
                require_once __DIR__ . '/../views/member/edit.php';
                return;
            }

            $this->masterDataModel->autoRegister($perusahaan, $departemen, $jabatan);

            if ($this->memberModel->update($id, $nik, $nama_lengkap, $jabatan, $departemen, $perusahaan)) {
                $_SESSION['member_success'] = 'Data member berhasil diperbarui.';
                header("Location: index.php?url=member/index");
                exit;
            } else {
                $_SESSION['member_error'] = 'Gagal menyimpan perubahan member.';
                require_once __DIR__ . '/../views/member/edit.php';
                return;
            }
        }

        require_once __DIR__ . '/../views/member/edit.php';
    }

    public function delete($id = null) {
        $tab = isset($_GET['tab']) && in_array($_GET['tab'], ['aktif', 'non_aktif']) ? $_GET['tab'] : 'aktif';

        if ($_SESSION['role'] !== 'super_admin' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['member_error'] = 'Akses ditolak atau metode tidak diizinkan.';
            header("Location: index.php?url=member/index&tab=" . $tab);
            exit;
        }

        if (!$id) {
            header("Location: index.php?url=member/index&tab=" . $tab);
            exit;
        }

        if ($this->memberModel->delete($id)) {
            $_SESSION['member_success'] = 'Member berhasil dihapus secara permanen.';
        } else {
            $_SESSION['member_error'] = 'Gagal menghapus member.';
        }
        header("Location: index.php?url=member/index&tab=" . $tab);
        exit;
    }

    public function toggleStatus($id = null) {
        $tab = isset($_GET['tab']) && in_array($_GET['tab'], ['aktif', 'non_aktif']) ? $_GET['tab'] : 'aktif';

        if (!$id || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=member/index&tab=" . $tab);
            exit;
        }

        $member = $this->memberModel->getById($id);
        if (!$member) {
            $_SESSION['member_error'] = 'Member tidak ditemukan.';
            header("Location: index.php?url=member/index&tab=" . $tab);
            exit;
        }

        $isCurrentlyActive = (($member['status'] ?? 'aktif') === 'aktif');
        $newStatus = $isCurrentlyActive ? 'non-aktif' : 'aktif';

        if ($this->memberModel->updateStatus($id, $newStatus)) {
            if ($newStatus === 'non-aktif') {
                $_SESSION['member_success'] = 'Member "' . htmlspecialchars($member['nama_lengkap']) . '" berhasil di-nonaktifkan dan dipindahkan ke tab Member Non-Aktif.';
            } else {
                $_SESSION['member_success'] = 'Member "' . htmlspecialchars($member['nama_lengkap']) . '" berhasil diaktifkan kembali dan dipindahkan ke tab Member Aktif.';
            }
        } else {
            $_SESSION['member_error'] = 'Gagal mengubah status member.';
        }

        header("Location: index.php?url=member/index&tab=" . $tab);
        exit;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // IMPORT EXCEL
    // Kolom template: NIK | Nama Lengkap | Jabatan | Departemen | Perusahaan
    // ─────────────────────────────────────────────────────────────────────────
    public function import() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
            $file = $_FILES['excel_file'];
            
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $_SESSION['member_error'] = 'Gagal mengupload berkas Excel.';
                header("Location: index.php?url=member/index");
                exit;
            }

            $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if ($file_ext !== 'xlsx') {
                $_SESSION['member_error'] = 'Format file tidak didukung. Hanya menerima file .xlsx.';
                header("Location: index.php?url=member/index");
                exit;
            }

            $excelService = new ExcelImportService();
            $rows = $excelService->parseXlsx($file['tmp_name']);
            if ($rows === false || empty($rows)) {
                $_SESSION['member_error'] = 'Gagal membaca atau file Excel kosong.';
                header("Location: index.php?url=member/index");
                exit;
            }

            // Cari baris header (baik pada baris 1 template maupun setelah metadata hasil export)
            $startIndex = 0;
            $scanLimit = min(count($rows), 15);
            for ($r = 0; $r < $scanLimit; $r++) {
                $col0 = strtolower(trim((string)($rows[$r][0] ?? '')));
                $col1 = strtolower(trim((string)($rows[$r][1] ?? '')));
                if (str_contains($col0, 'nik') && str_contains($col1, 'nama')) {
                    $startIndex = $r + 1;
                    break;
                }
            }

            $importMode   = ($_POST['import_mode'] ?? 'skip') === 'update' ? 'update' : 'skip';
            $successCount = 0;
            $updateCount  = 0;
            $skipCount    = 0;
            $db = Database::getConnection();
            $db->beginTransaction();

            try {
                for ($i = $startIndex; $i < count($rows); $i++) {
                    $rowData = $rows[$i];
                    
                    // Kolom: 0=NIK, 1=Nama Lengkap, 2=Jabatan, 3=Departemen, 4=Perusahaan
                    $nik        = isset($rowData[0]) ? trim($rowData[0]) : '';
                    $nama       = isset($rowData[1]) ? trim($rowData[1]) : '';
                    $jabatan    = isset($rowData[2]) ? trim($rowData[2]) : null;
                    $departemen = isset($rowData[3]) ? trim($rowData[3]) : null;
                    $perusahaan = isset($rowData[4]) ? trim($rowData[4]) : null;

                    if (empty($nik) || empty($nama)) {
                        $skipCount++;
                        continue;
                    }

                    $this->masterDataModel->autoRegister($perusahaan, $departemen, $jabatan);

                    $existing = $this->memberModel->findByNik($nik);
                    if ($existing) {
                        if ($importMode === 'update') {
                            if ($this->memberModel->update($existing['id'], $nik, $nama, $jabatan, $departemen, $perusahaan)) {
                                $updateCount++;
                            } else {
                                $skipCount++;
                            }
                        } else {
                            $skipCount++;
                        }
                        continue;
                    }

                    if ($this->memberModel->create($nik, $nama, $jabatan, $departemen, $perusahaan)) {
                        $successCount++;
                    } else {
                        $skipCount++;
                    }
                }
                
                $db->commit();
                
                $msg = "Import selesai. Baru: $successCount member.";
                if ($updateCount > 0) {
                    $msg .= " Diperbarui: $updateCount member.";
                }
                if ($skipCount > 0) {
                    $msg .= " Dilewati (NIK duplikat/data tidak lengkap): $skipCount member.";
                }
                
                if ($successCount > 0 || $updateCount > 0) {
                    $_SESSION['member_success'] = $msg;
                } else {
                    $_SESSION['member_error'] = $msg;
                }
                
            } catch (Exception $e) {
                $db->rollBack();
                $_SESSION['member_error'] = 'Terjadi kesalahan sistem saat memproses data: ' . $e->getMessage();
            }
            
            header("Location: index.php?url=member/index");
            exit;
        }
        
        header("Location: index.php?url=member/index");
        exit;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DOWNLOAD TEMPLATE EXCEL
    // Menghasilkan file .xlsx template dengan 5 kolom termasuk Perusahaan
    // ─────────────────────────────────────────────────────────────────────────
    public function downloadTemplate() {
        $excelService = new ExcelImportService();
        $tmpFile = tempnam(sys_get_temp_dir(), 'ohs_member_tpl_') . '.xlsx';
        
        if (!$excelService->generateTemplate($tmpFile)) {
            $_SESSION['member_error'] = 'Gagal membuat file template Excel.';
            header("Location: index.php?url=member/index");
            exit;
        }

        // Bersihkan seluruh output buffer agar tidak ada spasi/byte korup sebelum binary ZIP
        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Template_Import_Member_OHS.xlsx"');
        header('Content-Transfer-Encoding: binary');
        header('Content-Length: ' . filesize($tmpFile));
        header('Cache-Control: max-age=0, must-revalidate');
        header('Pragma: public');
        header('Expires: 0');

        readfile($tmpFile);
        @unlink($tmpFile);
        exit;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // EXPORT DATA MEMBER KE EXCEL (.xlsx)
    // Format kolom A-E dibuat selaras dengan template import agar bisa diedit & re-import
    // ─────────────────────────────────────────────────────────────────────────
    public function export() {
        require_once __DIR__ . '/../services/ExcelExportService.php';

        $tab = isset($_GET['tab']) && in_array($_GET['tab'], ['aktif', 'non_aktif', 'all']) ? $_GET['tab'] : 'aktif';
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';

        $members = $this->memberModel->getAll($search, $tab);

        $statusLabel = $tab === 'all' ? 'Semua Status (Aktif & Non-Aktif)' : ($tab === 'non_aktif' ? 'Member Non-Aktif' : 'Member Aktif');
        $metadataRows = [
            ['DATA MEMBER KARYAWAN / INSPEKTOR BMC PORTAL', ''],
            ['Filter Status:', $statusLabel],
            ['Kata Kunci Pencarian:', $search !== '' ? $search : '-'],
            ['Total Data Diekspor:', count($members) . ' member'],
            ['Tanggal Export:', date('d M Y H:i') . ' WITA']
        ];

        $headers = [
            'NIK / Mine Permit ID',
            'Nama Lengkap',
            'Jabatan',
            'Departemen',
            'Perusahaan / Subkontraktor',
            'Status',
            'Terdaftar Sejak'
        ];

        $dataRows = [];
        foreach ($members as $m) {
            $statusText = (($m['status'] ?? 'aktif') === 'non-aktif' || ($m['status'] ?? '') === 'non_aktif')
                ? 'NON-AKTIF'
                : 'AKTIF';
            $dataRows[] = [
                $m['nik'] ?? '',
                $m['nama_lengkap'] ?? '',
                $m['jabatan'] ?? '',
                $m['departemen'] ?? '',
                $m['perusahaan'] ?? '',
                $statusText,
                !empty($m['created_at']) ? date('d/m/Y H:i', strtotime($m['created_at'])) : '-'
            ];
        }

        $colWidths = [
            0 => 24,
            1 => 30,
            2 => 24,
            3 => 22,
            4 => 32,
            5 => 14,
            6 => 20
        ];

        $filename = 'Data_Member_OHS_' . date('Y-m-d') . '.xlsx';
        $exportService = new ExcelExportService();
        $exportService->downloadXlsx($filename, 'Data Member', $metadataRows, $headers, $dataRows, $colWidths, [0]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // KOSONGKAN SELURUH DATA MEMBER (KHUSUS SUPER ADMIN)
    // ─────────────────────────────────────────────────────────────────────────
    public function clearAll() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SESSION['role'] ?? '') !== 'super_admin') {
            $_SESSION['member_error'] = 'Anda tidak memiliki izin untuk mengosongkan seluruh data member.';
            header("Location: index.php?url=member/index");
            exit;
        }

        if ($this->memberModel->deleteAll()) {
            $_SESSION['member_success'] = 'Seluruh data Member Management berhasil dikosongkan.';
        } else {
            $_SESSION['member_error'] = 'Gagal mengosongkan data Member Management.';
        }

        header("Location: index.php?url=member/index");
        exit;
    }
}
