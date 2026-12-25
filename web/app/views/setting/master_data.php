<?php
$cur_tab            = $_GET['tab'] ?? 'perusahaan';
$search             = $search             ?? '';
$companies          = $companies          ?? [];
$departments        = $departments        ?? [];
$sub_departments    = $sub_departments    ?? [];
$active_departments = $active_departments ?? [];
$positions          = $positions          ?? [];
$fatigue_devices    = $fatigue_devices    ?? [];

$tabLabels = [
    'perusahaan'     => 'Perusahaan',
    'departemen'     => 'Departemen',
    'sub_departemen' => 'Sub Departemen',
    'jabatan'        => 'Jabatan',
    'device_fatigue' => 'Device Fatigue',
];
$addLabel = $tabLabels[$cur_tab] ?? ucfirst($cur_tab);

include_once __DIR__ . '/../layouts/header.php';
?>

<div class="content-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title"><i class="fa-solid fa-database me-2 text-primary"></i>Master Data</h1>
        <p class="page-subtitle text-muted mb-0">
            Kelola master data Perusahaan, Departemen, Sub Departemen, dan Jabatan portal K3
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($cur_tab !== 'device_fatigue'): ?>
        <a href="index.php?url=setting/syncFromMembers&tab=<?= urlencode($cur_tab); ?>" 
           class="btn btn-outline-primary rounded-pill fw-semibold shadow-sm btn-icon-expand"
           title="Tarik data unik Perusahaan, Departemen, dan Jabatan dari data Member" aria-label="Sync dari Member">
            <i class="fa-solid fa-rotate"></i><span class="btn-expand-label">Sync dari Member</span>
        </a>
        <button type="button" class="btn btn-primary rounded-pill fw-semibold shadow-sm btn-icon-expand"
                data-bs-toggle="modal" data-bs-target="#modalTambahDataSetting"
                title="Tambah <?= htmlspecialchars($addLabel); ?>" aria-label="Tambah <?= htmlspecialchars($addLabel); ?>">
            <i class="fa-solid fa-plus"></i><span class="btn-expand-label">Tambah <?= htmlspecialchars($addLabel); ?></span>
        </button>
        <?php else: ?>
        <a href="index.php?url=sleeptime/index" class="btn btn-outline-primary rounded-pill fw-semibold shadow-sm btn-icon-expand"
           title="Buka Jam Tidur Driver" aria-label="Buka Jam Tidur Driver">
            <i class="fa-solid fa-bed"></i><span class="btn-expand-label">Jam Tidur Driver</span>
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Alerts -->
<?php if (!empty($message)): ?>
    <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i><?= htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
        <i class="fa-solid fa-circle-xmark me-2"></i><?= htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Tab Navigation Segmented Kompak -->
<div class="mb-4">
    <div class="setting-segmented-nav d-inline-flex flex-wrap align-items-center bg-white rounded-3 border shadow-sm p-1">
        <a href="index.php?url=setting/masterData&tab=perusahaan"
           class="setting-tab-compact <?= $cur_tab === 'perusahaan' ? 'active' : ''; ?>">
            <i class="fa-solid fa-building"></i><span>Perusahaan</span>
        </a>
        <div class="setting-tab-divider"></div>

        <a href="index.php?url=setting/masterData&tab=departemen"
           class="setting-tab-compact <?= $cur_tab === 'departemen' ? 'active' : ''; ?>">
            <i class="fa-solid fa-sitemap"></i><span>Departemen</span>
        </a>
        <div class="setting-tab-divider"></div>

        <a href="index.php?url=setting/masterData&tab=sub_departemen"
           class="setting-tab-compact <?= $cur_tab === 'sub_departemen' ? 'active' : ''; ?>">
            <i class="fa-solid fa-diagram-project"></i><span>Sub Departemen</span>
        </a>
        <div class="setting-tab-divider"></div>

        <a href="index.php?url=setting/masterData&tab=jabatan"
           class="setting-tab-compact <?= $cur_tab === 'jabatan' ? 'active' : ''; ?>">
            <i class="fa-solid fa-user-tie"></i><span>Jabatan</span>
        </a>
        <div class="setting-tab-divider"></div>

        <a href="index.php?url=setting/masterData&tab=device_fatigue"
           class="setting-tab-compact <?= $cur_tab === 'device_fatigue' ? 'active' : ''; ?>">
            <i class="fa-solid fa-mobile-screen-button"></i><span>Device Fatigue</span>
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-body p-4">
        <!-- Filter Search Bar -->
        <form method="GET" action="index.php" class="row g-2 mb-4">
            <input type="hidden" name="url" value="setting/masterData">
            <input type="hidden" name="tab" value="<?= htmlspecialchars($cur_tab); ?>">
            <div class="col-md-5 col-lg-4">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0" 
                           placeholder="Cari nama atau kode..." 
                           value="<?= htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-secondary">Cari</button>
                    <?php if (!empty($search)): ?>
                        <a href="index.php?url=setting/masterData&tab=<?= htmlspecialchars($cur_tab); ?>" class="btn btn-outline-secondary" title="Reset Pencarian">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <?php if ($cur_tab === 'perusahaan'): ?>
            <!-- PERUSAHAAN TABLE -->
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-8 text-uppercase text-muted fw-bold">
                            <th style="width: 60px;" class="ps-3">No</th>
                            <th>Nama Perusahaan</th>
                            <th>Kode Singkatan</th>
                            <th style="width: 120px;">Status</th>
                            <th style="width: 150px;">Tanggal Buat</th>
                            <th style="width: 140px;" class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($companies)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted fs-7">
                                    <i class="fa-solid fa-building-slash d-block fs-3 mb-2 opacity-50"></i>
                                    Belum ada data Perusahaan terdaftar.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($companies as $idx => $c): ?>
                                <tr>
                                    <td class="ps-3 fw-semibold text-muted fs-7"><?= $idx + 1; ?></td>
                                    <td><div class="fw-bold text-slate-900 fs-6"><?= htmlspecialchars($c['nama_perusahaan']); ?></div></td>
                                    <td><span class="badge bg-light text-dark border px-2 py-1 fs-8"><?= htmlspecialchars($c['kode'] ?: '-'); ?></span></td>
                                    <td>
                                        <?php if ($c['status'] === 'aktif'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold fs-8">
                                                <i class="fa-solid fa-circle-check me-1"></i>Aktif
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1 fw-semibold fs-8">
                                                <i class="fa-solid fa-circle-pause me-1"></i>Non-Aktif
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted fs-7"><?= date('d M Y H:i', strtotime($c['created_at'])); ?></td>
                                    <td class="text-end pe-3" onclick="event.stopPropagation();">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary btn-icon-expand btn-icon-expand-sm" title="Edit Perusahaan" aria-label="Edit"
                                                    onclick="editModalCompanySetting(<?= htmlspecialchars(json_encode($c)); ?>)">
                                                <i class="fa-solid fa-pen"></i><span class="btn-expand-label">Edit</span>
                                            </button>
                                            <a href="index.php?url=setting/toggleCompany/<?= $c['id']; ?>" class="btn btn-outline-warning btn-icon-expand btn-icon-expand-sm" title="Toggle Status (Aktif / Non-Aktif)" aria-label="Status">
                                                <i class="fa-solid fa-power-off"></i><span class="btn-expand-label">Status</span>
                                            </a>
                                            <?php if ($canDelete('setting')): ?>
                                            <a href="index.php?url=setting/deleteCompany/<?= $c['id']; ?>" class="btn btn-outline-danger btn-icon-expand btn-icon-expand-sm" title="Hapus Perusahaan" aria-label="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus data perusahaan ini?')">
                                                <i class="fa-solid fa-trash"></i><span class="btn-expand-label">Hapus</span>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($cur_tab === 'departemen'): ?>
            <!-- DEPARTEMEN TABLE -->
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-8 text-uppercase text-muted fw-bold">
                            <th style="width: 60px;" class="ps-3">No</th>
                            <th>Nama Departemen</th>
                            <th>Kode Singkatan</th>
                            <th>Email PIC Departemen</th>
                            <th style="width: 120px;">Status</th>
                            <th style="width: 150px;">Tanggal Buat</th>
                            <th style="width: 140px;" class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($departments)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted fs-7">
                                    <i class="fa-solid fa-folder-open d-block fs-3 mb-2 opacity-50"></i>
                                    Belum ada data Departemen terdaftar.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($departments as $idx => $d): ?>
                                <tr>
                                    <td class="ps-3 fw-semibold text-muted fs-7"><?= $idx + 1; ?></td>
                                    <td><div class="fw-bold text-slate-900 fs-6"><?= htmlspecialchars($d['nama_departemen']); ?></div></td>
                                    <td><span class="badge bg-light text-dark border px-2 py-1 fs-8"><?= htmlspecialchars($d['kode'] ?: '-'); ?></span></td>
                                    <td>
                                        <?php if (!empty($d['email_pic'])): ?>
                                            <span class="text-primary fw-medium fs-7"><i class="fa-regular fa-envelope me-1"></i><?= htmlspecialchars($d['email_pic']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted fs-8 fst-italic">Belum diatur</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($d['status'] === 'aktif'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold fs-8">
                                                <i class="fa-solid fa-circle-check me-1"></i>Aktif
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1 fw-semibold fs-8">
                                                <i class="fa-solid fa-circle-pause me-1"></i>Non-Aktif
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted fs-7"><?= date('d M Y H:i', strtotime($d['created_at'])); ?></td>
                                    <td class="text-end pe-3" onclick="event.stopPropagation();">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary btn-icon-expand btn-icon-expand-sm" title="Edit Departemen" aria-label="Edit"
                                                    onclick="editModalDepartmentSetting(<?= htmlspecialchars(json_encode($d)); ?>)">
                                                <i class="fa-solid fa-pen"></i><span class="btn-expand-label">Edit</span>
                                            </button>
                                            <a href="index.php?url=setting/toggleDepartment/<?= $d['id']; ?>" class="btn btn-outline-warning btn-icon-expand btn-icon-expand-sm" title="Toggle Status (Aktif / Non-Aktif)" aria-label="Status">
                                                <i class="fa-solid fa-power-off"></i><span class="btn-expand-label">Status</span>
                                            </a>
                                            <?php if ($canDelete('setting')): ?>
                                            <a href="index.php?url=setting/deleteDepartment/<?= $d['id']; ?>" class="btn btn-outline-danger btn-icon-expand btn-icon-expand-sm" title="Hapus Departemen" aria-label="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus data departemen ini?')">
                                                <i class="fa-solid fa-trash"></i><span class="btn-expand-label">Hapus</span>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($cur_tab === 'sub_departemen'): ?>
            <!-- SUB DEPARTEMEN TABLE -->
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-8 text-uppercase text-muted fw-bold">
                            <th style="width: 60px;" class="ps-3">No</th>
                            <th>Nama Sub Departemen</th>
                            <th>Departemen Induk</th>
                            <th>Kode Singkatan</th>
                            <th style="width: 120px;">Status</th>
                            <th style="width: 150px;">Tanggal Buat</th>
                            <th style="width: 140px;" class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sub_departments)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted fs-7">
                                    <i class="fa-solid fa-diagram-project d-block fs-3 mb-2 opacity-50"></i>
                                    Belum ada data Sub Departemen terdaftar. Gunakan tombol <strong>Tambah Sub Departemen</strong> di atas untuk membuat.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($sub_departments as $idx => $sd): ?>
                                <tr>
                                    <td class="ps-3 fw-semibold text-muted fs-7"><?= $idx + 1; ?></td>
                                    <td><div class="fw-bold text-slate-900 fs-6"><?= htmlspecialchars($sd['nama_sub_departemen']); ?></div></td>
                                    <td>
                                        <?php if (!empty($sd['nama_departemen'])): ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fs-8">
                                                <?= htmlspecialchars($sd['nama_departemen']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted fs-8">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge bg-light text-dark border px-2 py-1 fs-8"><?= htmlspecialchars($sd['kode'] ?: '-'); ?></span></td>
                                    <td>
                                        <?php if ($sd['status'] === 'aktif'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold fs-8">
                                                <i class="fa-solid fa-circle-check me-1"></i>Aktif
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1 fw-semibold fs-8">
                                                <i class="fa-solid fa-circle-pause me-1"></i>Non-Aktif
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted fs-7"><?= date('d M Y H:i', strtotime($sd['created_at'])); ?></td>
                                    <td class="text-end pe-3" onclick="event.stopPropagation();">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary btn-icon-expand btn-icon-expand-sm" title="Edit Sub Departemen" aria-label="Edit"
                                                    onclick="editModalSubDepartmentSetting(<?= htmlspecialchars(json_encode($sd)); ?>)">
                                                <i class="fa-solid fa-pen"></i><span class="btn-expand-label">Edit</span>
                                            </button>
                                            <a href="index.php?url=setting/toggleSubDepartment/<?= $sd['id']; ?>" class="btn btn-outline-warning btn-icon-expand btn-icon-expand-sm" title="Toggle Status (Aktif / Non-Aktif)" aria-label="Status">
                                                <i class="fa-solid fa-power-off"></i><span class="btn-expand-label">Status</span>
                                            </a>
                                            <?php if ($canDelete('setting')): ?>
                                            <a href="index.php?url=setting/deleteSubDepartment/<?= $sd['id']; ?>" class="btn btn-outline-danger btn-icon-expand btn-icon-expand-sm" title="Hapus Sub Departemen" aria-label="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus data sub departemen ini?')">
                                                <i class="fa-solid fa-trash"></i><span class="btn-expand-label">Hapus</span>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($cur_tab === 'device_fatigue'): ?>
            <!-- DEVICE FATIGUE TABLE -->
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-8 text-uppercase text-muted fw-bold">
                            <th style="width: 60px;" class="ps-3">No</th>
                            <th>Perangkat &amp; Device ID</th>
                            <th class="text-center" style="width: 110px;">Versi</th>
                            <th>Driver &amp; NIK</th>
                            <th>Perusahaan</th>
                            <th>Sinkronisasi Terakhir</th>
                            <th style="width: 120px;">Status</th>
                            <th style="width: 120px;" class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($fatigue_devices)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted fs-7">
                                    <i class="fa-solid fa-mobile-screen-button d-block fs-3 mb-2 opacity-50"></i>
                                    Belum ada perangkat HP driver (BMC Fatigue Sync) yang terhubung. Perangkat otomatis terdaftar saat aplikasi memverifikasi NIK.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($fatigue_devices as $idx => $fd):
                                $fdDetail = $fd;
                                $fdDetail['last_sync_formatted'] = !empty($fd['last_sync_at']) ? date('d M Y H:i', strtotime($fd['last_sync_at'])) : 'Belum pernah sync';
                                $fdDetail['created_formatted'] = !empty($fd['created_at']) ? date('d M Y H:i', strtotime($fd['created_at'])) : '-';
                                $devVer = trim((string)($fd['app_version'] ?? ''));
                            ?>
                                <tr style="cursor: pointer;" onclick="openDetailFatigueDeviceModal(<?= htmlspecialchars(json_encode($fdDetail), ENT_QUOTES, 'UTF-8'); ?>)">
                                    <td class="ps-3 fw-semibold text-muted fs-7"><?= $idx + 1; ?></td>
                                    <td>
                                        <div class="fw-bold text-slate-900 fs-6"><i class="fa-brands fa-android text-success me-1"></i><?= htmlspecialchars($fd['device_name'] ?: 'Perangkat Android'); ?></div>
                                        <small class="text-muted font-monospace">ID: <?= htmlspecialchars($fd['device_id']); ?></small>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <?php if ($devVer !== ''): ?>
                                            <span class="fw-semibold text-dark">v<?= htmlspecialchars($devVer); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($fd['nama_driver'] ?: '-'); ?></div>
                                        <small class="text-primary font-monospace"><?= htmlspecialchars($fd['nik'] ?: '-'); ?></small>
                                    </td>
                                    <td class="text-muted fs-7"><?= htmlspecialchars($fd['perusahaan'] ?: '-'); ?></td>
                                    <td>
                                        <?php if (!empty($fd['last_sync_at'])): ?>
                                            <div class="fw-semibold text-dark fs-7"><?= date('d M Y H:i', strtotime($fd['last_sync_at'])); ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($fd['last_sync_status'] ?: '-'); ?></small>
                                        <?php else: ?>
                                            <span class="text-muted fs-8"><?= htmlspecialchars($fd['last_sync_status'] ?: 'Belum pernah sync'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (($fd['status'] ?? 'aktif') === 'aktif'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold fs-8">
                                                <i class="fa-solid fa-circle-check me-1"></i>Aktif
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1 fw-semibold fs-8">
                                                <i class="fa-solid fa-ban me-1"></i>Diblokir
                                            </span>
                                        <?php endif; ?>
                                        <div class="mt-1">
                                            <?php $isLocked = ((int)($fd['is_locked'] ?? 1)) === 1; ?>
                                            <?php if ($isLocked): ?>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-0 fw-semibold" style="font-size: 10px;">
                                                    <i class="fa-solid fa-lock me-1"></i>Terkunci
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2 py-0 fw-semibold" style="font-size: 10px;">
                                                    <i class="fa-solid fa-lock-open me-1"></i>Terbuka
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="text-end pe-3" onclick="event.stopPropagation();">
                                        <div class="btn-group btn-group-sm">
                                            <a href="index.php?url=setting/toggleLockFatigueDevice/<?= $fd['id']; ?>" class="btn <?= $isLocked ? 'btn-outline-primary' : 'btn-outline-info'; ?> btn-icon-expand btn-icon-expand-sm" title="<?= $isLocked ? 'Buka Kunci NIK Perangkat (Izinkan Ganti Driver)' : 'Kunci Perangkat ke NIK Saat Ini'; ?>" aria-label="<?= $isLocked ? 'Buka Kunci' : 'Kunci'; ?>">
                                                <i class="fa-solid <?= $isLocked ? 'fa-lock-open' : 'fa-lock'; ?>"></i><span class="btn-expand-label"><?= $isLocked ? 'Buka Kunci' : 'Kunci'; ?></span>
                                            </a>
                                            <a href="index.php?url=setting/toggleFatigueDevice/<?= $fd['id']; ?>" class="btn btn-outline-warning btn-icon-expand btn-icon-expand-sm" title="Aktifkan / Blokir Perangkat" aria-label="Status">
                                                <i class="fa-solid fa-power-off"></i><span class="btn-expand-label">Status</span>
                                            </a>
                                            <?php if ($canDelete('setting')): ?>
                                            <a href="index.php?url=setting/deleteFatigueDevice/<?= $fd['id']; ?>" class="btn btn-outline-danger btn-icon-expand btn-icon-expand-sm" title="Hapus Perangkat" aria-label="Hapus" onclick="return confirm('Hapus perangkat ini dari daftar koneksi?')">
                                                <i class="fa-solid fa-trash"></i><span class="btn-expand-label">Hapus</span>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>
            <!-- JABATAN TABLE -->
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-8 text-uppercase text-muted fw-bold">
                            <th style="width: 60px;" class="ps-3">No</th>
                            <th>Nama Jabatan</th>
                            <th>Kode / Tingkat</th>
                            <th style="width: 120px;">Status</th>
                            <th style="width: 150px;">Tanggal Buat</th>
                            <th style="width: 140px;" class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($positions)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted fs-7">
                                    <i class="fa-solid fa-user-slash d-block fs-3 mb-2 opacity-50"></i>
                                    Belum ada data Jabatan terdaftar.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($positions as $idx => $p): ?>
                                <tr>
                                    <td class="ps-3 fw-semibold text-muted fs-7"><?= $idx + 1; ?></td>
                                    <td><div class="fw-bold text-slate-900 fs-6"><?= htmlspecialchars($p['nama_jabatan']); ?></div></td>
                                    <td><span class="badge bg-light text-dark border px-2 py-1 fs-8"><?= htmlspecialchars($p['kode'] ?: '-'); ?></span></td>
                                    <td>
                                        <?php if ($p['status'] === 'aktif'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold fs-8">
                                                <i class="fa-solid fa-circle-check me-1"></i>Aktif
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1 fw-semibold fs-8">
                                                <i class="fa-solid fa-circle-pause me-1"></i>Non-Aktif
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted fs-7"><?= date('d M Y H:i', strtotime($p['created_at'])); ?></td>
                                    <td class="text-end pe-3" onclick="event.stopPropagation();">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary btn-icon-expand btn-icon-expand-sm" title="Edit Jabatan" aria-label="Edit"
                                                    onclick="editModalPositionSetting(<?= htmlspecialchars(json_encode($p)); ?>)">
                                                <i class="fa-solid fa-pen"></i><span class="btn-expand-label">Edit</span>
                                            </button>
                                            <a href="index.php?url=setting/togglePosition/<?= $p['id']; ?>" class="btn btn-outline-warning btn-icon-expand btn-icon-expand-sm" title="Toggle Status (Aktif / Non-Aktif)" aria-label="Status">
                                                <i class="fa-solid fa-power-off"></i><span class="btn-expand-label">Status</span>
                                            </a>
                                            <?php if ($canDelete('setting')): ?>
                                            <a href="index.php?url=setting/deletePosition/<?= $p['id']; ?>" class="btn btn-outline-danger btn-icon-expand btn-icon-expand-sm" title="Hapus Jabatan" aria-label="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus data jabatan ini?')">
                                                <i class="fa-solid fa-trash"></i><span class="btn-expand-label">Hapus</span>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    </div>
</div>

<!-- MODAL TAMBAH DATA (MASTER DATA) -->
<div class="modal fade" id="modalTambahDataSetting" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <?php if ($cur_tab === 'perusahaan'): ?>
                <form action="index.php?url=setting/createCompany" method="POST">
                    <div class="modal-header bg-slate-900 text-white rounded-top-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                        <h5 class="modal-title fw-bold"><i class="fa-solid fa-building me-2"></i>Tambah Perusahaan Baru</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold fs-7 text-dark">Nama Perusahaan / Subkontraktor <span class="text-danger">*</span></label>
                            <input type="text" name="nama_perusahaan" class="form-control" placeholder="Contoh: BMC Project" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold fs-7 text-dark">Kode / Singkatan <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="text" name="kode" class="form-control" placeholder="Contoh: BMC">
                        </div>
                    </div>
                    <div class="modal-footer bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan</button>
                    </div>
                </form>

            <?php elseif ($cur_tab === 'departemen'): ?>
                <form action="index.php?url=setting/createDepartment" method="POST">
                    <div class="modal-header bg-slate-900 text-white rounded-top-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                        <h5 class="modal-title fw-bold"><i class="fa-solid fa-sitemap me-2"></i>Tambah Departemen Baru</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold fs-7 text-dark">Nama Departemen <span class="text-danger">*</span></label>
                            <input type="text" name="nama_departemen" class="form-control" placeholder="Contoh: HSE Department" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold fs-7 text-dark">Kode / Singkatan <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="text" name="kode" class="form-control" placeholder="Contoh: HSE">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold fs-7 text-dark">Email Notifikasi PIC Departemen <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="text" name="email_pic" class="form-control" placeholder="Contoh: pic.dept@bmcproject.com, spv@bmcproject.com">
                            <small class="text-muted fs-8">Bisa lebih dari satu email, pisahkan dengan tanda koma (,).</small>
                        </div>
                    </div>
                    <div class="modal-footer bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan</button>
                    </div>
                </form>

            <?php elseif ($cur_tab === 'sub_departemen'): ?>
                <form action="index.php?url=setting/createSubDepartment" method="POST">
                    <div class="modal-header bg-slate-900 text-white rounded-top-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                        <h5 class="modal-title fw-bold"><i class="fa-solid fa-diagram-project me-2"></i>Tambah Sub Departemen Baru</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold fs-7 text-dark">Departemen Induk <span class="text-muted fw-normal">(Opsional)</span></label>
                            <select name="department_id" class="form-select">
                                <option value="">-- Pilih Departemen Induk --</option>
                                <?php foreach ($active_departments as $ad): ?>
                                    <option value="<?= $ad['id']; ?>"><?= htmlspecialchars($ad['nama_departemen']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold fs-7 text-dark">Nama Sub Departemen <span class="text-danger">*</span></label>
                            <input type="text" name="nama_sub_departemen" class="form-control" placeholder="Contoh: Eng - GEO" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold fs-7 text-dark">Kode / Singkatan <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="text" name="kode" class="form-control" placeholder="Contoh: GEO">
                        </div>
                    </div>
                    <div class="modal-footer bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan</button>
                    </div>
                </form>

            <?php else: ?>
                <form action="index.php?url=setting/createPosition" method="POST">
                    <div class="modal-header bg-slate-900 text-white rounded-top-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                        <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-tie me-2"></i>Tambah Jabatan Baru</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold fs-7 text-dark">Nama Jabatan <span class="text-danger">*</span></label>
                            <input type="text" name="nama_jabatan" class="form-control" placeholder="Contoh: Safety Inspector Senior" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold fs-7 text-dark">Kode / Level <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="text" name="kode" class="form-control" placeholder="Contoh: SPV">
                        </div>
                    </div>
                    <div class="modal-footer bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- MODAL EDIT DATA (MASTER DATA) -->
<div class="modal fade" id="modalEditDataSetting" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form id="formEditSettingMaster" method="POST">
                <div class="modal-header bg-slate-900 text-white rounded-top-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                    <h5 class="modal-title fw-bold" id="modalEditSettingTitle"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Data Master</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3 d-none" id="editSettingDeptGroup">
                        <label class="form-label fw-semibold fs-7 text-dark">Departemen Induk</label>
                        <select name="department_id" id="editSettingDeptId" class="form-select">
                            <option value="">-- Pilih Departemen Induk --</option>
                            <?php foreach ($active_departments as $ad): ?>
                                <option value="<?= $ad['id']; ?>"><?= htmlspecialchars($ad['nama_departemen']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label id="lblEditSettingNama" class="form-label fw-semibold fs-7 text-dark">Nama <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="editSettingNama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold fs-7 text-dark">Kode / Singkatan <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="text" name="kode" id="editSettingKode" class="form-control">
                    </div>
                    <div class="mb-3 d-none" id="editSettingEmailGroup">
                        <label class="form-label fw-semibold fs-7 text-dark">Email Notifikasi PIC Departemen <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="text" name="email_pic" id="editSettingEmailPic" class="form-control" placeholder="Contoh: pic.dept@bmcproject.com, spv@bmcproject.com">
                        <small class="text-muted fs-8">Pisahkan dengan tanda koma (,) jika lebih dari satu email.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold fs-7 text-dark">Status</label>
                        <select name="status" id="editSettingStatus" class="form-select">
                            <option value="aktif">Aktif</option>
                            <option value="non-aktif">Non-Aktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Perangkat Device Fatigue -->
<div class="modal fade" id="fatigueDeviceDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header text-white border-0 py-3 px-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                <div>
                    <h5 class="modal-title fw-bold text-white mb-0">
                        <i class="fa-solid fa-mobile-screen-button me-2"></i>Detail Perangkat Fatigue Sync
                    </h5>
                    <small class="text-white-50" id="fd_detail_subtitle">-</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 rounded-4 bg-light border mb-4">
                    <div>
                        <small class="text-muted text-uppercase fw-bold d-block mb-1">Perangkat Terhubung</small>
                        <div class="fw-bold fs-5 text-dark" id="fd_detail_device_name">-</div>
                        <small class="text-muted font-monospace" id="fd_detail_device_id_top">-</small>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge rounded-pill px-3 py-2" id="fd_detail_status_badge">-</span>
                        <span class="badge rounded-pill px-3 py-2" id="fd_detail_lock_badge">-</span>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 border bg-white h-100">
                            <small class="text-muted text-uppercase fw-bold d-block mb-2">Identitas Driver</small>
                            <div class="mb-2">
                                <small class="text-muted d-block">Nama Driver</small>
                                <span class="fw-bold text-dark" id="fd_detail_nama">-</span>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block">NIK / Mine Permit ID</small>
                                <span class="fw-semibold text-primary font-monospace" id="fd_detail_nik">-</span>
                            </div>
                            <div>
                                <small class="text-muted d-block">Perusahaan</small>
                                <span class="fw-semibold text-dark" id="fd_detail_perusahaan">-</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 border bg-white h-100">
                            <small class="text-muted text-uppercase fw-bold d-block mb-2">Informasi Teknis &amp; Sinkronisasi</small>
                            <div class="mb-2">
                                <small class="text-muted d-block">Versi Aplikasi</small>
                                <span class="fw-semibold text-dark" id="fd_detail_app_version">-</span>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block">Waktu Sinkronisasi Terakhir</small>
                                <span class="fw-semibold text-dark" id="fd_detail_last_sync_at">-</span>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block">Status Sinkronisasi Terakhir</small>
                                <span class="fw-semibold text-dark" id="fd_detail_last_sync_status">-</span>
                            </div>
                            <div>
                                <small class="text-muted d-block">Terdaftar Sejak</small>
                                <span class="fw-semibold text-dark" id="fd_detail_created_at">-</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top px-4 py-3 d-flex justify-content-between flex-wrap gap-2">
                <div class="d-flex gap-2">
                    <a id="fd_detail_btn_lock" href="#" class="btn btn-outline-primary rounded-pill px-3 fw-semibold">
                        <i class="fa-solid fa-lock-open me-1"></i><span>Buka Kunci</span>
                    </a>
                    <a id="fd_detail_btn_toggle" href="#" class="btn btn-outline-warning rounded-pill px-3 fw-semibold">
                        <i class="fa-solid fa-power-off me-1"></i><span>Nonaktifkan</span>
                    </a>
                </div>
                <button type="button" class="btn btn-secondary rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
function editModalCompanySetting(data) {
    document.getElementById('editSettingDeptGroup').classList.add('d-none');
    document.getElementById('editSettingEmailGroup').classList.add('d-none');
    document.getElementById('formEditSettingMaster').action = 'index.php?url=setting/editCompany/' + data.id;
    document.getElementById('modalEditSettingTitle').innerHTML = '<i class="fa-solid fa-building me-2"></i>Edit Perusahaan';
    document.getElementById('lblEditSettingNama').innerHTML = 'Nama Perusahaan <span class="text-danger">*</span>';
    document.getElementById('editSettingNama').name = 'nama_perusahaan';
    document.getElementById('editSettingNama').value = data.nama_perusahaan;
    document.getElementById('editSettingKode').value = data.kode || '';
    document.getElementById('editSettingStatus').value = data.status;
    new bootstrap.Modal(document.getElementById('modalEditDataSetting')).show();
}

function editModalDepartmentSetting(data) {
    document.getElementById('editSettingDeptGroup').classList.add('d-none');
    document.getElementById('editSettingEmailGroup').classList.remove('d-none');
    document.getElementById('editSettingEmailPic').value = data.email_pic || '';
    document.getElementById('formEditSettingMaster').action = 'index.php?url=setting/editDepartment/' + data.id;
    document.getElementById('modalEditSettingTitle').innerHTML = '<i class="fa-solid fa-sitemap me-2"></i>Edit Departemen';
    document.getElementById('lblEditSettingNama').innerHTML = 'Nama Departemen <span class="text-danger">*</span>';
    document.getElementById('editSettingNama').name = 'nama_departemen';
    document.getElementById('editSettingNama').value = data.nama_departemen;
    document.getElementById('editSettingKode').value = data.kode || '';
    document.getElementById('editSettingStatus').value = data.status;
    new bootstrap.Modal(document.getElementById('modalEditDataSetting')).show();
}

function editModalSubDepartmentSetting(data) {
    document.getElementById('editSettingDeptGroup').classList.remove('d-none');
    document.getElementById('editSettingEmailGroup').classList.add('d-none');
    document.getElementById('editSettingDeptId').value = data.department_id || '';
    document.getElementById('formEditSettingMaster').action = 'index.php?url=setting/editSubDepartment/' + data.id;
    document.getElementById('modalEditSettingTitle').innerHTML = '<i class="fa-solid fa-diagram-project me-2"></i>Edit Sub Departemen';
    document.getElementById('lblEditSettingNama').innerHTML = 'Nama Sub Departemen <span class="text-danger">*</span>';
    document.getElementById('editSettingNama').name = 'nama_sub_departemen';
    document.getElementById('editSettingNama').value = data.nama_sub_departemen;
    document.getElementById('editSettingKode').value = data.kode || '';
    document.getElementById('editSettingStatus').value = data.status;
    new bootstrap.Modal(document.getElementById('modalEditDataSetting')).show();
}

function editModalPositionSetting(data) {
    document.getElementById('editSettingDeptGroup').classList.add('d-none');
    document.getElementById('editSettingEmailGroup').classList.add('d-none');
    document.getElementById('formEditSettingMaster').action = 'index.php?url=setting/editPosition/' + data.id;
    document.getElementById('modalEditSettingTitle').innerHTML = '<i class="fa-solid fa-user-tie me-2"></i>Edit Jabatan';
    document.getElementById('lblEditSettingNama').innerHTML = 'Nama Jabatan <span class="text-danger">*</span>';
    document.getElementById('editSettingNama').name = 'nama_jabatan';
    document.getElementById('editSettingNama').value = data.nama_jabatan;
    document.getElementById('editSettingKode').value = data.kode || '';
    document.getElementById('editSettingStatus').value = data.status;
    new bootstrap.Modal(document.getElementById('modalEditDataSetting')).show();
}

function openDetailFatigueDeviceModal(fd) {
    const devName = fd.device_name || 'Perangkat Android';
    const appVer = fd.app_version ? 'v' + fd.app_version : '-';
    const isAktif = (fd.status || 'aktif') === 'aktif';
    const isLocked = parseInt(fd.is_locked ?? 1, 10) === 1;

    document.getElementById('fd_detail_subtitle').textContent = (fd.nama_driver || '-') + ' • ' + (fd.nik || '-');
    document.getElementById('fd_detail_device_name').innerHTML = '<i class="fa-brands fa-android text-success me-2"></i>' + devName;
    document.getElementById('fd_detail_device_id_top').textContent = 'Device ID: ' + (fd.device_id || '-');

    const statusBadge = document.getElementById('fd_detail_status_badge');
    if (isAktif) {
        statusBadge.className = 'badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2';
        statusBadge.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i>AKTIF';
    } else {
        statusBadge.className = 'badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-2';
        statusBadge.innerHTML = '<i class="fa-solid fa-ban me-1"></i>DIBLOKIR';
    }

    const lockBadge = document.getElementById('fd_detail_lock_badge');
    if (isLocked) {
        lockBadge.className = 'badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2';
        lockBadge.innerHTML = '<i class="fa-solid fa-lock me-1"></i>TERKUNCI';
    } else {
        lockBadge.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-2';
        lockBadge.innerHTML = '<i class="fa-solid fa-lock-open me-1"></i>TERBUKA';
    }

    document.getElementById('fd_detail_nama').textContent = fd.nama_driver || '-';
    document.getElementById('fd_detail_nik').textContent = fd.nik || '-';
    document.getElementById('fd_detail_perusahaan').textContent = fd.perusahaan || '-';
    document.getElementById('fd_detail_app_version').textContent = appVer;
    document.getElementById('fd_detail_last_sync_at').textContent = fd.last_sync_formatted || 'Belum pernah sync';
    document.getElementById('fd_detail_last_sync_status').textContent = fd.last_sync_status || '-';
    document.getElementById('fd_detail_created_at').textContent = fd.created_formatted || '-';

    const btnLock = document.getElementById('fd_detail_btn_lock');
    btnLock.href = 'index.php?url=setting/toggleLockFatigueDevice/' + fd.id;
    btnLock.className = 'btn rounded-pill px-3 fw-semibold ' + (isLocked ? 'btn-outline-primary' : 'btn-outline-info');
    btnLock.innerHTML = '<i class="fa-solid ' + (isLocked ? 'fa-lock-open' : 'fa-lock') + ' me-1"></i>' + (isLocked ? 'Buka Kunci NIK' : 'Kunci NIK');

    const btnToggle = document.getElementById('fd_detail_btn_toggle');
    btnToggle.href = 'index.php?url=setting/toggleFatigueDevice/' + fd.id;
    btnToggle.innerHTML = '<i class="fa-solid fa-power-off me-1"></i>' + (isAktif ? 'Blokir Perangkat' : 'Aktifkan Perangkat');

    bootstrap.Modal.getOrCreateInstance(document.getElementById('fatigueDeviceDetailModal')).show();
}
</script>

<?php
include_once __DIR__ . '/../layouts/footer.php';
?>
