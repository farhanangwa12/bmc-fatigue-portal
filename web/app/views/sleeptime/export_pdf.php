<?php
require_once __DIR__ . '/../../services/StorageService.php';

$company_name  = $_SESSION['app_settings']['company_name_long'] ?? 'BMC Project';
$company_short = $_SESSION['app_settings']['company_name_short'] ?? 'BMC';
$app_name      = $_SESSION['app_settings']['app_name_long'] ?? 'Occupational Health & Safety Portal';
$logo_path     = $_SESSION['app_settings']['logo_path'] ?? '';
$logo_url      = !empty($logo_path) ? StorageService::getDisplayUrl($logo_path) : '';

$records      = $records ?? [];
$stats        = $stats ?? ['total' => 0, 'fit' => 0, 'pantauan' => 0, 'unfit' => 0, 'istirahat' => 0, 'avg_dur' => 0];
$periodLabel  = $periodLabel ?? 'Semua Periode';
$statusFilter = $statusFilter ?? 'all';
$startDate    = $startDate ?? '';
$endDate      = $endDate ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Jam Tidur Driver - <?= htmlspecialchars($periodLabel); ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if ($logo_url): ?>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars($logo_url); ?>">
    <?php endif; ?>

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            margin: 0;
            padding: 0;
            font-size: 8.5pt;
            line-height: 1.35;
        }
        .print-container {
            width: 100%;
            max-width: 297mm;
            margin: 15px auto;
            background: #ffffff;
            padding: 12mm 15mm;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border-radius: 6px;
        }
        .print-layout-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
            margin: 0;
            padding: 0;
        }
        .print-layout-table thead {
            display: table-header-group;
        }
        .print-layout-table tbody {
            display: table-row-group;
        }
        .print-layout-table > thead > tr > td,
        .print-layout-table > tbody > tr > td {
            border: none;
            padding: 0;
            margin: 0;
            vertical-align: top;
        }
        .kop-surat {
            border-bottom: 3px double #0f172a;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .kop-logo {
            max-height: 54px;
            max-width: 150px;
            object-fit: contain;
        }
        .kop-company {
            font-size: 15pt;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.4px;
            margin-bottom: 2px;
        }
        .kop-sub {
            font-size: 9.5pt;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 1px;
        }
        .kop-address {
            font-size: 7.8pt;
            color: #475569;
        }
        .doc-title-bar {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 12px;
            margin-bottom: 12px;
        }
        .doc-title {
            font-size: 11.5pt;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .table-data {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
            margin-bottom: 16px;
        }
        .table-data th {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 7pt;
            padding: 6px 6px;
            border: 1px solid #334155;
            text-align: center;
            vertical-align: middle;
        }
        .table-data td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            vertical-align: middle;
        }
        .table-data tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .status-pill {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 7pt;
            font-weight: 700;
            text-transform: uppercase;
            border: 1px solid transparent;
        }
        .ttd-box {
            height: 55px;
            margin: 6px auto 4px;
            border-bottom: 1px solid #94a3b8;
            width: 75%;
        }
        .ttd-name {
            font-weight: 700;
            font-size: 8.5pt;
            color: #0f172a;
        }
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        @media print {
            body {
                background: #ffffff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            .print-container {
                max-width: 100%;
                width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>

    <!-- Toolbar Aksi Atas (Tidak ikut tercetak) -->
    <div class="no-print bg-white border-bottom shadow-sm sticky-top py-2 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="index.php?url=sleeptime/index" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali
            </a>
            <span class="fw-bold text-dark small">
                Pratinjau Laporan PDF &bull; <?= htmlspecialchars($periodLabel); ?> (<?= (int)$stats['total']; ?> data)
            </span>
        </div>
        <div class="d-flex gap-2">
            <button type="button" onclick="window.print()" class="btn btn-danger btn-sm rounded-pill px-4 fw-semibold shadow-sm">
                <i class="fa-solid fa-file-pdf me-1"></i> Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <div class="print-container">
        <table class="print-layout-table">
            <thead>
                <tr>
                    <td>
                        <!-- KOP SURAT RESMI PERUSAHAAN -->
                        <div class="kop-surat d-flex justify-content-between align-items-center gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <?php if ($logo_url): ?>
                                    <img src="<?= htmlspecialchars($logo_url); ?>" alt="Logo Perusahaan" class="kop-logo">
                                <?php endif; ?>
                                <div>
                                    <div class="kop-company"><?= htmlspecialchars($company_name); ?></div>
                                    <div class="kop-sub"><?= htmlspecialchars($app_name); ?> &mdash; Departemen Keselamatan &amp; Kesehatan Kerja (OHS)</div>
                                    <div class="kop-address">Dokumen Pemantauan Kelaikan Kerja Driver (Fatigue Management System) &bull; <?= htmlspecialchars($company_short); ?></div>
                                </div>
                            </div>
                            <div class="text-end" style="min-width: 170px;">
                                <div class="fw-bold text-dark" style="font-size: 8.5pt;">FORM-OHS-FTG</div>
                                <div class="text-muted" style="font-size: 7.5pt;">Dicetak: <?= date('d/m/Y H:i'); ?> WITA</div>
                                <div class="text-muted" style="font-size: 7.5pt;">Oleh: <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Admin OHS'); ?></div>
                            </div>
                        </div>
                    </td>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <!-- JUDUL & PERIODE LAPORAN -->
                        <div class="doc-title-bar">
                            <h1 class="doc-title">LAPORAN PEMANTAUAN JAM TIDUR DRIVER (FATIGUE CHECK)</h1>
                            <div class="text-muted" style="font-size: 8pt;">
                                Periode: <strong class="text-dark"><?= htmlspecialchars($periodLabel); ?></strong>
                                <?php if ($statusFilter !== 'all' && $statusFilter !== 'no_rest'): ?>
                                    &nbsp;|&nbsp; Status: <strong class="text-dark"><?= htmlspecialchars($statusFilter); ?></strong>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- TABEL DATA LAPORAN -->
                        <table class="table-data">
                            <thead>
                                <tr>
                                    <th style="width: 4%;">NO</th>
                                    <th style="width: 12%;">TANGGAL</th>
                                    <th style="width: 18%;">DRIVER &amp; NIK</th>
                                    <th style="width: 16%;">PERUSAHAAN</th>
                                    <th style="width: 11%;">WAKTU TIDUR</th>
                                    <th style="width: 8%;">DURASI</th>
                                    <th style="width: 12%;">STATUS KELAIKAN</th>
                                    <th style="width: 19%;">SUMBER &amp; CATATAN</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($records)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">
                                            Tidak ada data jam tidur driver pada periode <?= htmlspecialchars($periodLabel); ?>.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($records as $idx => $r):
                                        $dur = (float)($r['durasi_tidur'] ?? 0);
                                        $st  = $r['status_fit'] ?? '-';
                                        $isRest = in_array($st, ['ISTIRAHAT SIANG', 'ISTIRAHAT MALAM'], true);
                                        $pillStyle = 'background:#dcfce7; color:#166534; border-color:#86efac;';
                                        $txtStyle  = 'color:#15803d;';
                                        if ($isRest) {
                                            $pillStyle = 'background:#e0f2fe; color:#075985; border-color:#7dd3fc;';
                                            $txtStyle  = 'color:#0369a1;';
                                        } elseif ($st === 'PERLU PANTAUAN') {
                                            $pillStyle = 'background:#fef3c7; color:#92400e; border-color:#fcd34d;';
                                            $txtStyle  = 'color:#b45309;';
                                        } elseif ($st === 'UNFIT') {
                                            $pillStyle = 'background:#fee2e2; color:#991b1b; border-color:#fca5a5;';
                                            $txtStyle  = 'color:#dc2626;';
                                        }
                                        $catatan = trim((string)($r['catatan'] ?? ''));
                                        $sumber  = trim((string)($r['sumber'] ?? 'Manual'));
                                    ?>
                                    <tr>
                                        <td class="text-center fw-bold"><?= $idx + 1; ?></td>
                                        <td>
                                            <div class="fw-bold"><?= date('d/m/Y', strtotime($r['tanggal'])); ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?= htmlspecialchars($r['nama_driver']); ?></div>
                                            <div class="text-primary font-monospace" style="font-size: 7.2pt;"><?= htmlspecialchars($r['nik']); ?></div>
                                        </td>
                                        <td><?= htmlspecialchars($r['perusahaan'] ?: '-'); ?></td>
                                        <td class="text-center fw-bold" style="<?= $txtStyle; ?>">
                                            <?= substr((string)$r['jam_mulai_tidur'], 0, 5); ?> &rarr; <?= substr((string)$r['jam_bangun'], 0, 5); ?>
                                        </td>
                                        <td class="text-center fw-bold" style="<?= $txtStyle; ?>">
                                            <?= number_format($dur, 1); ?> Jam
                                        </td>
                                        <td class="text-center">
                                            <span class="status-pill" style="<?= $pillStyle; ?>"><?= htmlspecialchars($st); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($catatan !== ''): ?>
                                                <div class="fw-semibold text-dark"><?= htmlspecialchars($catatan); ?></div>
                                            <?php endif; ?>
                                            <div class="text-muted" style="font-size: 7pt;">
                                                <?= htmlspecialchars($sumber); ?>
                                                <?php if (!empty($r['dicatat_oleh']) && $r['dicatat_oleh'] !== 'Health Connect Sync'): ?>
                                                    &bull; <?= htmlspecialchars($r['dicatat_oleh']); ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <!-- LEMBAR PENGESAHAN DOKUMEN (3 KOLOM TTD) -->
                        <div class="row text-center mt-3" style="font-size: 8pt; page-break-inside: avoid;">
                            <div class="col-4">
                                <div class="text-muted mb-1">Dibuat Oleh:</div>
                                <div class="fw-bold">Safety Officer / Inspector</div>
                                <div class="ttd-box"></div>
                                <div class="ttd-name"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Safety Officer OHS'); ?></div>
                                <div class="text-muted" style="font-size: 7pt;">Dept. OHS &amp; Mining Safety</div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted mb-1">Ditinjau &amp; Diverifikasi:</div>
                                <div class="fw-bold">OHS Department Head</div>
                                <div class="ttd-box"></div>
                                <div class="ttd-name">Head of OHS Dept.</div>
                                <div class="text-muted" style="font-size: 7pt;"><?= htmlspecialchars($company_name); ?></div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted mb-1">Mengetahui &amp; Disetujui:</div>
                                <div class="fw-bold">Kepala Teknik Tambang (KTT)</div>
                                <div class="ttd-box"></div>
                                <div class="ttd-name">Project Manager / KTT</div>
                                <div class="text-muted" style="font-size: 7pt;">Pimpinan Operasi Tambang</div>
                            </div>
                        </div>

                        <div class="mt-3 pt-2 border-top text-center text-muted" style="font-size: 7pt;">
                            Dokumen ini dicetak secara otomatis melalui <?= htmlspecialchars($app_name); ?> &mdash; <?= htmlspecialchars($company_name); ?>.
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

</body>
</html>
