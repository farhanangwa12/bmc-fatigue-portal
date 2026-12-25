<?php
/**
 * @var array $summary
 * @var array $records
 * @var array $activeMembers
 * @var string $startDate
 * @var string $endDate
 * @var string $statusFilter
 * @var string $search
 * @var int $page
 * @var int $totalPages
 * @var int $totalRows
 * @var string $message
 * @var string $error
 */
include_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../../services/StorageService.php';
$hasActiveFilter = ($startDate !== '' || $endDate !== '' || ($statusFilter !== '' && $statusFilter !== 'all') || $search !== '');
?>

<div class="content-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title"><i class="fa-solid fa-bed me-2 text-primary"></i>Jam Tidur Driver (Fatigue Check)</h1>
        <p class="page-subtitle text-muted mb-0">Pemantauan durasi istirahat &amp; kelaikan kerja (Fit to Work) driver sebelum mengoperasikan unit</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn <?= $hasActiveFilter ? 'btn-primary' : 'btn-outline-secondary'; ?> rounded-pill fw-semibold shadow-sm btn-icon-expand"
                data-bs-toggle="collapse" data-bs-target="#sleepFilterCollapse" aria-expanded="<?= $hasActiveFilter ? 'true' : 'false'; ?>" aria-controls="sleepFilterCollapse"
                title="Filter &amp; Pencarian<?= $hasActiveFilter ? ' (Aktif)' : ''; ?>" aria-label="Filter &amp; Pencarian">
            <i class="fa-solid fa-sliders"></i><span class="btn-expand-label">Filter<?= $hasActiveFilter ? ' (Aktif)' : ''; ?></span>
        </button>
        <?php if ($canEdit('sleeptime')): ?>
        <button type="button" class="btn btn-outline-primary rounded-pill fw-semibold shadow-sm btn-icon-expand"
                data-bs-toggle="modal" data-bs-target="#apiSyncInfoModal" title="Info API Sinkronisasi HP (Mi Fitness / Health Connect)" aria-label="Sinkronisasi HP">
            <i class="fa-solid fa-mobile-screen-button"></i><span class="btn-expand-label">Sinkronisasi HP</span>
        </button>
        <?php endif; ?>
        <a href="index.php?url=sleeptime/export&start_date=<?= urlencode($startDate); ?>&end_date=<?= urlencode($endDate); ?>&status=<?= urlencode($statusFilter); ?>&search=<?= urlencode($search); ?>"
           class="btn btn-outline-success rounded-pill fw-semibold shadow-sm btn-icon-expand" title="Export Excel (.xlsx)" aria-label="Export Excel">
            <i class="fa-solid fa-file-excel"></i><span class="btn-expand-label">Export Excel</span>
        </a>
        <button type="button" class="btn btn-outline-danger rounded-pill fw-semibold shadow-sm btn-icon-expand"
                data-bs-toggle="modal" data-bs-target="#exportPdfModal" title="Export Laporan PDF (Kop Surat)" aria-label="Export PDF">
            <i class="fa-solid fa-file-pdf"></i><span class="btn-expand-label">Export PDF</span>
        </button>
        <?php if ($canEdit('sleeptime')): ?>
        <button type="button" class="btn btn-primary rounded-pill fw-semibold shadow-sm btn-icon-expand"
                onclick="openCreateSleepModal()" title="Catat Jam Tidur Driver" aria-label="Catat Jam Tidur">
            <i class="fa-solid fa-plus"></i><span class="btn-expand-label">Catat Jam Tidur</span>
        </button>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i> <?= htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert">
        <i class="fa-solid fa-circle-xmark me-2"></i> <?= htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<!-- Ringkasan KPI Fatigue -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Total Pemeriksaan</div>
                    <div class="fw-bold text-dark mt-1" style="font-size: 24px;"><?= (int)$summary['total_cek']; ?></div>
                    <small class="text-muted">Rata-rata <?= number_format((float)$summary['avg_durasi'], 1); ?> Jam</small>
                </div>
                <span class="badge bg-primary-subtle text-primary rounded-circle p-2"><i class="fa-solid fa-clipboard-list fs-5"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Fit (&#8805; 6 Jam)</div>
                    <div class="fw-bold text-success mt-1" style="font-size: 24px;"><?= (int)$summary['total_fit']; ?></div>
                    <small class="text-muted">Siap mengoperasikan unit</small>
                </div>
                <span class="badge bg-success-subtle text-success rounded-circle p-2"><i class="fa-solid fa-circle-check fs-5"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Pantauan (5.0 - 5.9 Jam)</div>
                    <div class="fw-bold text-warning mt-1" style="font-size: 24px;"><?= (int)$summary['total_pantauan']; ?></div>
                    <small class="text-muted">Perlu pengawasan / cek ulang</small>
                </div>
                <span class="badge bg-warning-subtle text-warning rounded-circle p-2"><i class="fa-solid fa-triangle-exclamation fs-5"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Unfit (&lt; 5 Jam)</div>
                    <div class="fw-bold text-danger mt-1" style="font-size: 24px;"><?= (int)$summary['total_unfit']; ?></div>
                    <small class="text-muted">Dilarang operasi / istirahat</small>
                </div>
                <span class="badge bg-danger-subtle text-danger rounded-circle p-2"><i class="fa-solid fa-ban fs-5"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- Filter & Pencarian (Collapsible, tombol di header atas) -->
<div class="collapse <?= $hasActiveFilter ? 'show' : ''; ?>" id="sleepFilterCollapse">
    <div class="card border-0 shadow-sm rounded-4 mb-4 p-4">
        <form method="GET" action="index.php" class="row g-3 align-items-end">
            <input type="hidden" name="url" value="sleeptime/index">
            <div class="col-6 col-md-2">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($startDate); ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($endDate); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Status Kelaikan</label>
                <select name="status" class="form-select">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                    <option value="no_rest" <?= $statusFilter === 'no_rest' ? 'selected' : ''; ?>>Tanpa Istirahat Siang &amp; Malam</option>
                    <option value="FIT" <?= $statusFilter === 'FIT' ? 'selected' : ''; ?>>FIT (&#8805; 6 Jam)</option>
                    <option value="PERLU PANTAUAN" <?= $statusFilter === 'PERLU PANTAUAN' ? 'selected' : ''; ?>>PERLU PANTAUAN (5.0 - 5.9 Jam)</option>
                    <option value="UNFIT" <?= $statusFilter === 'UNFIT' ? 'selected' : ''; ?>>UNFIT (&lt; 5 Jam)</option>
                    <option value="ISTIRAHAT SIANG" <?= $statusFilter === 'ISTIRAHAT SIANG' ? 'selected' : ''; ?>>ISTIRAHAT SIANG (&lt; 2.5 Jam)</option>
                    <option value="ISTIRAHAT MALAM" <?= $statusFilter === 'ISTIRAHAT MALAM' ? 'selected' : ''; ?>>ISTIRAHAT MALAM (&lt; 2.5 Jam)</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Cari Driver / NIK</label>
                <input type="text" name="search" class="form-control" value="<?= htmlspecialchars($search); ?>" placeholder="Ketik nama atau NIK...">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-magnifying-glass me-1"></i> Filter</button>
                <a href="index.php?url=sleeptime/index" class="btn btn-secondary" title="Reset Filter"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Data Jam Tidur Driver -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4 text-center" style="width: 56px;">NO</th>
                    <th class="text-nowrap">TANGGAL</th>
                    <th>DRIVER &amp; NIK</th>
                    <th>PERUSAHAAN</th>
                    <th class="text-center text-nowrap">WAKTU TIDUR</th>
                    <th class="text-center text-nowrap">DURASI</th>
                    <th class="text-center text-nowrap">STATUS</th>
                    <th>CATATAN &amp; SUMBER</th>
                    <?php if ($canEdit('sleeptime') || $canDelete('sleeptime')): ?>
                        <th class="text-end pe-4 text-nowrap">AKSI</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($records)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-bed fa-2x mb-2 d-block opacity-50"></i>
                            Belum ada data pembacaan jam tidur driver yang tercatat.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($records as $idx => $r):
                        $rowNum = (($page - 1) * $limit) + $idx + 1;
                        $dur = (float)$r['durasi_tidur'];
                        $st  = $r['status_fit'];
                        $badgeClass = 'bg-success-subtle text-success border border-success-subtle';
                        if ($st === 'PERLU PANTAUAN') {
                            $badgeClass = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                        } elseif ($st === 'UNFIT') {
                            $badgeClass = 'bg-danger-subtle text-danger border border-danger-subtle';
                        } elseif (in_array($st, ['ISTIRAHAT SIANG', 'ISTIRAHAT MALAM'], true)) {
                            $badgeClass = 'bg-info-subtle text-info-emphasis border border-info-subtle';
                        }
                        $metricColorClass = in_array($st, ['ISTIRAHAT SIANG', 'ISTIRAHAT MALAM'], true)
                            ? 'text-info-emphasis'
                            : ($st === 'FIT' ? 'text-success' : ($st === 'PERLU PANTAUAN' ? 'text-warning' : 'text-danger'));
                        $noUnit = trim((string)($r['no_unit'] ?? ''));
                        $perusahaan = trim((string)($r['perusahaan'] ?? ''));
                        $catatan = trim((string)($r['catatan'] ?? ''));
                        $sumberVal = trim((string)($r['sumber'] ?? 'Manual'));
                        $isAutoSync = stripos($sumberVal, 'Manual') === false;
                        $evUrl = !empty($r['evidence_path']) ? StorageService::getDisplayUrl($r['evidence_path']) : '';
                        $detailData = $r;
                        $detailData['tanggal_formatted'] = date('d M Y', strtotime($r['tanggal']));
                        $detailData['evidence_url'] = $evUrl;
                    ?>
                    <tr style="cursor: pointer;" onclick="openDetailSleepModal(<?= htmlspecialchars(json_encode($detailData), ENT_QUOTES, 'UTF-8'); ?>)">
                        <td class="ps-4 text-center text-muted fw-semibold"><?= $rowNum; ?></td>
                        <td class="text-nowrap">
                            <div class="fw-semibold text-dark"><?= date('d M Y', strtotime($r['tanggal'])); ?></div>
                        </td>
                        <td>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($r['nama_driver']); ?></div>
                            <small class="text-primary font-monospace"><?= htmlspecialchars($r['nik']); ?></small>
                        </td>
                        <td>
                            <?php if ($noUnit !== ''): ?>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($noUnit); ?></div>
                                <small class="text-muted"><?= htmlspecialchars($perusahaan !== '' ? $perusahaan : '-'); ?></small>
                            <?php else: ?>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($perusahaan !== '' ? $perusahaan : '-'); ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center text-nowrap">
                            <span class="fw-bold <?= $metricColorClass; ?>">
                                <?= substr((string)$r['jam_mulai_tidur'], 0, 5); ?> &rarr; <?= substr((string)$r['jam_bangun'], 0, 5); ?>
                            </span>
                        </td>
                        <td class="text-center text-nowrap">
                            <span class="fw-bold <?= $metricColorClass; ?>">
                                <?= number_format($dur, 1); ?> Jam
                            </span>
                        </td>
                        <td class="text-center text-nowrap">
                            <span class="badge rounded-pill px-3 py-1 <?= $badgeClass; ?>"><?= htmlspecialchars($st); ?></span>
                        </td>
                        <td style="max-width: 240px;">
                            <?php if ($catatan !== ''): ?>
                                <div class="text-dark text-truncate" title="<?= htmlspecialchars($catatan); ?>">
                                    <?= htmlspecialchars($catatan); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($evUrl !== ''): ?>
                                <a href="<?= htmlspecialchars($evUrl); ?>" target="_blank" onclick="event.stopPropagation();" class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none mt-1 mb-1">
                                    <i class="fa-regular fa-image me-1"></i>Lihat Eviden
                                </a>
                            <?php endif; ?>
                            <small class="text-muted d-block">
                                <i class="fa-solid <?= $isAutoSync ? 'fa-heart-pulse text-info' : 'fa-keyboard text-secondary'; ?> me-1"></i><?= htmlspecialchars($sumberVal); ?>
                            </small>
                            <?php if (!empty($r['dicatat_oleh']) && $r['dicatat_oleh'] !== 'Health Connect Sync'): ?>
                                <small class="text-muted d-block">Oleh: <?= htmlspecialchars($r['dicatat_oleh']); ?></small>
                            <?php endif; ?>
                        </td>
                        <?php if ($canEdit('sleeptime') || $canDelete('sleeptime')): ?>
                        <td class="text-end pe-4 text-nowrap" onclick="event.stopPropagation();">
                            <div class="btn-group btn-group-sm">
                                <?php if ($canEdit('sleeptime')): ?>
                                <button type="button" class="btn btn-outline-primary btn-icon-expand btn-icon-expand-sm" title="Edit Data" aria-label="Edit"
                                        onclick="openEditSleepModal(<?= htmlspecialchars(json_encode($r)); ?>)">
                                    <i class="fa-solid fa-pen"></i><span class="btn-expand-label">Edit</span>
                                </button>
                                <?php endif; ?>
                                <?php if ($canDelete('sleeptime')): ?>
                                <form action="index.php?url=sleeptime/delete/<?= (int)$r['id']; ?>" method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus catatan jam tidur untuk <?= htmlspecialchars(addslashes($r['nama_driver'])); ?>?');">
                                    <button type="submit" class="btn btn-outline-danger btn-icon-expand btn-icon-expand-sm" title="Hapus Data" aria-label="Hapus">
                                        <i class="fa-solid fa-trash"></i><span class="btn-expand-label">Hapus</span>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center py-3 px-4 border-top">
        <small class="text-muted">Halaman <?= $page; ?> dari <?= $totalPages; ?> (Total <?= $totalRows; ?> data)</small>
        <div class="btn-group btn-group-sm">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <a href="index.php?url=sleeptime/index&page=<?= $p; ?>&start_date=<?= urlencode($startDate); ?>&end_date=<?= urlencode($endDate); ?>&status=<?= urlencode($statusFilter); ?>&search=<?= urlencode($search); ?>"
                   class="btn <?= $p === $page ? 'btn-primary' : 'btn-outline-secondary'; ?>"><?= $p; ?></a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Info API Sinkronisasi HP (Mi Fitness / Health Connect) -->
<div class="modal fade" id="apiSyncInfoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header text-white p-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-mobile-screen-button me-2"></i>Sinkronisasi Otomatis Mi Fitness / Health Connect
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small mb-3">
                    Gunakan <strong>Endpoint URL</strong> dan <strong>API Token</strong> di bawah ini pada aplikasi Android <strong>BMC Fatigue Sync</strong> (semua merek HP Android 8+ yang mendukung Health Connect) untuk membaca data tidur dari <strong>Mi Fitness → Health Connect</strong> dan mengirimkannya otomatis ke OHS Portal.
                </p>
                <div class="p-3 rounded-3 border bg-primary-subtle border-primary-subtle d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <div>
                        <div class="fw-bold text-dark"><i class="fa-brands fa-android text-success me-1"></i> Aplikasi Android Pendamping (APK)</div>
                        <small class="text-secondary">Pasang di HP Android driver (semua merek, selama mendukung Health Connect).</small>
                    </div>
                    <a href="../public/downloads/BMCFatigueSync.apk" download="BMCFatigueSync.apk" class="btn btn-success rounded-pill px-3 fw-semibold shadow-sm">
                        <i class="fa-solid fa-download me-1"></i> Download APK
                    </a>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Endpoint API URL (POST JSON)</label>
                    <div class="input-group">
                        <input type="text" class="form-control bg-light font-monospace" id="apiEndpointCopy" value="<?= htmlspecialchars($apiEndpointUrl ?? ''); ?>" readonly>
                        <button class="btn btn-outline-primary" type="button" onclick="copyFieldText('apiEndpointCopy', this)"><i class="fa-regular fa-copy me-1"></i> Salin</button>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">API Token (Header: <code>X-API-Token</code>)</label>
                    <div class="input-group">
                        <input type="text" class="form-control bg-light font-monospace" id="apiTokenCopy" value="<?= htmlspecialchars($apiToken ?? ''); ?>" readonly>
                        <button class="btn btn-outline-primary" type="button" onclick="copyFieldText('apiTokenCopy', this)"><i class="fa-regular fa-copy me-1"></i> Salin</button>
                    </div>
                </div>
                <div class="p-3 rounded-3 border bg-light small">
                    <div class="fw-bold text-dark mb-1">Contoh Payload JSON:</div>
                    <pre class="mb-0 text-dark" style="font-size: 12px;">{
  "nik": "F01250038",
  "tanggal": "<?= date('Y-m-d'); ?>",
  "shift": "Shift 1 (Pagi)",
  "no_unit": "DT-012",
  "jam_mulai_tidur": "22:15",
  "jam_bangun": "05:30",
  "sumber": "Mi Fitness / Health Connect"
}</pre>
                </div>
            </div>
            <div class="modal-footer bg-light border-top p-3">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Catat / Edit Jam Tidur Driver -->
<div class="modal fade" id="sleepRecordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header text-white p-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                <h5 class="modal-title fw-bold" id="sleepModalTitle">
                    <i class="fa-solid fa-bed me-2"></i>Catat Jam Tidur Driver
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="sleepRecordForm" action="index.php?url=sleeptime/store" method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Tanggal Pemeriksaan <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" id="sleep_tanggal" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label">NIK / Mine Permit ID <span class="text-danger">*</span></label>
                            <input type="text" name="nik" id="sleep_nik" list="driverMembersDatalist" class="form-control" placeholder="Ketik / pilih NIK driver..." required autocomplete="off">
                            <datalist id="driverMembersDatalist">
                                <?php foreach ($activeMembers as $m): ?>
                                    <option value="<?= htmlspecialchars($m['nik']); ?>"><?= htmlspecialchars($m['nama_lengkap'] . ' (' . ($m['perusahaan'] ?: '-') . ')'); ?></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label">Nama Driver (Otomatis dari Member) <span class="text-danger">*</span></label>
                            <input type="text" name="nama_driver" id="sleep_nama" class="form-control bg-light" placeholder="Terisi otomatis dari Member Management" readonly required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">No. Unit / Kendaraan</label>
                            <input type="text" name="no_unit" id="sleep_unit" class="form-control" placeholder="Contoh: DT-012 / LV-05">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Perusahaan</label>
                            <input type="text" name="perusahaan" id="sleep_perusahaan" class="form-control bg-light" placeholder="Otomatis dari Member" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Departemen</label>
                            <input type="text" name="departemen" id="sleep_departemen" class="form-control bg-light" placeholder="Otomatis dari Member" readonly>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 border bg-light mb-3">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-4">
                                <label class="form-label">Jam Mulai Tidur <span class="text-danger">*</span></label>
                                <input type="time" name="jam_mulai_tidur" id="sleep_start" class="form-control" value="22:00" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Jam Bangun <span class="text-danger">*</span></label>
                                <input type="time" name="jam_bangun" id="sleep_end" class="form-control" value="03:00" required>
                            </div>
                            <div class="col-md-4 text-md-center">
                                <small class="text-muted d-block mb-1">Hasil Pembacaan Otomatis</small>
                                <div id="sleepPreviewText" class="fw-bold text-success">6.0 Jam (FIT)</div>
                                <small class="text-muted d-block mt-1" style="font-size: 11px;">FIT: &ge; 6 Jam | Pantauan: 5.0 &ndash; 5.9 Jam | UNFIT: &lt; 5.0 Jam</small>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6 d-flex flex-column">
                            <label for="sleep_evidence" class="form-label">Eviden Screenshot Aplikasi Jam Tidur HP <span class="text-danger">*</span></label>
                            <div class="drag-drop-zone border-2 border-dashed rounded-4 p-2 text-center position-relative flex-grow-1 d-flex align-items-center justify-content-center" id="sleepDropZone" style="background: #f8fafc; border: 2px dashed #cbd5e1; cursor: pointer; transition: all 0.2s ease-in-out; min-height: 112px;">
                                <input type="file" name="evidence_image" id="sleep_evidence" class="position-absolute top-0 start-0 w-100 h-100 opacity-0" accept="image/*" style="cursor: pointer; z-index: 5;">

                                <div id="sleepDropZoneDefault" class="py-1">
                                    <div class="mb-1">
                                        <div class="d-inline-flex align-items-center justify-content-center text-primary rounded-circle shadow-sm" style="width: 34px; height: 34px; background: #eff6ff;">
                                            <i class="fa-solid fa-cloud-arrow-up text-primary"></i>
                                        </div>
                                    </div>
                                    <div class="fw-bold text-dark" style="font-size: 12px;">Drag &amp; Drop Foto Di Sini</div>
                                    <div class="text-muted mb-1" style="font-size: 11px;">atau <span class="text-primary text-decoration-underline fw-semibold">Pilih Berkas</span></div>
                                    <span class="badge bg-white text-secondary border px-2 py-1 fw-normal shadow-sm" style="font-size: 10px;">JPG, PNG, WEBP</span>
                                </div>

                                <div id="sleepDropZonePreview" class="d-none py-1" style="position: relative; z-index: 10;">
                                    <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                                        <div class="position-relative">
                                            <img id="sleepImagePreview" src="" alt="Preview" class="rounded-3 shadow-sm border object-fit-cover" style="max-height: 75px; max-width: 100px;">
                                        </div>
                                        <div class="text-start">
                                            <div class="fw-bold text-dark mb-0" id="sleepPreviewFileName" style="font-size: 12px; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">-</div>
                                            <div class="text-muted fs-8 mb-1" id="sleepPreviewFileSize">-</div>
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0" id="btnRemoveSleepEvidence" style="font-size: 11px;">
                                                <i class="fa-solid fa-trash me-1"></i> Ganti
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div id="sleepEvidenceCurrent" class="mt-1 d-none">
                                <small class="text-success fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>Sudah ada gambar eviden terunggah.</small>
                            </div>
                        </div>

                        <div class="col-md-6 d-flex flex-column">
                            <label for="sleep_catatan" class="form-label">Catatan / Tindak Lanjut <span class="text-muted">(Opsional)</span></label>
                            <textarea name="catatan" id="sleep_catatan" class="form-control flex-grow-1" rows="4" placeholder="Catatan kondisi driver atau instruksi istirahat tambahan..." style="min-height: 112px;"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top p-3">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Data Jam Tidur -->
<div class="modal fade" id="sleepDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header text-white border-0 py-3 px-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                <div>
                    <h5 class="modal-title fw-bold text-white mb-0">
                        <i class="fa-solid fa-bed me-2"></i>Detail Jam Tidur Driver
                    </h5>
                    <small class="text-white-50" id="detail_subtitle">-</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 rounded-4 bg-light border mb-4">
                    <div>
                        <small class="text-muted text-uppercase fw-bold d-block mb-1">Waktu &amp; Durasi Tidur</small>
                        <div class="d-flex align-items-baseline gap-2 flex-wrap">
                            <span class="fw-bold fs-4" id="detail_durasi">-</span>
                            <span class="text-muted">&bull;</span>
                            <span class="fw-bold" id="detail_waktu">-</span>
                        </div>
                    </div>
                    <div class="text-md-end">
                        <small class="text-muted text-uppercase fw-bold d-block mb-1">Status Kelaikan</small>
                        <span class="badge rounded-pill px-3 py-2" id="detail_status_badge">-</span>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 border bg-white h-100">
                            <small class="text-muted text-uppercase fw-bold d-block mb-2">Informasi Driver</small>
                            <div class="mb-2">
                                <small class="text-muted d-block">Nama Driver</small>
                                <span class="fw-bold text-dark" id="detail_nama">-</span>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block">NIK / Mine Permit ID</small>
                                <span class="fw-semibold text-primary font-monospace" id="detail_nik">-</span>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block">Perusahaan</small>
                                <span class="fw-semibold text-dark" id="detail_perusahaan">-</span>
                            </div>
                            <div id="detail_dept_wrap" class="mb-2 d-none">
                                <small class="text-muted d-block">Departemen</small>
                                <span class="fw-semibold text-dark" id="detail_departemen">-</span>
                            </div>
                            <div id="detail_unit_wrap" class="d-none">
                                <small class="text-muted d-block">Nomor Unit</small>
                                <span class="fw-semibold text-dark" id="detail_unit">-</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 border bg-white h-100">
                            <small class="text-muted text-uppercase fw-bold d-block mb-2">Jadwal &amp; Sumber Data</small>
                            <div class="mb-2">
                                <small class="text-muted d-block">Tanggal</small>
                                <span class="fw-semibold text-dark" id="detail_tanggal">-</span>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block">Sumber Pembacaan</small>
                                <span class="fw-semibold text-dark" id="detail_sumber">-</span>
                            </div>
                            <div>
                                <small class="text-muted d-block">Dicatat Oleh</small>
                                <span class="fw-semibold text-dark" id="detail_dicatat">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-3 border bg-white mb-3">
                    <small class="text-muted text-uppercase fw-bold d-block mb-1">Catatan / Tindak Lanjut</small>
                    <div class="text-dark" id="detail_catatan">-</div>
                </div>

                <div id="detail_evidence_wrap" class="p-3 rounded-3 border bg-white d-none">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-muted text-uppercase fw-bold">Eviden Screenshot</small>
                        <a id="detail_evidence_link" href="#" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill">
                            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>Buka Ukuran Penuh
                        </a>
                    </div>
                    <div class="text-center bg-light rounded-3 p-2 border">
                        <img id="detail_evidence_img" src="" alt="Eviden Screenshot" class="img-fluid rounded-2" style="max-height: 260px; object-fit: contain;">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top px-4 py-3">
                <?php if ($canEdit('sleeptime')): ?>
                <button type="button" class="btn btn-outline-primary rounded-pill px-4 fw-semibold" id="detail_btn_edit">
                    <i class="fa-solid fa-pen me-1"></i> Edit Data
                </button>
                <?php endif; ?>
                <button type="button" class="btn btn-secondary rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Export Laporan PDF dengan Kop Surat -->
<div class="modal fade" id="exportPdfModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header text-white border-0 py-3 px-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                <div>
                    <h5 class="modal-title fw-bold text-white mb-0">
                        <i class="fa-solid fa-file-pdf me-2"></i>Export Laporan PDF
                    </h5>
                    <small class="text-white-50">Laporan resmi lengkap dengan Kop Surat &amp; Logo Perusahaan</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="index.php" method="GET" target="_blank">
                <input type="hidden" name="url" value="sleeptime/exportPdf">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search); ?>">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Rentang Periode Laporan <span class="text-danger">*</span></label>
                        <select name="range_type" id="pdf_range_type" class="form-select" onchange="togglePdfRangeFields()">
                            <option value="daily">Harian (1 Hari)</option>
                            <option value="weekly">Mingguan (Senin – Minggu)</option>
                            <option value="monthly" selected>Bulanan</option>
                            <option value="quarterly">Triwulan (Q1 – Q4)</option>
                            <option value="semester">Semester (S1 – S2)</option>
                            <option value="yearly">Tahunan (1 Tahun Penuh)</option>
                            <option value="custom">Sesuai Filter Tanggal Aktif</option>
                        </select>
                    </div>

                    <div id="pdf_wrap_date" class="mb-3 d-none">
                        <label class="form-label fw-semibold" id="pdf_lbl_date">Pilih Tanggal</label>
                        <input type="date" name="ref_date" class="form-control" value="<?= date('Y-m-d'); ?>">
                    </div>

                    <div class="row g-3 mb-3" id="pdf_wrap_period_selectors">
                        <div class="col-md-6" id="pdf_wrap_month">
                            <label class="form-label fw-semibold">Bulan</label>
                            <select name="month" class="form-select">
                                <?php
                                $bulanOpts = [
                                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                                ];
                                $curM = (int)date('n');
                                foreach ($bulanOpts as $mNum => $mName): ?>
                                    <option value="<?= $mNum; ?>" <?= $mNum === $curM ? 'selected' : ''; ?>><?= $mName; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 d-none" id="pdf_wrap_quarter">
                            <label class="form-label fw-semibold">Triwulan</label>
                            <select name="quarter" class="form-select">
                                <option value="1">Triwulan I (Jan – Mar)</option>
                                <option value="2">Triwulan II (Apr – Jun)</option>
                                <option value="3">Triwulan III (Jul – Sep)</option>
                                <option value="4" selected>Triwulan IV (Okt – Des)</option>
                            </select>
                        </div>
                        <div class="col-md-6 d-none" id="pdf_wrap_semester">
                            <label class="form-label fw-semibold">Semester</label>
                            <select name="semester" class="form-select">
                                <option value="1">Semester I (Jan – Jun)</option>
                                <option value="2" selected>Semester II (Jul – Des)</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="pdf_wrap_year">
                            <label class="form-label fw-semibold">Tahun</label>
                            <select name="year" class="form-select">
                                <?php $curY = (int)date('Y'); for ($y = $curY; $y >= $curY - 5; $y--): ?>
                                    <option value="<?= $y; ?>"><?= $y; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>

                    <div id="pdf_wrap_custom" class="row g-2 mb-3 d-none">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Dari Tanggal</label>
                            <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($startDate); ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Sampai Tanggal</label>
                            <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($endDate); ?>">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-semibold">Filter Status Kelaikan</label>
                        <select name="status" class="form-select">
                            <option value="all" <?= $statusFilter === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                            <option value="no_rest" <?= $statusFilter === 'no_rest' ? 'selected' : ''; ?>>Tanpa Istirahat Siang &amp; Malam</option>
                            <option value="FIT" <?= $statusFilter === 'FIT' ? 'selected' : ''; ?>>FIT (&ge; 6 Jam)</option>
                            <option value="PERLU PANTAUAN" <?= $statusFilter === 'PERLU PANTAUAN' ? 'selected' : ''; ?>>PERLU PANTAUAN (5.0 – 5.9 Jam)</option>
                            <option value="UNFIT" <?= $statusFilter === 'UNFIT' ? 'selected' : ''; ?>>UNFIT (&lt; 5.0 Jam)</option>
                            <option value="ISTIRAHAT SIANG" <?= $statusFilter === 'ISTIRAHAT SIANG' ? 'selected' : ''; ?>>ISTIRAHAT SIANG</option>
                            <option value="ISTIRAHAT MALAM" <?= $statusFilter === 'ISTIRAHAT MALAM' ? 'selected' : ''; ?>>ISTIRAHAT MALAM</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top px-4 py-3">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold shadow-sm" onclick="bootstrap.Modal.getInstance(document.getElementById('exportPdfModal'))?.hide()">
                        <i class="fa-solid fa-file-pdf me-1"></i> Buat Laporan PDF
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function copyFieldText(inputId, btn) {
    const el = document.getElementById(inputId);
    if (!el) return;
    navigator.clipboard?.writeText(el.value);
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-check me-1"></i> Tersalin';
    setTimeout(() => { btn.innerHTML = orig; }, 1500);
}

const memberLookup = <?= json_encode(array_reduce($activeMembers, function($acc, $m) {
    $acc[strtolower(trim($m['nik']))] = [
        'nik'        => $m['nik'] ?? '',
        'nama'       => $m['nama_lengkap'] ?? '',
        'perusahaan' => $m['perusahaan'] ?? '',
        'departemen' => $m['departemen'] ?? '',
    ];
    return $acc;
}, [])); ?>;

function fillMemberFieldsByNik(nikRaw) {
    const key = (nikRaw || '').trim().toLowerCase();
    if (memberLookup[key]) {
        document.getElementById('sleep_nik').value = memberLookup[key].nik;
        document.getElementById('sleep_nama').value = memberLookup[key].nama;
        document.getElementById('sleep_perusahaan').value = memberLookup[key].perusahaan;
        document.getElementById('sleep_departemen').value = memberLookup[key].departemen;
    } else {
        document.getElementById('sleep_nama').value = '';
        document.getElementById('sleep_perusahaan').value = '';
        document.getElementById('sleep_departemen').value = '';
    }
}

function updateSleepPreview() {
    const startVal = document.getElementById('sleep_start').value;
    const endVal   = document.getElementById('sleep_end').value;
    const preview  = document.getElementById('sleepPreviewText');
    if (!startVal || !endVal || !preview) return;

    const [sh, sm] = startVal.split(':').map(Number);
    const [eh, em] = endVal.split(':').map(Number);
    let startMins = (sh * 60) + sm;
    let endMins   = (eh * 60) + em;
    if (endMins <= startMins) endMins += 24 * 60;

    // Samakan pembulatan 2 desimal dengan SleepRecord::calculateSleepDuration() di PHP
    const exactHours = Math.round(((endMins - startMins) / 60) * 100) / 100;
    const roundedOne = exactHours.toFixed(1);
    const displayHours = (exactHours < 6.0 && roundedOne === '6.0') ? exactHours.toFixed(2) : roundedOne;

    const isDaytimeNap = exactHours > 0 && exactHours < 2.5 && eh >= sh && sh >= 11 && sh <= 14 && eh >= 11 && eh <= 15;
    if (isDaytimeNap) {
        preview.className = 'fw-bold text-info';
        preview.textContent = displayHours + ' Jam (ISTIRAHAT SIANG)';
    } else if (exactHours >= 6.0) {
        preview.className = 'fw-bold text-success';
        preview.textContent = displayHours + ' Jam (FIT)';
    } else if (exactHours >= 5.0) {
        preview.className = 'fw-bold text-warning';
        preview.textContent = displayHours + ' Jam (PERLU PANTAUAN)';
    } else {
        preview.className = 'fw-bold text-danger';
        preview.textContent = displayHours + ' Jam (UNFIT)';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const nikInput = document.getElementById('sleep_nik');
    if (nikInput) {
        nikInput.addEventListener('input', function() {
            fillMemberFieldsByNik(this.value);
        });
    }
    ['input', 'change'].forEach(evt => {
        document.getElementById('sleep_start')?.addEventListener(evt, updateSleepPreview);
        document.getElementById('sleep_end')?.addEventListener(evt, updateSleepPreview);
    });
    updateSleepPreview();
    initSleepEvidenceDropZone();
});

function resetSleepEvidencePreview() {
    const fileInput = document.getElementById('sleep_evidence');
    const defaultState = document.getElementById('sleepDropZoneDefault');
    const previewState = document.getElementById('sleepDropZonePreview');
    const imagePreview = document.getElementById('sleepImagePreview');
    if (fileInput) fileInput.value = '';
    if (imagePreview) imagePreview.src = '';
    if (defaultState) defaultState.classList.remove('d-none');
    if (previewState) previewState.classList.add('d-none');
}

function initSleepEvidenceDropZone() {
    const dropZone = document.getElementById('sleepDropZone');
    const fileInput = document.getElementById('sleep_evidence');
    const defaultState = document.getElementById('sleepDropZoneDefault');
    const previewState = document.getElementById('sleepDropZonePreview');
    const imagePreview = document.getElementById('sleepImagePreview');
    const previewFileName = document.getElementById('sleepPreviewFileName');
    const previewFileSize = document.getElementById('sleepPreviewFileSize');
    const btnRemove = document.getElementById('btnRemoveSleepEvidence');
    if (!dropZone || !fileInput) return;

    ['dragenter', 'dragover'].forEach(eventName => {
        dropZone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropZone.style.background = '#eff6ff';
            dropZone.style.borderColor = '#2563eb';
            dropZone.style.transform = 'scale(1.01)';
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropZone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropZone.style.background = '#f8fafc';
            dropZone.style.borderColor = '#cbd5e1';
            dropZone.style.transform = 'scale(1)';
        }, false);
    });

    dropZone.addEventListener('drop', (e) => {
        const files = e.dataTransfer?.files;
        if (files && files.length > 0) {
            fileInput.files = files;
            handleSleepEvidenceFile(files[0]);
        }
    });

    fileInput.addEventListener('change', () => {
        if (fileInput.files && fileInput.files[0]) {
            handleSleepEvidenceFile(fileInput.files[0]);
        }
    });

    function handleSleepEvidenceFile(file) {
        if (!file.type.startsWith('image/')) {
            alert('Silakan pilih berkas gambar (JPG, PNG, WEBP).');
            return;
        }
        const rawSizeMB = (file.size / (1024 * 1024)).toFixed(2);
        previewFileName.textContent = file.name;
        previewFileSize.textContent = rawSizeMB + ' MB (Mengompres...)';
        defaultState.classList.add('d-none');
        previewState.classList.remove('d-none');

        const img = new Image();
        const reader = new FileReader();
        reader.onload = function(e) {
            img.onload = function() {
                const canvas = document.createElement('canvas');
                const ctx = canvas.getContext('2d');
                let width = img.width;
                let height = img.height;
                const maxDim = 1600;
                if (width > maxDim || height > maxDim) {
                    if (width > height) {
                        height = Math.round((height * maxDim) / width);
                        width = maxDim;
                    } else {
                        width = Math.round((width * maxDim) / height);
                        height = maxDim;
                    }
                }
                canvas.width = width;
                canvas.height = height;
                ctx.drawImage(img, 0, 0, width, height);
                canvas.toBlob(function(blob) {
                    if (blob) {
                        const newFileName = file.name.replace(/\.[^/.]+$/, '') + '.jpg';
                        const compressedFile = new File([blob], newFileName, {
                            type: 'image/jpeg',
                            lastModified: Date.now()
                        });
                        try {
                            const dt = new DataTransfer();
                            dt.items.add(compressedFile);
                            fileInput.files = dt.files;
                        } catch (err) {}
                        const compSizeMB = (compressedFile.size / (1024 * 1024)).toFixed(2);
                        imagePreview.src = URL.createObjectURL(compressedFile);
                        previewFileSize.innerHTML = `<span class="text-success fw-bold">${compSizeMB} MB</span> <span class="badge bg-success-subtle text-success ms-1">Terkompresi Ringan</span>`;
                    }
                }, 'image/jpeg', 0.75);
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    if (btnRemove) {
        btnRemove.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            resetSleepEvidencePreview();
        });
    }
}

function openCreateSleepModal() {
    document.getElementById('sleepModalTitle').innerHTML = '<i class="fa-solid fa-bed me-2"></i>Catat Jam Tidur Driver';
    document.getElementById('sleepRecordForm').action = 'index.php?url=sleeptime/store';
    document.getElementById('sleep_tanggal').value = '<?= date('Y-m-d'); ?>';
    document.getElementById('sleep_nik').value = '';
    document.getElementById('sleep_nama').value = '';
    document.getElementById('sleep_unit').value = '';
    document.getElementById('sleep_perusahaan').value = '';
    document.getElementById('sleep_departemen').value = '';
    document.getElementById('sleep_start').value = '22:00';
    document.getElementById('sleep_end').value = '03:00';
    document.getElementById('sleep_catatan').value = '';
    resetSleepEvidencePreview();
    if (document.getElementById('sleepEvidenceCurrent')) document.getElementById('sleepEvidenceCurrent').classList.add('d-none');
    document.getElementById('sleepRecordForm').dataset.hasExistingEvidence = '0';
    updateSleepPreview();
    new bootstrap.Modal(document.getElementById('sleepRecordModal')).show();
}

function openEditSleepModal(data) {
    document.getElementById('sleepModalTitle').innerHTML = '<i class="fa-solid fa-pen me-2"></i>Edit Jam Tidur Driver';
    document.getElementById('sleepRecordForm').action = 'index.php?url=sleeptime/update/' + data.id;
    document.getElementById('sleep_tanggal').value = data.tanggal || '<?= date('Y-m-d'); ?>';
    document.getElementById('sleep_nik').value = data.nik || '';
    document.getElementById('sleep_nama').value = data.nama_driver || '';
    document.getElementById('sleep_unit').value = data.no_unit || '';
    document.getElementById('sleep_perusahaan').value = data.perusahaan || '';
    document.getElementById('sleep_departemen').value = data.departemen || '';
    document.getElementById('sleep_start').value = (data.jam_mulai_tidur || '22:00').substring(0, 5);
    document.getElementById('sleep_end').value = (data.jam_bangun || '03:00').substring(0, 5);
    document.getElementById('sleep_catatan').value = data.catatan || '';
    resetSleepEvidencePreview();
    const evBox = document.getElementById('sleepEvidenceCurrent');
    if (evBox) evBox.classList.toggle('d-none', !data.evidence_path);
    document.getElementById('sleepRecordForm').dataset.hasExistingEvidence = data.evidence_path ? '1' : '0';
    updateSleepPreview();
    new bootstrap.Modal(document.getElementById('sleepRecordModal')).show();
}

document.getElementById('sleepRecordForm')?.addEventListener('submit', function(e) {
    const fileInput = document.getElementById('sleep_evidence');
    const hasExisting = this.dataset.hasExistingEvidence === '1';
    if (!hasExisting && (!fileInput || !fileInput.files || fileInput.files.length === 0)) {
        e.preventDefault();
        const dz = document.getElementById('sleepDropZone');
        if (dz) {
            dz.style.borderColor = '#dc2626';
            dz.style.background = '#fef2f2';
        }
        alert('Eviden Screenshot Aplikasi Jam Tidur HP wajib dilampirkan.');
    }
});

function openDetailSleepModal(data) {
    const dur = parseFloat(data.durasi_tidur || 0);
    const st = data.status_fit || '-';
    const isRest = st === 'ISTIRAHAT SIANG' || st === 'ISTIRAHAT MALAM';

    let badgeCls = 'bg-success-subtle text-success border border-success-subtle';
    let textCls = 'text-success';
    if (isRest) {
        badgeCls = 'bg-info-subtle text-info-emphasis border border-info-subtle';
        textCls = 'text-info-emphasis';
    } else if (st === 'PERLU PANTAUAN') {
        badgeCls = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
        textCls = 'text-warning';
    } else if (st === 'UNFIT') {
        badgeCls = 'bg-danger-subtle text-danger border border-danger-subtle';
        textCls = 'text-danger';
    }

    document.getElementById('detail_subtitle').textContent = (data.nama_driver || '-') + ' • ' + (data.tanggal_formatted || data.tanggal || '-');
    const durEl = document.getElementById('detail_durasi');
    durEl.className = 'fw-bold fs-4 ' + textCls;
    durEl.textContent = dur.toFixed(1) + ' Jam';

    const waktuEl = document.getElementById('detail_waktu');
    waktuEl.className = 'fw-bold ' + textCls;
    waktuEl.textContent = (data.jam_mulai_tidur || '').substring(0, 5) + ' → ' + (data.jam_bangun || '').substring(0, 5);

    const statusBadge = document.getElementById('detail_status_badge');
    statusBadge.className = 'badge rounded-pill px-3 py-2 ' + badgeCls;
    statusBadge.textContent = st;

    document.getElementById('detail_nama').textContent = data.nama_driver || '-';
    document.getElementById('detail_nik').textContent = data.nik || '-';
    document.getElementById('detail_perusahaan').textContent = data.perusahaan || '-';

    const deptWrap = document.getElementById('detail_dept_wrap');
    if (data.departemen) {
        deptWrap.classList.remove('d-none');
        document.getElementById('detail_departemen').textContent = data.departemen;
    } else {
        deptWrap.classList.add('d-none');
    }

    const unitWrap = document.getElementById('detail_unit_wrap');
    if (data.no_unit) {
        unitWrap.classList.remove('d-none');
        document.getElementById('detail_unit').textContent = data.no_unit;
    } else {
        unitWrap.classList.add('d-none');
    }

    document.getElementById('detail_tanggal').textContent = data.tanggal_formatted || data.tanggal || '-';
    document.getElementById('detail_sumber').textContent = data.sumber || 'Manual';
    document.getElementById('detail_dicatat').textContent = data.dicatat_oleh || '-';
    document.getElementById('detail_catatan').textContent = data.catatan ? data.catatan : 'Tidak ada catatan tambahan.';

    const evWrap = document.getElementById('detail_evidence_wrap');
    if (data.evidence_url) {
        evWrap.classList.remove('d-none');
        document.getElementById('detail_evidence_img').src = data.evidence_url;
        document.getElementById('detail_evidence_link').href = data.evidence_url;
    } else {
        evWrap.classList.add('d-none');
        document.getElementById('detail_evidence_img').src = '';
    }

    const editBtn = document.getElementById('detail_btn_edit');
    const detailModalEl = document.getElementById('sleepDetailModal');
    const detailModal = bootstrap.Modal.getOrCreateInstance(detailModalEl);
    if (editBtn) {
        editBtn.onclick = function() {
            detailModal.hide();
            openEditSleepModal(data);
        };
    }

    detailModal.show();
}

function togglePdfRangeFields() {
    const rt = document.getElementById('pdf_range_type')?.value || 'monthly';
    const wDate = document.getElementById('pdf_wrap_date');
    const lblDate = document.getElementById('pdf_lbl_date');
    const wPeriod = document.getElementById('pdf_wrap_period_selectors');
    const wMonth = document.getElementById('pdf_wrap_month');
    const wQuarter = document.getElementById('pdf_wrap_quarter');
    const wSemester = document.getElementById('pdf_wrap_semester');
    const wYear = document.getElementById('pdf_wrap_year');
    const wCustom = document.getElementById('pdf_wrap_custom');

    wDate.classList.add('d-none');
    wPeriod.classList.add('d-none');
    wMonth.classList.add('d-none');
    wQuarter.classList.add('d-none');
    wSemester.classList.add('d-none');
    wCustom.classList.add('d-none');
    wYear.className = 'col-md-6';

    if (rt === 'daily' || rt === 'weekly') {
        wDate.classList.remove('d-none');
        lblDate.textContent = rt === 'daily' ? 'Pilih Tanggal Laporan' : 'Pilih Tanggal dalam Minggu Tersebut';
    } else if (rt === 'monthly') {
        wPeriod.classList.remove('d-none');
        wMonth.classList.remove('d-none');
    } else if (rt === 'quarterly') {
        wPeriod.classList.remove('d-none');
        wQuarter.classList.remove('d-none');
    } else if (rt === 'semester') {
        wPeriod.classList.remove('d-none');
        wSemester.classList.remove('d-none');
    } else if (rt === 'yearly') {
        wPeriod.classList.remove('d-none');
        wYear.className = 'col-12';
    } else if (rt === 'custom') {
        wCustom.classList.remove('d-none');
    }
}
</script>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>
