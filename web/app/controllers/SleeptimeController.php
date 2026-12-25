<?php
class SleeptimeController {
    private $sleepModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $reqUrl = trim((string)($_GET['url'] ?? ''), '/');
        $isApiPublic = str_starts_with(strtolower($reqUrl), 'sleeptime/apisync')
                    || str_starts_with(strtolower($reqUrl), 'sleeptime/apiverifydriver')
                    || str_starts_with(strtolower($reqUrl), 'sleeptime/apiappversion')
                    || str_starts_with(strtolower($reqUrl), 'sleeptime/publiclist');
        if (!$isApiPublic && !isset($_SESSION['user_id'])) {
            header("Location: index.php?url=auth/login");
            exit;
        }
        require_once __DIR__ . '/../models/SleepRecord.php';
        $this->sleepModel = new SleepRecord();
    }

    private function checkPermission(string $action = 'view'): void {
        $role = $_SESSION['role'] ?? '';
        if ($role === 'super_admin') {
            return;
        }
        require_once __DIR__ . '/../models/Role.php';
        $roleModel = new Role();
        $rData = $roleModel->getRoleByKey($role);
        $perms = ($rData && !empty($rData['permissions'])) ? (json_decode($rData['permissions'], true) ?? []) : [];

        if (empty($perms)) {
            if ($role === 'admin' || $role === 'safety_officer') {
                return;
            }
            $perms = ['dashboard', 'hazard', 'near_miss', 'incident', 'documents'];
        }

        if (in_array('all', $perms, true) || in_array('sleeptime_' . $action, $perms, true)) {
            return;
        }
        if ($action === 'view' && in_array('sleeptime', $perms, true)) {
            return;
        }

        header("Location: index.php?url=dashboard/index");
        exit;
    }

    public function index() {
        $this->checkPermission('view');

        $startDate    = trim($_GET['start_date'] ?? '');
        $endDate      = trim($_GET['end_date'] ?? '');
        $statusFilter = trim($_GET['status'] ?? 'all');
        $search       = trim($_GET['search'] ?? '');
        $page         = max(1, (int)($_GET['page'] ?? 1));
        $limit        = 15;
        $offset       = ($page - 1) * $limit;

        $summary     = $this->sleepModel->getSummary($startDate, $endDate, $search);
        $totalRows   = $this->sleepModel->getCount($startDate, $endDate, $statusFilter, $search);
        $totalPages  = max(1, (int)ceil($totalRows / $limit));
        $records     = $this->sleepModel->getPaginated($limit, $offset, $startDate, $endDate, $statusFilter, $search);

        // Ambil member aktif untuk autocomplete / pilihan cepat driver
        require_once __DIR__ . '/../models/Member.php';
        $memberModel = new Member();
        $activeMembers = $memberModel->getAll('', 'aktif');

        $message = $_SESSION['sleeptime_success'] ?? '';
        $error   = $_SESSION['sleeptime_error'] ?? '';
        unset($_SESSION['sleeptime_success'], $_SESSION['sleeptime_error']);

        $apiToken = $_SESSION['app_settings']['sleeptime_api_token'] ?? '';
        if ($apiToken === '') {
            require_once __DIR__ . '/../models/Setting.php';
            Setting::load();
            $apiToken = $_SESSION['app_settings']['sleeptime_api_token'] ?? '';
        }

        // Daftarkan / perbarui info device terkoneksi di Master Data
        $deviceId = trim((string)($input['device_id'] ?? ''));
        if ($deviceId !== '') {
            require_once __DIR__ . '/../models/MasterData.php';
            $md = new MasterData();
            $devCheck = $md->registerOrUpdateFatigueDevice([
                'device_id'       => $deviceId,
                'device_name'     => $input['device_name'] ?? '',
                'nik'             => $member['nik'],
                'nama_driver'     => $member['nama_lengkap'],
                'perusahaan'      => $member['perusahaan'] ?? '',
                'app_version'     => $input['app_version'] ?? '',
                'explicit_verify' => !empty($input['explicit_verify']),
            ]);
            if (empty($devCheck['allowed'])) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => $devCheck['message'] ?? 'Perangkat diblokir.']);
                exit;
            }
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $scheme = $isHttps ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'portal.bmcproject.com';
        $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
        $apiEndpointUrl = "{$scheme}://{$host}{$scriptDir}/index.php?url=sleeptime/apiSync";

        require_once __DIR__ . '/../views/sleeptime/index.php';
    }

    /**
     * Halaman Monitoring Publik Jam Tidur Driver (Read-Only, tanpa perlu login)
     */
    public function publicList() {
        // Data jam tidur bersifat konfidensial: arahkan ke halaman internal terautentikasi
        header("Location: index.php?url=sleeptime/index");
        exit;
    }

    private function resolveMemberDriver(array &$data): ?string {
        if ($data['nik'] === '' || $data['jam_mulai_tidur'] === '' || $data['jam_bangun'] === '') {
            return 'NIK Driver, Jam Mulai Tidur, dan Jam Bangun wajib diisi.';
        }

        require_once __DIR__ . '/../models/Member.php';
        $memberModel = new Member();
        $member = $memberModel->findByNik($data['nik']);
        if (!$member) {
            return 'Driver dengan NIK "' . htmlspecialchars($data['nik']) . '" tidak terdaftar di Member Management.';
        }

        $data['nik']         = $member['nik'];
        $data['nama_driver'] = $member['nama_lengkap'];
        $data['perusahaan']  = $member['perusahaan'] ?? '';
        $data['departemen']  = $member['departemen'] ?? '';
        return null;
    }

    private function handleEvidenceUpload(): ?string {
        if (empty($_FILES['evidence_image']['tmp_name']) || $_FILES['evidence_image']['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        require_once __DIR__ . '/../services/StorageService.php';
        $storage = new StorageService();
        $res = $storage->storeUpload($_FILES['evidence_image'], 'Sleep_Records', 'Evidence', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
        return (!empty($res['success']) && !empty($res['path'])) ? $res['path'] : null;
    }

    public function store() {
        $this->checkPermission('edit');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=sleeptime/index");
            exit;
        }

        $data = [
            'tanggal'         => trim($_POST['tanggal'] ?? date('Y-m-d')),
            'shift'           => trim($_POST['shift'] ?? '-'),
            'nik'             => trim($_POST['nik'] ?? ''),
            'nama_driver'     => trim($_POST['nama_driver'] ?? ''),
            'perusahaan'      => trim($_POST['perusahaan'] ?? ''),
            'departemen'      => trim($_POST['departemen'] ?? ''),
            'no_unit'         => trim($_POST['no_unit'] ?? ''),
            'jam_mulai_tidur' => trim($_POST['jam_mulai_tidur'] ?? ''),
            'jam_bangun'      => trim($_POST['jam_bangun'] ?? ''),
            'catatan'         => trim($_POST['catatan'] ?? ''),
            'dicatat_oleh'    => $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Admin'),
        ];

        if ($err = $this->resolveMemberDriver($data)) {
            $_SESSION['sleeptime_error'] = $err;
            header("Location: index.php?url=sleeptime/index");
            exit;
        }

        $data['evidence_path'] = $this->handleEvidenceUpload();
        if (empty($data['evidence_path'])) {
            $_SESSION['sleeptime_error'] = 'Eviden Screenshot Aplikasi Jam Tidur HP wajib dilampirkan.';
            header("Location: index.php?url=sleeptime/index");
            exit;
        }

        if ($this->sleepModel->create($data)) {
            $durasi = SleepRecord::calculateSleepDuration($data['jam_mulai_tidur'], $data['jam_bangun']);
            $status = SleepRecord::determineFitStatus($durasi);
            $_SESSION['sleeptime_success'] = 'Data jam tidur driver "' . htmlspecialchars($data['nama_driver']) . '" berhasil disimpan (' . $durasi . ' Jam — ' . $status . ').';
        } else {
            $_SESSION['sleeptime_error'] = 'Gagal menyimpan data jam tidur driver.';
        }

        header("Location: index.php?url=sleeptime/index");
        exit;
    }

    public function update($id = null) {
        $this->checkPermission('edit');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$id) {
            header("Location: index.php?url=sleeptime/index");
            exit;
        }

        $data = [
            'tanggal'         => trim($_POST['tanggal'] ?? date('Y-m-d')),
            'shift'           => trim($_POST['shift'] ?? '-'),
            'nik'             => trim($_POST['nik'] ?? ''),
            'nama_driver'     => trim($_POST['nama_driver'] ?? ''),
            'perusahaan'      => trim($_POST['perusahaan'] ?? ''),
            'departemen'      => trim($_POST['departemen'] ?? ''),
            'no_unit'         => trim($_POST['no_unit'] ?? ''),
            'jam_mulai_tidur' => trim($_POST['jam_mulai_tidur'] ?? ''),
            'jam_bangun'      => trim($_POST['jam_bangun'] ?? ''),
            'catatan'         => trim($_POST['catatan'] ?? ''),
        ];

        if ($err = $this->resolveMemberDriver($data)) {
            $_SESSION['sleeptime_error'] = $err;
            header("Location: index.php?url=sleeptime/index");
            exit;
        }

        $uploadedEvidence = $this->handleEvidenceUpload();
        if ($uploadedEvidence !== null) {
            $data['evidence_path'] = $uploadedEvidence;
        }

        if ($this->sleepModel->update((int)$id, $data)) {
            $_SESSION['sleeptime_success'] = 'Data jam tidur driver berhasil diperbarui.';
        } else {
            $_SESSION['sleeptime_error'] = 'Gagal memperbarui data jam tidur driver.';
        }

        header("Location: index.php?url=sleeptime/index");
        exit;
    }

    public function delete($id = null) {
        $this->checkPermission('delete');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
            if ($this->sleepModel->delete((int)$id)) {
                $_SESSION['sleeptime_success'] = 'Data jam tidur driver berhasil dihapus.';
            } else {
                $_SESSION['sleeptime_error'] = 'Gagal menghapus data jam tidur driver.';
            }
        }
        header("Location: index.php?url=sleeptime/index");
        exit;
    }

    public function export() {
        $this->checkPermission('view');
        require_once __DIR__ . '/../services/ExcelExportService.php';

        $startDate    = trim($_GET['start_date'] ?? '');
        $endDate      = trim($_GET['end_date'] ?? '');
        $statusFilter = trim($_GET['status'] ?? 'all');
        $search       = trim($_GET['search'] ?? '');

        $rows = $this->sleepModel->getAllForExport($startDate, $endDate, $statusFilter, $search);

        $metadata = [
            ['REKAPITULASI PEMBACAAN JAM TIDUR DRIVER (FATIGUE CHECK)', ''],
            ['Periode:', ($startDate ?: 'Awal') . ' s/d ' . ($endDate ?: 'Sekarang')],
            ['Filter Status:', $statusFilter === 'all' ? 'Semua Status' : ($statusFilter === 'no_rest' ? 'Tanpa Istirahat Siang & Malam' : $statusFilter)],
            ['Total Data:', count($rows) . ' pemeriksaan'],
            ['Tanggal Export:', date('d M Y H:i') . ' WITA'],
        ];

        $headers = [
            'NO',
            'TANGGAL',
            'NIK / MINE PERMIT',
            'NAMA DRIVER',
            'PERUSAHAAN',
            'NO UNIT',
            'MULAI TIDUR',
            'BANGUN',
            'DURASI (JAM)',
            'STATUS KELAIKAN',
            'CATATAN',
            'DICATAT OLEH'
        ];

        $dataRows = [];
        foreach ($rows as $i => $r) {
            $dataRows[] = [
                $i + 1,
                date('d/m/Y', strtotime($r['tanggal'])),
                $r['nik'],
                $r['nama_driver'],
                $r['perusahaan'] ?: '-',
                $r['no_unit'] ?: '-',
                substr((string)$r['jam_mulai_tidur'], 0, 5),
                substr((string)$r['jam_bangun'], 0, 5),
                number_format((float)$r['durasi_tidur'], 2, '.', ''),
                $r['status_fit'],
                $r['catatan'] ?: '-',
                $r['dicatat_oleh'] ?: '-',
            ];
        }

        $colWidths = [
            0 => 7, 1 => 14, 2 => 22, 3 => 28,
            4 => 24, 5 => 16, 6 => 14, 7 => 14,
            8 => 15, 9 => 20, 10 => 30, 11 => 22
        ];

        $exportService = new ExcelExportService();
        $exportService->downloadXlsx('Rekap_Jam_Tidur_Driver_' . date('Y-m-d') . '.xlsx', 'Jam Tidur Driver', $metadata, $headers, $dataRows, $colWidths, [3]);
    }

    /**
     * Export Laporan Lengkap Jam Tidur Driver dalam format Siap Cetak / PDF
     * Mendukung range: daily, weekly, monthly, quarterly, semester, yearly, custom
     */
    public function exportPdf() {
        $this->checkPermission('view');
        if (empty($_SESSION['app_settings'])) {
            require_once __DIR__ . '/../models/Setting.php';
            Setting::load();
        }

        $rangeType    = trim($_GET['range_type'] ?? 'monthly');
        $refDate      = trim($_GET['ref_date'] ?? date('Y-m-d'));
        $month        = max(1, min(12, (int)($_GET['month'] ?? date('n'))));
        $year         = max(2020, min(2099, (int)($_GET['year'] ?? date('Y'))));
        $quarter      = max(1, min(4, (int)($_GET['quarter'] ?? ceil((int)date('n') / 3))));
        $semester     = max(1, min(2, (int)($_GET['semester'] ?? ((int)date('n') <= 6 ? 1 : 2))));
        $statusFilter = trim($_GET['status'] ?? 'all');
        $search       = trim($_GET['search'] ?? '');

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $startDate = '';
        $endDate   = '';
        $periodLabel = '';

        switch ($rangeType) {
            case 'daily':
                $ts = strtotime($refDate) ?: time();
                $startDate = date('Y-m-d', $ts);
                $endDate   = $startDate;
                $periodLabel = 'Harian (' . date('d', $ts) . ' ' . $namaBulan[(int)date('n', $ts)] . ' ' . date('Y', $ts) . ')';
                break;

            case 'weekly':
                $ts = strtotime($refDate) ?: time();
                $dow = (int)date('N', $ts);
                $monTs = strtotime('-' . ($dow - 1) . ' days', $ts);
                $sunTs = strtotime('+' . (7 - $dow) . ' days', $ts);
                $startDate = date('Y-m-d', $monTs);
                $endDate   = date('Y-m-d', $sunTs);
                $periodLabel = 'Mingguan (' . date('d/m/Y', $monTs) . ' s/d ' . date('d/m/Y', $sunTs) . ')';
                break;

            case 'monthly':
                $startDate = sprintf('%04d-%02d-01', $year, $month);
                $endDate   = date('Y-m-t', strtotime($startDate));
                $periodLabel = 'Bulanan (' . $namaBulan[$month] . ' ' . $year . ')';
                break;

            case 'quarterly':
                $qStartMonth = (($quarter - 1) * 3) + 1;
                $qEndMonth   = $qStartMonth + 2;
                $startDate   = sprintf('%04d-%02d-01', $year, $qStartMonth);
                $endDate     = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $qEndMonth)));
                $romawi      = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];
                $periodLabel = 'Triwulan ' . $romawi[$quarter] . ' (' . $namaBulan[$qStartMonth] . ' – ' . $namaBulan[$qEndMonth] . ' ' . $year . ')';
                break;

            case 'semester':
                $sStartMonth = ($semester === 1) ? 1 : 7;
                $sEndMonth   = ($semester === 1) ? 6 : 12;
                $startDate   = sprintf('%04d-%02d-01', $year, $sStartMonth);
                $endDate     = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $sEndMonth)));
                $romawi      = [1 => 'I', 2 => 'II'];
                $periodLabel = 'Semester ' . $romawi[$semester] . ' (' . $namaBulan[$sStartMonth] . ' – ' . $namaBulan[$sEndMonth] . ' ' . $year . ')';
                break;

            case 'yearly':
                $startDate   = sprintf('%04d-01-01', $year);
                $endDate     = sprintf('%04d-12-31', $year);
                $periodLabel = 'Tahunan (' . $year . ')';
                break;

            default:
                $startDate = trim($_GET['start_date'] ?? '');
                $endDate   = trim($_GET['end_date'] ?? '');
                $periodLabel = 'Periode Kustom (' . ($startDate ? date('d/m/Y', strtotime($startDate)) : 'Awal') . ' s/d ' . ($endDate ? date('d/m/Y', strtotime($endDate)) : 'Sekarang') . ')';
                break;
        }

        $records = $this->sleepModel->getAllForExport($startDate, $endDate, $statusFilter, $search);

        $stats = [
            'total'     => count($records),
            'fit'       => 0,
            'pantauan'  => 0,
            'unfit'     => 0,
            'istirahat' => 0,
            'avg_dur'   => 0.0,
        ];
        $sumDur = 0.0;
        foreach ($records as $r) {
            $sumDur += (float)($r['durasi_tidur'] ?? 0);
            $st = $r['status_fit'] ?? '';
            if ($st === 'FIT') $stats['fit']++;
            elseif ($st === 'PERLU PANTAUAN') $stats['pantauan']++;
            elseif ($st === 'UNFIT') $stats['unfit']++;
            elseif (in_array($st, ['ISTIRAHAT SIANG', 'ISTIRAHAT MALAM'], true)) $stats['istirahat']++;
        }
        if ($stats['total'] > 0) {
            $stats['avg_dur'] = round($sumDur / $stats['total'], 1);
        }

        require_once __DIR__ . '/../views/sleeptime/export_pdf.php';
    }

    /**
     * Endpoint publik untuk pengecekan versi terbaru aplikasi Android BMC Fatigue Sync
     * GET index.php?url=sleeptime/apiAppVersion
     */
    public function apiAppVersion() {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $versionFile = __DIR__ . '/../../public/downloads/version.json';
        $data = null;
        if (is_file($versionFile)) {
            $raw = @file_get_contents($versionFile);
            $parsed = json_decode((string)$raw, true);
            if (is_array($parsed)) {
                $data = $parsed;
            }
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $scheme = $isHttps ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'portal.bmcproject.com';

        if (!$data) {
            $data = [
                'version_code' => 2,
                'version_name' => '1.2.0',
                'apk_url'      => "{$scheme}://{$host}/public/downloads/BMCFatigueSync.apk",
                'changelog'    => 'Pembaruan aplikasi BMC Fatigue Sync.'
            ];
        }

        if (empty($_SESSION['app_settings'])) {
            require_once __DIR__ . '/../models/Setting.php';
            Setting::load();
        }
        $logoPath = trim((string)($_SESSION['app_settings']['logo_path'] ?? ''));
        $logoUrl  = '';
        if ($logoPath !== '') {
            $logoUrl = preg_match('#^https?://#i', $logoPath)
                ? $logoPath
                : "{$scheme}://{$host}/app/" . ltrim($logoPath, '/');
        }

        $deviceState = [];
        $qDeviceId = trim((string)($_GET['device_id'] ?? ''));
        if ($qDeviceId !== '') {
            require_once __DIR__ . '/../models/MasterData.php';
            $md = new MasterData();
            $st = $md->getFatigueDeviceLockState($qDeviceId);
            if (!empty($st['found'])) {
                $deviceState = [
                    'device_locked' => !empty($st['is_locked']),
                    'device_active' => !empty($st['active']),
                ];
            }
        }

        echo json_encode(array_merge([
            'success'            => true,
            'company_logo_url'   => $logoUrl,
            'company_name_short' => $_SESSION['app_settings']['company_name_short'] ?? 'BMC',
        ], $deviceState, $data));
        exit;
    }

    /**
     * Endpoint publik untuk verifikasi NIK Driver dari aplikasi Android BMC Fatigue Sync
     * POST index.php?url=sleeptime/apiVerifyDriver
     */
    public function apiVerifyDriver() {
        header('Content-Type: application/json; charset=UTF-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Metode harus POST.']);
            exit;
        }

        $rawBody = file_get_contents('php://input');
        $jsonBody = json_decode($rawBody, true);
        $input = is_array($jsonBody) ? $jsonBody : $_POST;
        $nik = trim((string)($input['nik'] ?? ''));

        if ($nik === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'NIK / Mine Permit ID wajib diisi.']);
            exit;
        }

        require_once __DIR__ . '/../models/Member.php';
        $memberModel = new Member();
        $member = $memberModel->findByNik($nik);

        if (!$member) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'NIK "' . $nik . '" belum terdaftar di Member Management.']);
            exit;
        }

        if (($member['status'] ?? 'aktif') !== 'aktif' && ($member['status'] ?? '') !== '') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Status Member tidak aktif. Hubungi Admin OHS.']);
            exit;
        }

        $apiToken = $_SESSION['app_settings']['sleeptime_api_token'] ?? '';
        if ($apiToken === '') {
            require_once __DIR__ . '/../models/Setting.php';
            Setting::load();
            $apiToken = $_SESSION['app_settings']['sleeptime_api_token'] ?? '';
        }

        // Daftarkan / perbarui info device terkoneksi di Master Data
        $isLocked = false;
        $deviceId = trim((string)($input['device_id'] ?? ''));
        if ($deviceId !== '') {
            require_once __DIR__ . '/../models/MasterData.php';
            $md = new MasterData();
            $devCheck = $md->registerOrUpdateFatigueDevice([
                'device_id'       => $deviceId,
                'device_name'     => $input['device_name'] ?? '',
                'nik'             => $member['nik'],
                'nama_driver'     => $member['nama_lengkap'],
                'perusahaan'      => $member['perusahaan'] ?? '',
                'app_version'     => $input['app_version'] ?? '',
                'explicit_verify' => !empty($input['explicit_verify']),
            ]);
            if (empty($devCheck['allowed'])) {
                http_response_code(403);
                echo json_encode([
                    'success'   => false,
                    'is_locked' => !empty($devCheck['is_locked']),
                    'message'   => $devCheck['message'] ?? 'Perangkat diblokir.',
                ]);
                exit;
            }
            $isLocked = !empty($devCheck['is_locked']);
        }

        echo json_encode([
            'success'   => true,
            'message'   => 'Driver terverifikasi di OHS Portal.',
            'is_locked' => $isLocked,
            'api_token' => $apiToken,
            'driver' => [
                'nik'          => $member['nik'],
                'nama_lengkap' => $member['nama_lengkap'],
                'jabatan'      => $member['jabatan'] ?? '-',
                'departemen'   => $member['departemen'] ?? '-',
                'perusahaan'   => $member['perusahaan'] ?? '-',
            ]
        ]);
        exit;
    }

    private function detectShiftFromSleepTimes(string $startTime, string $endTime, string $nik = '', string $tanggal = ''): ?string {
        $startParts = explode(':', $startTime);
        $endParts   = explode(':', $endTime);
        if (count($startParts) < 2 || count($endParts) < 2) {
            return null;
        }
        $startHour = (int)$startParts[0];
        $endHour   = (int)$endParts[0];
        $durasi    = SleepRecord::calculateSleepDuration($startTime, $endTime);

        // Tidur singkat jam istirahat siang (11:00 - 15:59, < 2.5 jam) saat sudah punya tidur utama Shift 1 Pagi
        if (SleepRecord::isDaytimeBreakWindow($durasi, $startTime, $endTime)) {
            if ($nik === '' || $tanggal === '' || $this->sleepModel->hasMainSleepForShift($nik, $tanggal, 'Shift 1 (Pagi)')) {
                return 'Shift 1 (Pagi)';
            }
        }
        // Tidur singkat jam istirahat malam (23:00 - 03:59, < 2.5 jam) saat sudah punya tidur utama Shift 2 Malam
        if (SleepRecord::isNightBreakWindow($durasi, $startTime, $endTime) && $nik !== '' && $tanggal !== '') {
            if ($this->sleepModel->hasMainSleepForShift($nik, $tanggal, 'Shift 2 (Malam)')) {
                return 'Shift 2 (Malam)';
            }
        }

        // Tidur malam/dini hari & bangun pagi (02:00 - 11:59) -> persiapan Shift 1 (Pagi)
        if ($endHour >= 2 && $endHour <= 11 && ($startHour >= 18 || $startHour <= 4)) {
            return 'Shift 1 (Pagi)';
        }
        // Tidur pagi/siang & bangun siang/sore/malam -> persiapan Shift 2 (Malam)
        if (($endHour >= 12 && $endHour <= 23) || ($startHour >= 5 && $startHour <= 15)) {
            return 'Shift 2 (Malam)';
        }
        return ($endHour >= 2 && $endHour <= 11) ? 'Shift 1 (Pagi)' : 'Shift 2 (Malam)';
    }

    /**
     * Endpoint REST API untuk sinkronisasi otomatis dari aplikasi Android Health Connect (Mi Fitness)
     * POST index.php?url=sleeptime/apiSync
     * Header: X-API-Token: <token>
     */
    public function apiSync() {
        header('Content-Type: application/json; charset=UTF-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Metode harus POST.']);
            exit;
        }

        $rawBody = file_get_contents('php://input');
        $jsonBody = json_decode($rawBody, true);
        $input = is_array($jsonBody) ? $jsonBody : $_POST;

        $expectedToken = $_SESSION['app_settings']['sleeptime_api_token'] ?? '';
        if ($expectedToken === '') {
            require_once __DIR__ . '/../models/Setting.php';
            Setting::load();
            $expectedToken = $_SESSION['app_settings']['sleeptime_api_token'] ?? '';
        }

        $providedToken = $_SERVER['HTTP_X_API_TOKEN'] ?? ($input['api_token'] ?? '');
        if ($expectedToken === '' || $providedToken === '' || !hash_equals((string)$expectedToken, (string)$providedToken)) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'API Token tidak valid.']);
            exit;
        }

        $jamMulai  = trim((string)($input['jam_mulai_tidur'] ?? ''));
        $jamBangun = trim((string)($input['jam_bangun'] ?? ''));
        $nikRaw    = trim((string)($input['nik'] ?? ''));
        $tglRaw    = trim((string)($input['tanggal'] ?? date('Y-m-d')));
        $data = [
            'tanggal'         => $tglRaw,
            'shift'           => '-',
            'nik'             => $nikRaw,
            'no_unit'         => trim((string)($input['no_unit'] ?? '')),
            'jam_mulai_tidur' => $jamMulai,
            'jam_bangun'      => $jamBangun,
            'catatan'         => trim((string)($input['catatan'] ?? '')),
            'sumber'          => trim((string)($input['sumber'] ?? 'Mi Fitness / Health Connect')),
            'dicatat_oleh'    => 'Health Connect Sync',
        ];

        if ($err = $this->resolveMemberDriver($data)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => strip_tags($err)]);
            exit;
        }

        if ($this->sleepModel->upsertFromSync($data)) {
            $durasi = SleepRecord::calculateSleepDuration($data['jam_mulai_tidur'], $data['jam_bangun']);
            $status = $this->sleepModel->resolveStatusWithContext($durasi, $data['jam_mulai_tidur'], $data['jam_bangun'], $data['nik'], $data['tanggal']);

            $deviceId = trim((string)($input['device_id'] ?? ''));
            if ($deviceId !== '') {
                require_once __DIR__ . '/../models/MasterData.php';
                $md = new MasterData();
                $devCheck = $md->registerOrUpdateFatigueDevice([
                    'device_id'        => $deviceId,
                    'device_name'      => $input['device_name'] ?? '',
                    'nik'              => $data['nik'],
                    'nama_driver'      => $data['nama_driver'],
                    'perusahaan'       => $data['perusahaan'] ?? '',
                    'app_version'      => $input['app_version'] ?? '',
                    'update_sync_time' => true,
                    'last_sync_status' => $durasi . ' Jam (' . $status . ')',
                ]);
                if (empty($devCheck['allowed'])) {
                    http_response_code(403);
                    echo json_encode([
                        'success' => false,
                        'message' => $devCheck['message'] ?? 'Perangkat diblokir atau terkunci ke driver lain.',
                    ]);
                    exit;
                }
            }

            echo json_encode([
                'success' => true,
                'message' => 'Data jam tidur berhasil disinkronkan.',
                'data' => [
                    'nik'          => $data['nik'],
                    'nama_driver'  => $data['nama_driver'],
                    'tanggal'      => $data['tanggal'],
                    'durasi_tidur' => $durasi,
                    'status_fit'   => $status,
                    'sumber'       => $data['sumber'],
                ]
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan data ke database.']);
        }
        exit;
    }
}
