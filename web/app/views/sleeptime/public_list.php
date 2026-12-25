<?php
/**
 * @var array $summary
 * @var array $records
 * @var string $startDate
 * @var string $endDate
 * @var string $statusFilter
 * @var string $search
 * @var int $page
 * @var int $totalPages
 * @var int $totalRows
 */
require_once __DIR__ . '/../layouts/public_header.php';
$logoPath = $_SESSION['app_settings']['logo_path'] ?? '';
$companyLong = $_SESSION['app_settings']['company_name_long'] ?? 'BMC Project';
?>

<style>
    .public-content {
        max-width: 1600px !important;
        padding: 20px 28px !important;
    }
    .sleep-mobile-label {
        display: none;
    }
    @media (max-width: 768px) {
        .public-content {
            padding: 16px !important;
        }
    }
    @media (max-width: 575.98px) {
        .public-content {
            padding: 12px !important;
        }
        .sleeptime-table thead {
            display: none;
        }
        .sleeptime-table tbody,
        .sleeptime-table tr {
            display: block;
            width: 100%;
        }
        .sleeptime-table tr {
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 14px;
        }
        .sleeptime-table tr:last-child {
            border-bottom: 0;
        }
        .sleeptime-table td {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            padding: 4px 0 !important;
            border: 0 !important;
            text-align: right;
        }
        .sleep-mobile-label {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            text-align: left;
            flex-shrink: 0;
        }
        .sleeptime-status-badges {
            justify-content: flex-end !important;
        }
    }
</style>

<div class="sleeptime-public-fluid">
    <!-- Banner Header Kompak -->
    <div class="text-white rounded-4 p-3 p-md-4 mb-3 shadow-sm" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <?php if (!empty($logoPath)): ?>
                <img src="<?= htmlspecialchars($logoPath); ?>" alt="Logo Perusahaan" style="max-height: 44px; width: auto; background: rgba(255,255,255,0.95); padding: 5px; border-radius: 10px;">
            <?php else: ?>
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: rgba(255,255,255,0.14);">
                    <i class="fa-solid fa-bed fs-4 text-white"></i>
                </div>
            <?php endif; ?>
            <div>
                <div class="text-white-50 text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: 0.7px;">
                    <?= htmlspecialchars($companyLong); ?>
                </div>
                <h1 class="fw-bold mb-1 text-white" style="font-size: 22px;">
                    <i class="fa-solid fa-bed me-2"></i>Monitoring Jam Tidur Driver
                </h1>
                <p class="text-white-50 mb-0" style="font-size: 13px;">
                    Pemantauan kesiapan kerja (Fatigue Check) &amp; durasi istirahat driver sebelum mengoperasikan unit
                </p>
            </div>
        </div>
    </div>

    <!-- 4 Kartu Ringkasan KPI -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Total Pemeriksaan</div>
                        <div class="fw-bold text-dark mt-1" style="font-size: 24px;"><?= (int)($summary['total_cek'] ?? 0); ?></div>
                        <small class="text-muted">Rata-rata <?= number_format((float)($summary['avg_durasi'] ?? 0), 1); ?> Jam</small>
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
                        <div class="fw-bold text-success mt-1" style="font-size: 24px;"><?= (int)($summary['total_fit'] ?? 0); ?></div>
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
                        <div class="fw-bold text-warning mt-1" style="font-size: 24px;"><?= (int)($summary['total_pantauan'] ?? 0); ?></div>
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
                        <div class="fw-bold text-danger mt-1" style="font-size: 24px;"><?= (int)($summary['total_unfit'] ?? 0); ?></div>
                        <small class="text-muted">Dilarang operasi / istirahat</small>
                    </div>
                    <span class="badge bg-danger-subtle text-danger rounded-circle p-2"><i class="fa-solid fa-ban fs-5"></i></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="card border-0 shadow-sm rounded-4 mb-3 p-3 p-md-4">
        <form method="GET" action="index.php" class="row g-2 g-md-3 align-items-end">
            <input type="hidden" name="url" value="sleeptime/publicList">
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($startDate); ?>">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($endDate); ?>">
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <label class="form-label">Status Kelaikan</label>
                <select name="status" class="form-select">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                    <option value="FIT" <?= $statusFilter === 'FIT' ? 'selected' : ''; ?>>FIT (&#8805; 6 Jam)</option>
                    <option value="PERLU PANTAUAN" <?= $statusFilter === 'PERLU PANTAUAN' ? 'selected' : ''; ?>>PERLU PANTAUAN (5.0 - 5.9 Jam)</option>
                    <option value="UNFIT" <?= $statusFilter === 'UNFIT' ? 'selected' : ''; ?>>UNFIT (&lt; 5 Jam)</option>
                </select>
            </div>
            <div class="col-12 col-md-8 col-xl-3">
                <label class="form-label">Cari Driver / NIK / Unit</label>
                <input type="text" name="search" class="form-control" value="<?= htmlspecialchars($search); ?>" placeholder="Nama, NIK, atau no unit...">
            </div>
            <div class="col-12 col-md-4 col-xl-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-magnifying-glass me-1"></i> Filter</button>
                <a href="index.php?url=sleeptime/publicList" class="btn btn-secondary" title="Reset Filter"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- Tabel Monitoring Read-Only -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sleeptime-table">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">NO</th>
                        <th>TANGGAL</th>
                        <th>DRIVER &amp; NIK</th>
                        <th>UNIT / PERUSAHAAN</th>
                        <th>WAKTU TIDUR</th>
                        <th>DURASI</th>
                        <th class="pe-4">STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-bed fa-2x mb-2 d-block opacity-50"></i>
                                Belum ada data monitoring jam tidur driver.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($records as $idx => $r):
                            $rowNum = (($page - 1) * 15) + $idx + 1;
                            $dur = (float)$r['durasi_tidur'];
                            $st  = $r['status_fit'];
                            $badgeClass = 'bg-success-subtle text-success border border-success-subtle';
                            if ($st === 'PERLU PANTAUAN') {
                                $badgeClass = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                            } elseif ($st === 'UNFIT') {
                                $badgeClass = 'bg-danger-subtle text-danger border border-danger-subtle';
                            }
                            $sumberVal = $r['sumber'] ?? 'Manual';
                        ?>
                        <tr>
                            <td class="ps-4 text-muted">
                                <span class="sleep-mobile-label">No</span>
                                <span><?= $rowNum; ?></span>
                            </td>
                            <td>
                                <span class="sleep-mobile-label">Tanggal</span>
                                <div>
                                    <div class="fw-semibold text-dark"><?= date('d M Y', strtotime($r['tanggal'])); ?></div>
                                </div>
                            </td>
                            <td>
                                <span class="sleep-mobile-label">Driver &amp; NIK</span>
                                <div>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($r['nama_driver']); ?></div>
                                    <small class="text-primary font-monospace"><?= htmlspecialchars($r['nik']); ?></small>
                                </div>
                            </td>
                            <td>
                                <span class="sleep-mobile-label">Unit / PT</span>
                                <div>
                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($r['no_unit'] ?: '-'); ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($r['perusahaan'] ?: '-'); ?></small>
                                </div>
                            </td>
                            <td>
                                <span class="sleep-mobile-label">Waktu Tidur</span>
                                <span class="badge bg-light text-dark border fw-semibold">
                                    <?= substr((string)$r['jam_mulai_tidur'], 0, 5); ?> &rarr; <?= substr((string)$r['jam_bangun'], 0, 5); ?>
                                </span>
                            </td>
                            <td>
                                <span class="sleep-mobile-label">Durasi</span>
                                <span class="fw-bold <?= in_array($st, ['ISTIRAHAT SIANG', 'ISTIRAHAT MALAM'], true) ? 'text-info-emphasis' : ($st === 'FIT' ? 'text-success' : ($st === 'PERLU PANTAUAN' ? 'text-warning' : 'text-danger')); ?>">
                                    <?= number_format($dur, 1); ?> Jam
                                </span>
                            </td>
                            <td class="pe-4">
                                <span class="sleep-mobile-label">Status</span>
                                <div>
                                    <span class="badge rounded-pill px-3 py-1 <?= $badgeClass; ?>"><?= htmlspecialchars($st); ?></span>
                                    <div class="mt-1 d-flex flex-wrap gap-1 sleeptime-status-badges">
                                        <span class="badge <?= stripos($sumberVal, 'Manual') === false ? 'bg-info-subtle text-info-emphasis border border-info-subtle' : 'bg-light text-secondary border'; ?>" style="font-size: 10px;">
                                            <i class="fa-solid <?= stripos($sumberVal, 'Manual') === false ? 'fa-heart-pulse' : 'fa-keyboard'; ?> me-1"></i><?= htmlspecialchars($sumberVal); ?>
                                        </span>
                                        <?php if (!empty($r['evidence_path'])):
                                            require_once __DIR__ . '/../../services/StorageService.php';
                                            $evPubUrl = StorageService::getDisplayUrl($r['evidence_path']);
                                        ?>
                                            <a href="<?= htmlspecialchars($evPubUrl); ?>" target="_blank" class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none" style="font-size: 10px;">
                                                <i class="fa-regular fa-image me-1"></i>Eviden
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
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
                    <a href="index.php?url=sleeptime/publicList&page=<?= $p; ?>&start_date=<?= urlencode($startDate); ?>&end_date=<?= urlencode($endDate); ?>&status=<?= urlencode($statusFilter); ?>&search=<?= urlencode($search); ?>"
                       class="btn <?= $p === $page ? 'btn-primary' : 'btn-outline-secondary'; ?>"><?= $p; ?></a>
                <?php endfor; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/public_footer.php'; ?>
