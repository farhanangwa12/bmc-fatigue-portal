<?php
$tab         = $tab         ?? 'perusahaan';
$search      = $search      ?? '';
$companies   = $companies   ?? [];
$departments = $departments ?? [];
$positions   = $positions   ?? [];

include_once __DIR__ . '/../layouts/header.php';
?>

<!-- Header Halaman Master Data -->
<div class="content-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title fs-3 fw-bold text-slate-900 mb-1" style="color: #0f172a;">
            <i class="fa-solid fa-layer-group text-primary me-2"></i>Master Data Referensi
        </h1>
        <p class="page-subtitle text-muted mb-0" style="color: #64748b; font-size: 14px;">
            Kelola data master Perusahaan, Departemen, dan Jabatan untuk pilihan dropdown portal K3
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="index.php?url=masterdata/syncFromMembers&tab=<?= urlencode($tab); ?>" 
           class="btn btn-outline-primary rounded-pill px-3 py-2 fw-semibold shadow-sm"
           title="Tarik data unik Perusahaan, Departemen, dan Jabatan dari data Member yang sudah ada">
            <i class="fa-solid fa-rotate me-1"></i> Sync dari Member
        </a>
        <button type="button" class="btn btn-primary rounded-pill px-3 py-2 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahData">
            <i class="fa-solid fa-plus me-1"></i> Tambah Data Baru
        </button>
    </div>
</div>

<!-- Alert Notifikasi -->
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

<!-- Tab Navigasi Master Data -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-header bg-white border-bottom-0 pt-3 px-4 pb-0">
        <ul class="nav nav-tabs card-header-tabs gap-2" id="masterDataTabs" role="tablist">
            <li class="nav-item">
                <a class="nav-item-tab nav-link px-4 py-2.5 fw-semibold <?= $tab === 'perusahaan' ? 'active text-primary border-primary border-bottom border-2 bg-light' : 'text-secondary'; ?>" 
                   href="index.php?url=masterdata/index&tab=perusahaan" style="border-radius: 8px 8px 0 0;">
                    <i class="fa-solid fa-building me-2"></i>Perusahaan (<?= count($companies); ?>)
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-item-tab nav-link px-4 py-2.5 fw-semibold <?= $tab === 'departemen' ? 'active text-primary border-primary border-bottom border-2 bg-light' : 'text-secondary'; ?>" 
                   href="index.php?url=masterdata/index&tab=departemen" style="border-radius: 8px 8px 0 0;">
                    <i class="fa-solid fa-sitemap me-2"></i>Departemen (<?= count($departments); ?>)
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-item-tab nav-link px-4 py-2.5 fw-semibold <?= $tab === 'jabatan' ? 'active text-primary border-primary border-bottom border-2 bg-light' : 'text-secondary'; ?>" 
                   href="index.php?url=masterdata/index&tab=jabatan" style="border-radius: 8px 8px 0 0;">
                    <i class="fa-solid fa-user-tie me-2"></i>Jabatan (<?= count($positions); ?>)
                </a>
            </li>
        </ul>
    </div>

    <div class="card-body p-4">
        <!-- Search Bar -->
        <form method="GET" action="index.php" class="row g-2 mb-4">
            <input type="hidden" name="url" value="masterdata/index">
            <input type="hidden" name="tab" value="<?= htmlspecialchars($tab); ?>">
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
                        <a href="index.php?url=masterdata/index&tab=<?= htmlspecialchars($tab); ?>" class="btn btn-outline-secondary" title="Reset Pencarian">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <!-- Tabel Konten Berdasarkan Tab -->
        <?php if ($tab === 'perusahaan'): ?>
            <!-- TAB 1: PERUSAHAAN -->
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
                                <td colspan="6" class="text-center py-4 text-muted fs-7">
                                    <i class="fa-solid fa-building-slash d-block fs-3 mb-2 opacity-50"></i>
                                    Belum ada data Perusahaan terdaftar.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($companies as $idx => $c): ?>
                                <tr>
                                    <td class="ps-3 fw-semibold text-muted fs-7"><?= $idx + 1; ?></td>
                                    <td>
                                        <div class="fw-bold text-slate-900 fs-6"><?= htmlspecialchars($c['nama_perusahaan']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border px-2 py-1 fs-8">
                                            <?= htmlspecialchars($c['kode'] ?: '-'); ?>
                                        </span>
                                    </td>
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
                                    <td class="text-muted fs-7">
                                        <?= date('d M Y H:i', strtotime($c['created_at'])); ?>
                                    </td>
                                    <td class="text-end pe-3">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary" 
                                                    title="Edit Perusahaan"
                                                    onclick="editModalCompany(<?= htmlspecialchars(json_encode($c)); ?>)">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <a href="index.php?url=masterdata/toggleCompany/<?= $c['id']; ?>" 
                                               class="btn btn-outline-warning" 
                                               title="Toggle Status (Aktif / Non-Aktif)">
                                                <i class="fa-solid fa-power-off"></i>
                                            </a>
                                            <?php if ($canDelete('master_data')): ?>
                                            <a href="index.php?url=masterdata/deleteCompany/<?= $c['id']; ?>" 
                                               class="btn btn-outline-danger" 
                                               title="Hapus Perusahaan"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus data perusahaan ini?')">
                                                <i class="fa-solid fa-trash"></i>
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

        <?php elseif ($tab === 'departemen'): ?>
            <!-- TAB 2: DEPARTEMEN -->
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-8 text-uppercase text-muted fw-bold">
                            <th style="width: 60px;" class="ps-3">No</th>
                            <th>Nama Departemen</th>
                            <th>Kode Singkatan</th>
                            <th style="width: 120px;">Status</th>
                            <th style="width: 150px;">Tanggal Buat</th>
                            <th style="width: 140px;" class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($departments)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted fs-7">
                                    <i class="fa-solid fa-folder-open d-block fs-3 mb-2 opacity-50"></i>
                                    Belum ada data Departemen terdaftar.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($departments as $idx => $d): ?>
                                <tr>
                                    <td class="ps-3 fw-semibold text-muted fs-7"><?= $idx + 1; ?></td>
                                    <td>
                                        <div class="fw-bold text-slate-900 fs-6"><?= htmlspecialchars($d['nama_departemen']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border px-2 py-1 fs-8">
                                            <?= htmlspecialchars($d['kode'] ?: '-'); ?>
                                        </span>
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
                                    <td class="text-muted fs-7">
                                        <?= date('d M Y H:i', strtotime($d['created_at'])); ?>
                                    </td>
                                    <td class="text-end pe-3">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary" 
                                                    title="Edit Departemen"
                                                    onclick="editModalDepartment(<?= htmlspecialchars(json_encode($d)); ?>)">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <a href="index.php?url=masterdata/toggleDepartment/<?= $d['id']; ?>" 
                                               class="btn btn-outline-warning" 
                                               title="Toggle Status (Aktif / Non-Aktif)">
                                                <i class="fa-solid fa-power-off"></i>
                                            </a>
                                            <?php if ($canDelete('master_data')): ?>
                                            <a href="index.php?url=masterdata/deleteDepartment/<?= $d['id']; ?>" 
                                               class="btn btn-outline-danger" 
                                               title="Hapus Departemen"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus data departemen ini?')">
                                                <i class="fa-solid fa-trash"></i>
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
            <!-- TAB 3: JABATAN -->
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
                                <td colspan="6" class="text-center py-4 text-muted fs-7">
                                    <i class="fa-solid fa-user-slash d-block fs-3 mb-2 opacity-50"></i>
                                    Belum ada data Jabatan terdaftar.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($positions as $idx => $p): ?>
                                <tr>
                                    <td class="ps-3 fw-semibold text-muted fs-7"><?= $idx + 1; ?></td>
                                    <td>
                                        <div class="fw-bold text-slate-900 fs-6"><?= htmlspecialchars($p['nama_jabatan']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border px-2 py-1 fs-8">
                                            <?= htmlspecialchars($p['kode'] ?: '-'); ?>
                                        </span>
                                    </td>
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
                                    <td class="text-muted fs-7">
                                        <?= date('d M Y H:i', strtotime($p['created_at'])); ?>
                                    </td>
                                    <td class="text-end pe-3">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary" 
                                                    title="Edit Jabatan"
                                                    onclick="editModalPosition(<?= htmlspecialchars(json_encode($p)); ?>)">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <a href="index.php?url=masterdata/togglePosition/<?= $p['id']; ?>" 
                                               class="btn btn-outline-warning" 
                                               title="Toggle Status (Aktif / Non-Aktif)">
                                                <i class="fa-solid fa-power-off"></i>
                                            </a>
                                            <?php if ($canDelete('master_data')): ?>
                                            <a href="index.php?url=masterdata/deletePosition/<?= $p['id']; ?>" 
                                               class="btn btn-outline-danger" 
                                               title="Hapus Jabatan"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus data jabatan ini?')">
                                                <i class="fa-solid fa-trash"></i>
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

<!-- MODAL TAMBAH DATA BARU -->
<div class="modal fade" id="modalTambahData" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <?php if ($tab === 'perusahaan'): ?>
                <form action="index.php?url=masterdata/createCompany" method="POST">
                    <div class="modal-header bg-slate-900 text-white rounded-top-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                        <h5 class="modal-title fw-bold" id="modalTambahLabel"><i class="fa-solid fa-building me-2"></i>Tambah Perusahaan Baru</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="nama_perusahaan" class="form-label fw-semibold fs-7 text-dark">Nama Perusahaan / Subkontraktor <span class="text-danger">*</span></label>
                            <input type="text" name="nama_perusahaan" id="nama_perusahaan" class="form-control" placeholder="Contoh: BMC Project" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="kode" class="form-label fw-semibold fs-7 text-dark">Kode / Singkatan <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="text" name="kode" id="kode" class="form-control" placeholder="Contoh: BMC">
                        </div>
                    </div>
                    <div class="modal-footer bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan</button>
                    </div>
                </form>

            <?php elseif ($tab === 'departemen'): ?>
                <form action="index.php?url=masterdata/createDepartment" method="POST">
                    <div class="modal-header bg-slate-900 text-white rounded-top-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                        <h5 class="modal-title fw-bold" id="modalTambahLabel"><i class="fa-solid fa-sitemap me-2"></i>Tambah Departemen Baru</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="nama_departemen" class="form-label fw-semibold fs-7 text-dark">Nama Departemen <span class="text-danger">*</span></label>
                            <input type="text" name="nama_departemen" id="nama_departemen" class="form-control" placeholder="Contoh: Occupational Health & Safety (HSE)" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="kode" class="form-label fw-semibold fs-7 text-dark">Kode / Singkatan <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="text" name="kode" id="kode" class="form-control" placeholder="Contoh: HSE">
                        </div>
                    </div>
                    <div class="modal-footer bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan</button>
                    </div>
                </form>

            <?php else: ?>
                <form action="index.php?url=masterdata/createPosition" method="POST">
                    <div class="modal-header bg-slate-900 text-white rounded-top-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                        <h5 class="modal-title fw-bold" id="modalTambahLabel"><i class="fa-solid fa-user-tie me-2"></i>Tambah Jabatan Baru</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="nama_jabatan" class="form-label fw-semibold fs-7 text-dark">Nama Jabatan <span class="text-danger">*</span></label>
                            <input type="text" name="nama_jabatan" id="nama_jabatan" class="form-control" placeholder="Contoh: Safety Inspector Senior" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="kode" class="form-label fw-semibold fs-7 text-dark">Kode / Level <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="text" name="kode" id="kode" class="form-control" placeholder="Contoh: SPV">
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

<!-- MODAL EDIT DATA -->
<div class="modal fade" id="modalEditData" tabindex="-1" aria-labelledby="modalEditLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form id="formEditMaster" method="POST">
                <div class="modal-header bg-slate-900 text-white rounded-top-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                    <h5 class="modal-title fw-bold" id="modalEditTitle"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Data Master</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label id="lblEditNama" class="form-label fw-semibold fs-7 text-dark">Nama <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="editNama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold fs-7 text-dark">Kode / Singkatan <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="text" name="kode" id="editKode" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold fs-7 text-dark">Status</label>
                        <select name="status" id="editStatus" class="form-select">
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

<script>
function editModalCompany(data) {
    document.getElementById('formEditMaster').action = 'index.php?url=masterdata/editCompany/' + data.id;
    document.getElementById('modalEditTitle').innerHTML = '<i class="fa-solid fa-building me-2"></i>Edit Perusahaan';
    document.getElementById('lblEditNama').innerHTML = 'Nama Perusahaan <span class="text-danger">*</span>';
    document.getElementById('editNama').name = 'nama_perusahaan';
    document.getElementById('editNama').value = data.nama_perusahaan;
    document.getElementById('editKode').value = data.kode || '';
    document.getElementById('editStatus').value = data.status;
    new bootstrap.Modal(document.getElementById('modalEditData')).show();
}

function editModalDepartment(data) {
    document.getElementById('formEditMaster').action = 'index.php?url=masterdata/editDepartment/' + data.id;
    document.getElementById('modalEditTitle').innerHTML = '<i class="fa-solid fa-sitemap me-2"></i>Edit Departemen';
    document.getElementById('lblEditNama').innerHTML = 'Nama Departemen <span class="text-danger">*</span>';
    document.getElementById('editNama').name = 'nama_departemen';
    document.getElementById('editNama').value = data.nama_departemen;
    document.getElementById('editKode').value = data.kode || '';
    document.getElementById('editStatus').value = data.status;
    new bootstrap.Modal(document.getElementById('modalEditData')).show();
}

function editModalPosition(data) {
    document.getElementById('formEditMaster').action = 'index.php?url=masterdata/editPosition/' + data.id;
    document.getElementById('modalEditTitle').innerHTML = '<i class="fa-solid fa-user-tie me-2"></i>Edit Jabatan';
    document.getElementById('lblEditNama').innerHTML = 'Nama Jabatan <span class="text-danger">*</span>';
    document.getElementById('editNama').name = 'nama_jabatan';
    document.getElementById('editNama').value = data.nama_jabatan;
    document.getElementById('editKode').value = data.kode || '';
    document.getElementById('editStatus').value = data.status;
    new bootstrap.Modal(document.getElementById('modalEditData')).show();
}
</script>

<?php
include_once __DIR__ . '/../layouts/footer.php';
?>
