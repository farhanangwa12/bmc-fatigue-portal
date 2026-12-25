<?php
$tab = $tab ?? 'users';
if (!isset($my_weight)) {
    $roleModel = new Role();
    $r = $roleModel->getRoleByKey($_SESSION['role'] ?? '');
    $my_weight = $r ? (int)$r['hierarchy_level'] : (($_SESSION['role'] ?? '') === 'super_admin' ? 40 : (($_SESSION['role'] ?? '') === 'admin' ? 30 : 10));
}
include_once __DIR__ . '/../layouts/header.php';
?>

<div class="content-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title"><i class="fa-solid fa-user-gear me-2 text-primary"></i>User Management</h1>
        <p class="page-subtitle text-muted mb-0">Kelola data akun pengguna, NIK, dan manajemen role / hak akses portal K3</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($tab === 'users'): ?>
            <a href="index.php?url=user/create" class="btn btn-primary rounded-pill fw-semibold shadow-sm btn-icon-expand"
               title="Tambah User Baru" aria-label="Tambah User Baru">
                <i class="fa-solid fa-user-plus"></i><span class="btn-expand-label">Tambah User Baru</span>
            </a>
        <?php else: ?>
            <button type="button" id="btnCreateRoleModalTrigger" class="btn btn-primary rounded-pill fw-semibold shadow-sm btn-icon-expand"
                    title="Tambah Role Baru" aria-label="Tambah Role Baru">
                <i class="fa-solid fa-shield-halved"></i><span class="btn-expand-label">Tambah Role Baru</span>
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Success/Error Alerts -->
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

<!-- Tab Navigation Segmented Kompak (Hemat Ruang & Rapat) -->
<div class="mb-4">
    <div class="segmented-nav d-inline-flex flex-wrap align-items-center bg-white rounded-3 border shadow-sm p-1">
        <a href="index.php?url=user/index&tab=users" class="segmented-tab-compact <?= $tab === 'users' ? 'active' : ''; ?>">
            <i class="fa-solid fa-users"></i><span>Daftar User</span>
        </a>
        <div class="segmented-tab-divider"></div>
        <a href="index.php?url=user/index&tab=roles" class="segmented-tab-compact <?= $tab === 'roles' ? 'active' : ''; ?>">
            <i class="fa-solid fa-shield-halved"></i><span>Manajemen Role & Hak Akses</span>
        </a>
    </div>
</div>

<?php if ($tab === 'users'): ?>
<!-- TAB 1: DAFTAR USER -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light border-bottom">
                    <tr>
                        <th class="ps-4 py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 22%;">NAMA LENGKAP &amp; NIK</th>
                        <th class="py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 20%;">PERUSAHAAN</th>
                        <th class="py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 18%;">DEPARTEMEN</th>
                        <th class="py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 16%;">JABATAN</th>
                        <th class="py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 14%;">ROLE AKSES</th>
                        <th class="pe-4 py-3 text-secondary text-uppercase fs-8 fw-bold text-end" style="width: 10%;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $role_weights = [
                        'super_admin' => 40,
                        'admin' => 30,
                        'safety_officer' => 20,
                        'karyawan' => 10,
                        'employee' => 10
                    ];
                    $my_weight = $role_weights[$_SESSION['role']] ?? 0;
                    ?>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="fa-solid fa-user-gear fa-3x mb-3 text-secondary opacity-50 d-block"></i>
                                Belum ada data user terdaftar. Gunakan tombol <strong>Tambah User Baru</strong> di atas untuk membuat akun.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="ps-4">
                                    <strong class="text-dark d-block mb-0"><?= htmlspecialchars($u['nama_lengkap']); ?></strong>
                                    <div class="d-flex align-items-center gap-1 mt-0.5">
                                        <code><?= htmlspecialchars($u['nik']); ?></code>
                                        <?php if (intval($u['id']) === intval($_SESSION['user_id'])): ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-0.5 fs-8 ms-1">Anda</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-slate-900 fs-7">
                                        <i class="fa-solid fa-building text-primary me-1"></i>
                                        <?= htmlspecialchars($u['perusahaan'] ?: '-'); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="text-slate-900 fs-7">
                                        <i class="fa-solid fa-sitemap me-1 text-secondary opacity-75"></i>
                                        <?= htmlspecialchars($u['departemen'] ?: '-'); ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-slate-900 border px-2.5 py-1 fs-8 fw-semibold">
                                        <i class="fa-solid fa-briefcase text-secondary me-1"></i>
                                        <?= htmlspecialchars($u['jabatan'] ?: '-'); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $role_bg = 'bg-secondary-subtle text-secondary border-secondary-subtle';
                                    if ($u['role'] === 'super_admin' || $u['role'] === 'admin') {
                                        $role_bg = 'bg-primary-subtle text-primary border-primary-subtle';
                                    } elseif ($u['role'] === 'safety_officer') {
                                        $role_bg = 'bg-warning-subtle text-warning-emphasis border-warning-subtle';
                                    }
                                    ?>
                                    <span class="badge <?= $role_bg; ?> border px-2 py-1 fs-8">
                                        <?= htmlspecialchars(str_replace('_', ' ', strtoupper($u['role']))); ?>
                                    </span>
                                </td>
                                <td class="pe-4 text-end">
                                    <?php $target_weight = $role_weights[$u['role']] ?? 0; ?>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-info btn-view-user btn-icon-expand btn-icon-expand-sm" title="Detail User" aria-label="Detail"
                                                data-nama="<?= htmlspecialchars($u['nama_lengkap']); ?>"
                                                data-nik="<?= htmlspecialchars($u['nik']); ?>"
                                                data-username="<?= htmlspecialchars($u['username']); ?>"
                                                data-perusahaan="<?= htmlspecialchars($u['perusahaan'] ?: '-'); ?>"
                                                data-departemen="<?= htmlspecialchars($u['departemen'] ?: '-'); ?>"
                                                data-jabatan="<?= htmlspecialchars($u['jabatan'] ?: '-'); ?>"
                                                data-role="<?= htmlspecialchars(strtoupper(str_replace('_', ' ', $u['role']))); ?>"
                                                data-created="<?= isset($u['created_at']) ? date('d F Y', strtotime($u['created_at'])) : '-'; ?>">
                                            <i class="fa-solid fa-id-badge"></i><span class="btn-expand-label">Detail</span>
                                        </button>
                                        
                                        <?php if ($my_weight >= $target_weight || intval($u['id']) === intval($_SESSION['user_id'])): ?>
                                            <a href="index.php?url=user/edit/<?= $u['id']; ?>" class="btn btn-outline-warning btn-icon-expand btn-icon-expand-sm" title="Edit User" aria-label="Edit">
                                                <i class="fa-solid fa-pen"></i><span class="btn-expand-label">Edit</span>
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-outline-secondary btn-icon-expand btn-icon-expand-sm" disabled title="Akses Dibatasi" aria-label="Terkunci">
                                                <i class="fa-solid fa-pen"></i><span class="btn-expand-label">Terkunci</span>
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($canDelete('user')): ?>
                                        <?php if (intval($u['id']) !== intval($_SESSION['user_id'])): ?>
                                            <?php if ($my_weight >= $target_weight): ?>
                                                <a href="index.php?url=user/delete/<?= $u['id']; ?>" class="btn btn-outline-danger btn-icon-expand btn-icon-expand-sm" title="Hapus User" aria-label="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus user <?= htmlspecialchars($u['nama_lengkap']); ?>?');">
                                                    <i class="fa-solid fa-trash"></i><span class="btn-expand-label">Hapus</span>
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-outline-secondary btn-icon-expand btn-icon-expand-sm" disabled title="Akses Dibatasi" aria-label="Terkunci">
                                                    <i class="fa-solid fa-trash"></i><span class="btn-expand-label">Terkunci</span>
                                                </button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <button class="btn btn-outline-secondary btn-icon-expand btn-icon-expand-sm" disabled title="Tidak dapat menghapus akun sendiri" aria-label="Akun Sendiri">
                                                <i class="fa-solid fa-trash"></i><span class="btn-expand-label">Akun Sendiri</span>
                                            </button>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php else: ?>
<!-- TAB 2: MANAJEMEN ROLE & HAK AKSES -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light border-bottom">
                    <tr>
                        <th class="ps-4 py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 20%;">NAMA ROLE</th>
                        <th class="py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 15%;">KODE ROLE</th>
                        <th class="py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 20%;">DESKRIPSI</th>
                        <th class="py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 20%;">HAK AKSES FITUR</th>
                        <th class="py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 15%;">DIBUAT OLEH</th>
                        <th class="pe-4 py-3 text-secondary text-uppercase fs-8 fw-bold text-end" style="width: 10%;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($roles)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="fa-solid fa-shield-halved fa-3x mb-3 text-secondary opacity-50 d-block"></i>
                                Belum ada data role terdaftar. Gunakan tombol <strong>Tambah Role Baru</strong> di atas untuk membuat role.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($roles as $r): ?>
                            <tr>
                                <td class="ps-4">
                                    <strong class="text-dark d-block fs-6 mb-0"><?= htmlspecialchars($r['role_name']); ?></strong>
                                    <?php /* Badge sistem disembunyikan sesuai permintaan:
                                    if ($r['role_key'] === 'super_admin'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 fs-8 mt-1">
                                            <i class="fa-solid fa-lock me-1"></i> Bawaan Utama (Protected)
                                        </span>
                                    <?php elseif (!empty($r['is_system'])): ?>
                                        <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1 fs-8 mt-1">
                                            Role Sistem
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-8 mt-1">
                                            Custom Admin
                                        </span>
                                    <?php endif; */ ?>
                                </td>
                                <td><code><?= htmlspecialchars($r['role_key']); ?></code></td>
                                <td class="text-muted fs-7">
                                    <div class="fw-semibold text-dark mb-1"><?= htmlspecialchars($r['description'] ?: 'Tidak ada deskripsi.'); ?></div>
                                </td>
                                <td class="text-muted fs-7">
                                    <?php
                                    $rPerms = !empty($r['permissions']) ? json_decode($r['permissions'], true) : [];
                                    $permCount = is_array($rPerms) ? count($rPerms) : 0;
                                    ?>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fs-8">
                                        <i class="fa-solid fa-shield-cat me-1"></i> <?= $r['role_key'] === 'super_admin' ? 'Akses Penuh Seluruh Sistem' : ($permCount > 0 ? $permCount . ' Hak Akses Diizinkan' : 'Akses Dibatasi'); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark fs-7">
                                        <i class="fa-solid fa-user-pen me-1 text-primary"></i>
                                        <?= !empty($r['creator_nama']) ? htmlspecialchars($r['creator_nama']) : (!empty($r['is_system']) ? 'Sistem Utama' : 'Admin'); ?>
                                    </div>
                                    <?php if (!empty($r['created_at'])): ?>
                                        <div class="text-muted fs-8 mt-1">
                                            <i class="fa-regular fa-clock me-1 opacity-75"></i><?= date('d M Y H:i', strtotime($r['created_at'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($r['role_key'] === 'super_admin'): ?>
                                            <button type="button" class="btn btn-outline-secondary btn-icon-expand btn-icon-expand-sm" disabled title="Role Super Admin adalah sistem utama dan tidak dapat diubah, disalin, atau dihapus" aria-label="Terkunci">
                                                <i class="fa-solid fa-lock"></i><span class="btn-expand-label">Terkunci</span>
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-outline-info btn-copy-role btn-icon-expand btn-icon-expand-sm" title="Duplikat / Salin Hak Akses Role Ini" aria-label="Salin Role"
                                                    data-key="<?= htmlspecialchars($r['role_key']); ?>"
                                                    data-name="<?= htmlspecialchars($r['role_name']); ?>"
                                                    data-desc="<?= htmlspecialchars($r['description'] ?? ''); ?>"
                                                    data-hierarchy="<?= htmlspecialchars($r['hierarchy_level'] ?? '10'); ?>"
                                                    data-perms="<?= htmlspecialchars($r['permissions'] ?? '[]'); ?>">
                                                <i class="fa-solid fa-copy"></i><span class="btn-expand-label">Duplikat</span>
                                            </button>
                                            <button type="button" class="btn btn-outline-warning btn-edit-role btn-icon-expand btn-icon-expand-sm" title="Edit Role" aria-label="Edit"
                                                    data-id="<?= $r['id']; ?>"
                                                    data-key="<?= htmlspecialchars($r['role_key']); ?>"
                                                    data-name="<?= htmlspecialchars($r['role_name']); ?>"
                                                    data-desc="<?= htmlspecialchars($r['description'] ?? ''); ?>"
                                                    data-hierarchy="<?= htmlspecialchars($r['hierarchy_level'] ?? '10'); ?>"
                                                    data-perms="<?= htmlspecialchars($r['permissions'] ?? '[]'); ?>">
                                                <i class="fa-solid fa-pen"></i><span class="btn-expand-label">Edit</span>
                                            </button>
                                            <?php if ($canDelete('user')): ?>
                                            <a href="index.php?url=user/deleteRole/<?= $r['id']; ?>" class="btn btn-outline-danger btn-icon-expand btn-icon-expand-sm" title="Hapus Role" aria-label="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus role <?= htmlspecialchars($r['role_name']); ?>?');">
                                                <i class="fa-solid fa-trash"></i><span class="btn-expand-label">Hapus</span>
                                            </a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$modulesList = [
    'dashboard' => ['label' => 'Dashboard & Statistik K3', 'icon' => 'fa-chart-line', 'actions' => ['view']],
    'workhours' => ['label' => 'Jam Kerja Karyawan (Man-Hours)', 'icon' => 'fa-business-time', 'actions' => ['view', 'edit', 'delete']],
    'sleeptime' => ['label' => 'Jam Tidur Driver (Fatigue)', 'icon' => 'fa-bed', 'actions' => ['view', 'edit', 'delete']],
    'hazard' => ['label' => 'Hazard Report History', 'icon' => 'fa-list-check', 'actions' => ['view', 'edit', 'delete']],
    'near_miss' => ['label' => 'Near Miss History', 'icon' => 'fa-clock-rotate-left', 'actions' => ['view', 'edit', 'delete']],
    'incident' => ['label' => 'Incident History', 'icon' => 'fa-notes-medical', 'actions' => ['view', 'edit', 'delete']],
    'documents' => ['label' => 'Safety Documents', 'icon' => 'fa-file-shield', 'actions' => ['view', 'edit', 'delete']],
    'customform' => ['label' => 'Form Builder Digital K3', 'icon' => 'fa-wpforms', 'actions' => ['view', 'edit', 'delete']],
    'exambank' => ['label' => 'Bank Soal Ujian & Training', 'icon' => 'fa-graduation-cap', 'actions' => ['view', 'edit', 'delete']],
    'member' => ['label' => 'Member Management (NIK)', 'icon' => 'fa-id-card-clip', 'actions' => ['view', 'edit', 'delete']],
    'mine_permit' => ['label' => 'Manajemen Mine Permit', 'icon' => 'fa-id-card', 'actions' => ['view', 'edit', 'delete']],
    'user' => ['label' => 'User Management & Role', 'icon' => 'fa-users-gear', 'actions' => ['view', 'edit', 'delete']],
    'master_data' => ['label' => 'Master Data (Perusahaan, Departemen, Jabatan)', 'icon' => 'fa-database', 'actions' => ['view', 'edit', 'delete']],
    'setting' => ['label' => 'Pengaturan Sistem', 'icon' => 'fa-gear', 'actions' => ['view', 'edit', 'delete']],
];

// Proteksi Khusus: Pengaturan Sistem hanya dapat diakses & dikelola oleh role super_admin.
// Sembunyikan dari matriks hak akses pembuatan/pengeditan role jika user logged-in bukan super_admin.
if (($_SESSION['role'] ?? '') !== 'super_admin') {
    unset($modulesList['setting']);
}
?>

<!-- Modal Tambah / Duplikat Role Baru -->
<div id="createRoleModal" class="custom-modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6); backdrop-filter: blur(5px); justify-content: center; align-items: center;">
    <div class="card border-0 shadow-sm rounded-4" style="position: relative; padding: 30px; max-width: 700px; width: 95%; margin: auto; animation: modalFadeIn 0.3s ease; max-height: 90vh; overflow-y: auto;">
        <button type="button" onclick="document.getElementById('createRoleModal').style.display='none'" aria-label="Tutup modal" style="position: absolute; right: 16px; top: 12px; background: transparent; border: 0; font-size: 24px; font-weight: bold; color: var(--text-muted); cursor: pointer; line-height: 1; padding: 4px 8px;">&times;</button>
        <h4 id="createRoleModalHeader" class="fw-bold mb-3 text-dark"><i class="fa-solid fa-shield-halved me-2 text-primary"></i>Tambah Role Baru</h4>
        <form action="index.php?url=user/createRole" method="POST" id="createRoleForm">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="role_name" class="form-label fw-semibold fs-7 text-dark">Nama Role <span class="text-danger">*</span></label>
                    <input type="text" name="role_name" id="role_name" class="form-control" placeholder="Contoh: Manager K3 / Supervisor" required>
                </div>
                <div class="col-md-6">
                    <label for="role_key" class="form-label fw-semibold fs-7 text-dark">Kode / Key Role <span class="text-danger">*</span></label>
                    <input type="text" name="role_key" id="role_key" class="form-control" placeholder="Contoh: manager_k3" required pattern="[a-zA-Z0-9_]+" title="Hanya huruf, angka, dan underscore">
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-12">
                    <label for="description" class="form-label fw-semibold fs-7 text-dark">Deskripsi Role</label>
                    <textarea name="description" id="description" class="form-control" rows="2" placeholder="Jelaskan wewenang role ini..."></textarea>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold fs-7 text-dark mb-2">
                    <i class="fa-solid fa-sliders me-1 text-primary"></i> Matriks Hak Akses Modul (View, Edit, Hapus)
                </label>
                <div class="table-responsive border rounded-3 overflow-hidden">
                    <table class="table table-sm table-striped align-middle mb-0">
                        <thead class="bg-light">
                            <tr class="fs-8 text-secondary text-uppercase">
                                <th class="ps-3 py-2">MODUL / FITUR PORTAL</th>
                                <th class="text-center py-2">VIEW / AKSES</th>
                                <th class="text-center py-2">TAMBAH & EDIT</th>
                                <th class="text-center py-2">HAPUS DATA</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($modulesList as $mKey => $mInfo): ?>
                                <tr>
                                    <td class="ps-3 py-2 fw-semibold fs-7 text-dark">
                                        <i class="fa-solid <?= $mInfo['icon']; ?> me-2 text-primary"></i> <?= $mInfo['label']; ?>
                                    </td>
                                    <td class="text-center py-2">
                                        <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= $mKey; ?>_view" id="create_<?= $mKey; ?>_view">
                                    </td>
                                    <td class="text-center py-2">
                                        <?php if (in_array('edit', $mInfo['actions'])): ?>
                                            <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= $mKey; ?>_edit" id="create_<?= $mKey; ?>_edit">
                                        <?php else: ?>
                                            <span class="text-muted fs-8">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center py-2">
                                        <?php if (in_array('delete', $mInfo['actions'])): ?>
                                            <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= $mKey; ?>_delete" id="create_<?= $mKey; ?>_delete">
                                        <?php else: ?>
                                            <span class="text-muted fs-8">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light border px-4 rounded-pill fw-semibold" onclick="document.getElementById('createRoleModal').style.display='none'">Batal</button>
                <button type="submit" class="btn btn-primary px-4 rounded-pill fw-semibold shadow-sm">Simpan Role</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Role -->
<div id="editRoleModal" class="custom-modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6); backdrop-filter: blur(5px); justify-content: center; align-items: center;">
    <div class="card border-0 shadow-sm rounded-4" style="position: relative; padding: 30px; max-width: 700px; width: 95%; margin: auto; animation: modalFadeIn 0.3s ease; max-height: 90vh; overflow-y: auto;">
        <button type="button" onclick="document.getElementById('editRoleModal').style.display='none'" aria-label="Tutup modal" style="position: absolute; right: 16px; top: 12px; background: transparent; border: 0; font-size: 24px; font-weight: bold; color: var(--text-muted); cursor: pointer; line-height: 1; padding: 4px 8px;">&times;</button>
        <h4 class="fw-bold mb-3 text-dark"><i class="fa-solid fa-pen-to-square me-2 text-warning"></i>Edit Pengaturan Role</h4>
        <form action="index.php?url=user/editRole" method="POST">
            <input type="hidden" name="id" id="edit_role_id">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold fs-7 text-dark">Kode / Key Role</label>
                    <input type="text" id="edit_role_key" class="form-control bg-light" readonly>
                </div>
                <div class="col-md-6">
                    <label for="edit_role_name" class="form-label fw-semibold fs-7 text-dark">Nama Role <span class="text-danger">*</span></label>
                    <input type="text" name="role_name" id="edit_role_name" class="form-control" required>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-12">
                    <label for="edit_description" class="form-label fw-semibold fs-7 text-dark">Deskripsi Role</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold fs-7 text-dark mb-2">
                    <i class="fa-solid fa-sliders me-1 text-primary"></i> Matriks Hak Akses Modul (View, Edit, Hapus)
                </label>
                <div class="table-responsive border rounded-3 overflow-hidden">
                    <table class="table table-sm table-striped align-middle mb-0">
                        <thead class="bg-light">
                            <tr class="fs-8 text-secondary text-uppercase">
                                <th class="ps-3 py-2">MODUL / FITUR PORTAL</th>
                                <th class="text-center py-2">VIEW / AKSES</th>
                                <th class="text-center py-2">TAMBAH & EDIT</th>
                                <th class="text-center py-2">HAPUS DATA</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($modulesList as $mKey => $mInfo): ?>
                                <tr>
                                    <td class="ps-3 py-2 fw-semibold fs-7 text-dark">
                                        <i class="fa-solid <?= $mInfo['icon']; ?> me-2 text-primary"></i> <?= $mInfo['label']; ?>
                                    </td>
                                    <td class="text-center py-2">
                                        <input class="form-check-input edit-perm-cb" type="checkbox" name="permissions[]" value="<?= $mKey; ?>_view" id="edit_<?= $mKey; ?>_view">
                                    </td>
                                    <td class="text-center py-2">
                                        <?php if (in_array('edit', $mInfo['actions'])): ?>
                                            <input class="form-check-input edit-perm-cb" type="checkbox" name="permissions[]" value="<?= $mKey; ?>_edit" id="edit_<?= $mKey; ?>_edit">
                                        <?php else: ?>
                                            <span class="text-muted fs-8">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center py-2">
                                        <?php if (in_array('delete', $mInfo['actions'])): ?>
                                            <input class="form-check-input edit-perm-cb" type="checkbox" name="permissions[]" value="<?= $mKey; ?>_delete" id="edit_<?= $mKey; ?>_delete">
                                        <?php else: ?>
                                            <span class="text-muted fs-8">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light border px-4 rounded-pill fw-semibold" onclick="document.getElementById('editRoleModal').style.display='none'">Batal</button>
                <button type="submit" class="btn btn-warning text-white px-4 rounded-pill fw-semibold shadow-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal Detail User -->
<div id="userModal" class="custom-modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6); backdrop-filter: blur(5px); justify-content: center; align-items: center;">
    <div class="card border-0 shadow-sm rounded-4" style="position: relative; padding: 30px; max-width: 500px; width: 90%; margin: auto; animation: modalFadeIn 0.3s ease;">
        <button type="button" id="closeModal" aria-label="Tutup modal" style="position: absolute; right: 16px; top: 12px; background: transparent; border: 0; font-size: 24px; font-weight: bold; color: var(--text-muted); cursor: pointer; line-height: 1; padding: 4px 8px;">&times;</button>
        
        <div style="text-align: center; margin-bottom: 25px;">
            <div id="modalAvatar" style="display: inline-flex; align-items: center; justify-content: center; width: 70px; height: 70px; border-radius: 50%; background: var(--primary); color: white; font-size: 28px; font-weight: bold; margin-bottom: 15px;">
                U
            </div>
            <h2 id="modalNama" style="font-size: 20px; font-weight: 700; margin-bottom: 5px; color: var(--text-main);">Nama Lengkap</h2>
            <span id="modalRole" class="badge" style="font-size: 11px; padding: 4px 10px;">ROLE</span>
        </div>

        <div style="border-top: 1px solid var(--border-glass); padding-top: 20px;">
            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Nomor Induk Karyawan (NIK)</label>
                <div id="modalNik" style="font-size: 14px; font-weight: 500; font-family: monospace; background: rgba(0,0,0,0.1); padding: 6px 12px; border-radius: 6px; display: inline-block; color: var(--text-main);">
                    NIK
                </div>
            </div>

            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 11px; color: var(--text-muted); margin-bottom: 2px;">Perusahaan</label>
                <div id="modalPerusahaan" style="font-size: 14px; font-weight: 600; color: #0f172a;">-</div>
            </div>

            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 11px; color: var(--text-muted); margin-bottom: 2px;">Departemen</label>
                <div id="modalDepartemen" style="font-size: 14px; font-weight: 500; color: #0f172a;">-</div>
            </div>

            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 11px; color: var(--text-muted); margin-bottom: 2px;">Jabatan</label>
                <div id="modalJabatan" style="font-size: 14px; font-weight: 500; color: #0f172a;">-</div>
            </div>

            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 11px; color: var(--text-muted); margin-bottom: 2px;">Username (Login)</label>
                <div id="modalUsername" style="font-size: 14px; font-weight: 500; color: var(--text-main);">
                    username
                </div>
            </div>
            
            <div style="margin-bottom: 0;">
                <label style="display: block; font-size: 11px; color: var(--text-muted); margin-bottom: 2px;">Terdaftar Sejak</label>
                <div id="modalCreated" style="font-size: 14px; font-weight: 500; color: var(--text-main);">
                    date
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes modalFadeIn {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('userModal');
    const closeModal = document.getElementById('closeModal');
    
    document.querySelectorAll('.btn-view-user').forEach(button => {
        button.addEventListener('click', function() {
            const nama = this.getAttribute('data-nama');
            const nik = this.getAttribute('data-nik');
            const username = this.getAttribute('data-username');
            const perusahaan = this.getAttribute('data-perusahaan');
            const departemen = this.getAttribute('data-departemen');
            const jabatan = this.getAttribute('data-jabatan');
            const role = this.getAttribute('data-role');
            const created = this.getAttribute('data-created');
            
            document.getElementById('modalNama').textContent = nama;
            document.getElementById('modalNik').textContent = nik;
            document.getElementById('modalUsername').textContent = username;
            document.getElementById('modalPerusahaan').textContent = perusahaan || '-';
            document.getElementById('modalDepartemen').textContent = departemen || '-';
            document.getElementById('modalJabatan').textContent = jabatan || '-';
            document.getElementById('modalCreated').textContent = created;
            
            const badge = document.getElementById('modalRole');
            badge.textContent = role;
            
            badge.className = 'badge';
            if (role === 'ADMIN' || role === 'SUPER ADMIN') {
                badge.classList.add('bg-primary');
            } else if (role === 'SAFETY OFFICER') {
                badge.classList.add('bg-warning');
            } else {
                badge.classList.add('bg-secondary');
            }
            
            document.getElementById('modalAvatar').textContent = nama.substring(0, 1).toUpperCase();
            
            modal.style.display = 'flex';
        });
    });
    
    if (closeModal) {
        closeModal.addEventListener('click', function() {
            modal.style.display = 'none';
        });
    }

    document.querySelectorAll('.btn-edit-role').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const key = this.getAttribute('data-key');
            const name = this.getAttribute('data-name');
            const desc = this.getAttribute('data-desc');
            const hierarchy = this.getAttribute('data-hierarchy');
            const permsRaw = this.getAttribute('data-perms');

            document.getElementById('edit_role_id').value = id;
            document.getElementById('edit_role_key').value = key;
            document.getElementById('edit_role_name').value = name;
            document.getElementById('edit_description').value = desc;

            let perms = [];
            try {
                perms = JSON.parse(permsRaw) || [];
            } catch (e) {
                perms = [];
            }

            document.querySelectorAll('.edit-perm-cb').forEach(cb => {
                const val = cb.value;
                const moduleKey = val.replace(/_(view|edit|delete)$/, '');
                cb.checked = perms.includes(val) || perms.includes('all') || perms.includes(moduleKey);
            });

            document.getElementById('editRoleModal').style.display = 'flex';
        });
    });

    document.querySelectorAll('.btn-copy-role').forEach(button => {
        button.addEventListener('click', function() {
            const key = this.getAttribute('data-key');
            const name = this.getAttribute('data-name');
            const desc = this.getAttribute('data-desc');
            const hierarchy = this.getAttribute('data-hierarchy');
            const permsRaw = this.getAttribute('data-perms');

            let perms = [];
            try {
                perms = JSON.parse(permsRaw) || [];
            } catch (e) {
                perms = [];
            }

            document.getElementById('role_name').value = name + ' (Salinan)';
            document.getElementById('role_key').value = key + '_copy';
            document.getElementById('description').value = desc ? 'Salinan dari role ' + name + ': ' + desc : 'Salinan dari role ' + name;

            document.querySelectorAll('#createRoleModal input[type="checkbox"]').forEach(cb => {
                const val = cb.value;
                const moduleKey = val.replace(/_(view|edit|delete)$/, '');
                cb.checked = perms.includes(val) || perms.includes('all') || perms.includes(moduleKey);
            });

            document.getElementById('createRoleModalHeader').innerHTML = '<i class="fa-solid fa-copy me-2 text-info"></i>Duplikat Role: ' + name;
            document.getElementById('createRoleModal').style.display = 'flex';
        });
    });

    const btnCreateRoleTrigger = document.getElementById('btnCreateRoleModalTrigger');
    if (btnCreateRoleTrigger) {
        btnCreateRoleTrigger.addEventListener('click', function() {
            document.getElementById('createRoleForm').reset();
            document.getElementById('createRoleModalHeader').innerHTML = '<i class="fa-solid fa-shield-halved me-2 text-primary"></i>Tambah Role Baru';
            document.querySelectorAll('#createRoleModal input[type="checkbox"]').forEach(cb => cb.checked = false);
            document.getElementById('createRoleModal').style.display = 'flex';
        });
    }
});
</script>

<?php
include_once __DIR__ . '/../layouts/footer.php';
?>
