<?php
/**
 * @var int|string $limit
 * @var int $page
 * @var int $totalPages
 * @var int $totalMembers
 * @var string $search
 * @var string $tab
 * @var int $activeCount
 * @var int $inactiveCount
 * @var array $members
 * @var string $message
 * @var string $error
 */
$tab = $tab ?? 'aktif';
$activeCount = $activeCount ?? 0;
$inactiveCount = $inactiveCount ?? 0;
include_once __DIR__ . '/../layouts/header.php';
?>

<div class="content-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title"><i class="fa-solid fa-users me-2 text-primary"></i>Member Management</h1>
        <p class="page-subtitle text-muted mb-0">Kelola data NIK, Nama Lengkap, Jabatan, Departemen, dan Perusahaan Karyawan / Inspektor</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="index.php?url=member/downloadTemplate" class="btn btn-outline-success rounded-pill fw-semibold shadow-sm btn-icon-expand" title="Unduh Template Excel (.xlsx)" aria-label="Template Excel">
            <i class="fa-solid fa-download"></i><span class="btn-expand-label">Template Excel</span>
        </a>
        <button type="button" class="btn btn-outline-primary rounded-pill fw-semibold shadow-sm btn-icon-expand" onclick="document.getElementById('importModal').style.display='flex'" title="Import Data Member (.xlsx)" aria-label="Import Excel">
            <i class="fa-solid fa-file-import"></i><span class="btn-expand-label">Import Excel</span>
        </button>
        <a href="index.php?url=member/export&tab=<?= urlencode($tab); ?>&search=<?= urlencode($search); ?>" class="btn btn-success rounded-pill fw-semibold shadow-sm btn-icon-expand" title="Export Data Member ke Excel (.xlsx)" aria-label="Export Excel">
            <i class="fa-solid fa-file-excel"></i><span class="btn-expand-label">Export Excel</span>
        </a>
        <a href="index.php?url=member/create" class="btn btn-primary rounded-pill fw-semibold shadow-sm btn-icon-expand" title="Tambah Member Baru" aria-label="Tambah Member Baru">
            <i class="fa-solid fa-user-plus"></i><span class="btn-expand-label">Tambah Member Baru</span>
        </a>
        <?php if (($_SESSION['role'] ?? '') === 'super_admin' && ($activeCount + $inactiveCount) > 0): ?>
            <form action="index.php?url=member/clearAll" method="POST" class="d-inline" onsubmit="return confirm('PERINGATAN: Anda yakin ingin MENGHAPUS SELURUH data Member Management (Aktif & Non-Aktif)? Tindakan ini tidak dapat dibatalkan.');">
                <button type="submit" class="btn btn-outline-danger rounded-pill fw-semibold shadow-sm btn-icon-expand" title="Kosongkan Semua Member" aria-label="Kosongkan Semua Member">
                    <i class="fa-solid fa-trash-can"></i><span class="btn-expand-label">Kosongkan Member</span>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Success/Error Alerts -->
<?php if (!empty($message)): ?>
    <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i> <?= htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert">
        <i class="fa-solid fa-circle-xmark me-2"></i> <?= htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Tab Navigation Status Member (Segmented Kompak) -->
<div class="mb-4">
    <div class="segmented-nav d-inline-flex flex-wrap align-items-center bg-white rounded-3 border shadow-sm p-1">
        <a href="index.php?url=member/index&tab=aktif<?= !empty($search) ? '&search=' . urlencode($search) : ''; ?><?= $limit != 10 ? '&limit=' . $limit : ''; ?>"
           class="segmented-tab-compact <?= $tab === 'aktif' ? 'active' : ''; ?>">
            <i class="fa-solid fa-user-check"></i><span>Member Aktif</span>
        </a>
        <div class="segmented-tab-divider"></div>
        <a href="index.php?url=member/index&tab=non_aktif<?= !empty($search) ? '&search=' . urlencode($search) : ''; ?><?= $limit != 10 ? '&limit=' . $limit : ''; ?>"
           class="segmented-tab-compact <?= $tab === 'non_aktif' ? 'active' : ''; ?>">
            <i class="fa-solid fa-user-slash"></i><span>Member Non-Aktif</span>
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <!-- Search and Limit Selector Row -->
    <div class="card-header bg-light border-bottom p-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="d-flex align-items-center gap-2">
            <span class="fs-8 text-secondary fw-semibold">Tampilkan:</span>
            <select id="limitSelector" class="form-select form-select-sm fw-semibold" style="width: 100px;">
                <option value="10" <?= $limit == 10 ? 'selected' : ''; ?>>10</option>
                <option value="20" <?= $limit == 20 ? 'selected' : ''; ?>>20</option>
                <option value="50" <?= $limit == 50 ? 'selected' : ''; ?>>50</option>
                <option value="100" <?= $limit == 100 ? 'selected' : ''; ?>>100</option>
                <option value="all" <?= $limit === 'all' ? 'selected' : ''; ?>>Semuanya</option>
            </select>
        </div>
        
        <div class="d-flex gap-2 align-items-center">
            <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Cari Nama, NIK, Jabatan, Departemen, Perusahaan..." value="<?= htmlspecialchars($search ?? ''); ?>" style="min-width: 280px;">
            <button id="searchButton" class="btn btn-primary btn-sm px-3 fw-semibold"><i class="fa-solid fa-magnifying-glass me-1"></i> Cari</button>
            <?php if (!empty($search)): ?>
                <a href="index.php?url=member/index&tab=<?= $tab; ?>&limit=<?= $limit; ?>" class="btn btn-outline-secondary btn-sm" title="Reset Pencarian"><i class="fa-solid fa-xmark"></i></a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light border-bottom">
                    <tr>
                        <th class="ps-4 py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 22%;">NAMA LENGKAP</th>
                        <th class="py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 14%;">NIK</th>
                        <th class="py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 14%;">JABATAN</th>
                        <th class="py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 14%;">DEPARTEMEN</th>
                        <th class="py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 16%;">PERUSAHAAN</th>
                        <th class="py-3 text-secondary text-uppercase fs-8 fw-bold" style="width: 8%;">STATUS</th>
                        <th class="pe-4 py-3 text-secondary text-uppercase fs-8 fw-bold text-end" style="width: 12%;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($members)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="fa-solid <?= $tab === 'aktif' ? 'fa-users' : 'fa-user-slash'; ?> fa-3x mb-3 text-secondary opacity-50 d-block"></i>
                                <?= $tab === 'aktif' ? 'Belum ada data member aktif. Gunakan tombol <strong>Tambah Member</strong> atau <strong>Import Excel</strong> di atas untuk menambahkan data.' : 'Tidak ada data member yang di-nonaktifkan.'; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($members as $m): ?>
                            <tr>
                                <td class="ps-4"><strong class="text-dark d-block mb-0"><?= htmlspecialchars($m['nama_lengkap']); ?></strong></td>
                                <td><code><?= htmlspecialchars($m['nik']); ?></code></td>
                                <td class="text-muted fs-7"><?= htmlspecialchars($m['jabatan'] ?: '-'); ?></td>
                                <td class="text-muted fs-7"><?= htmlspecialchars($m['departemen'] ?: '-'); ?></td>
                                <td class="text-muted fs-7"><?= htmlspecialchars($m['perusahaan'] ?: '-'); ?></td>
                                <td>
                                    <?php if (($m['status'] ?? 'aktif') === 'aktif'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-8">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1 fs-8">Non-Aktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-info btn-view-member btn-icon-expand btn-icon-expand-sm" title="Detail Member" aria-label="Detail"
                                                data-nama="<?= htmlspecialchars($m['nama_lengkap']); ?>"
                                                data-nik="<?= htmlspecialchars($m['nik']); ?>"
                                                data-jabatan="<?= htmlspecialchars($m['jabatan'] ?? '-'); ?>"
                                                data-departemen="<?= htmlspecialchars($m['departemen'] ?? '-'); ?>"
                                                data-perusahaan="<?= htmlspecialchars($m['perusahaan'] ?? '-'); ?>"
                                                data-created="<?= isset($m['created_at']) ? date('d F Y', strtotime($m['created_at'])) : '-'; ?>"
                                                data-status="<?= htmlspecialchars($m['status'] ?? 'aktif'); ?>">
                                            <i class="fa-solid fa-id-card"></i><span class="btn-expand-label">Detail</span>
                                        </button>
                                        
                                        <a href="index.php?url=member/edit/<?= $m['id']; ?>" class="btn btn-outline-warning btn-icon-expand btn-icon-expand-sm" title="Edit Member" aria-label="Edit">
                                            <i class="fa-solid fa-pen"></i><span class="btn-expand-label">Edit</span>
                                        </a>

                                        <?php if (($m['status'] ?? 'aktif') === 'aktif'): ?>
                                            <a href="index.php?url=member/toggleStatus/<?= $m['id']; ?>&tab=aktif" class="btn btn-outline-secondary btn-icon-expand btn-icon-expand-sm" title="Non-Aktifkan Member" aria-label="Nonaktifkan" onclick="return confirm('Non-aktifkan member <?= htmlspecialchars($m['nama_lengkap']); ?>? Member akan dipindahkan ke tab Member Non-Aktif.');">
                                                <i class="fa-solid fa-user-slash"></i><span class="btn-expand-label">Nonaktifkan</span>
                                            </a>
                                        <?php else: ?>
                                            <a href="index.php?url=member/toggleStatus/<?= $m['id']; ?>&tab=non_aktif" class="btn btn-outline-success btn-icon-expand btn-icon-expand-sm" title="Aktifkan Kembali Member" aria-label="Aktifkan" onclick="return confirm('Aktifkan kembali member <?= htmlspecialchars($m['nama_lengkap']); ?>? Member akan dipindahkan ke tab Member Aktif.');">
                                                <i class="fa-solid fa-user-check"></i><span class="btn-expand-label">Aktifkan</span>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if ($canDelete('member')): ?>
                                        <a href="index.php?url=member/delete/<?= $m['id']; ?>&tab=<?= $tab; ?>" class="btn btn-outline-danger btn-icon-expand btn-icon-expand-sm" title="Hapus Permanen Member" aria-label="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus member <?= htmlspecialchars($m['nama_lengkap']); ?> secara permanen?');">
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
    </div>

    <!-- Pagination Controls -->
    <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white border-top p-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="fs-8 text-muted">
                Menampilkan halaman <strong><?= $page; ?></strong> dari <strong><?= $totalPages; ?></strong> (Total: <strong><?= $totalMembers; ?></strong> member)
            </div>
            
            <div class="d-flex gap-1">
                <!-- First & Prev -->
                <?php if ($page > 1): ?>
                    <a href="index.php?url=member/index&tab=<?= $tab; ?>&limit=<?= $limit; ?>&page=1&search=<?= urlencode($search ?? ''); ?>" class="btn btn-outline-secondary btn-sm" title="Halaman Pertama"><i class="fa-solid fa-angles-left"></i></a>
                    <a href="index.php?url=member/index&tab=<?= $tab; ?>&limit=<?= $limit; ?>&page=<?= $page - 1; ?>&search=<?= urlencode($search ?? ''); ?>" class="btn btn-outline-secondary btn-sm" title="Halaman Sebelumnya"><i class="fa-solid fa-angle-left"></i></a>
                <?php else: ?>
                    <span class="btn btn-outline-secondary btn-sm disabled opacity-50"><i class="fa-solid fa-angles-left"></i></span>
                    <span class="btn btn-outline-secondary btn-sm disabled opacity-50"><i class="fa-solid fa-angle-left"></i></span>
                <?php endif; ?>

                <!-- Page numbers -->
                <?php 
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                for ($i = $startPage; $i <= $endPage; $i++): 
                ?>
                    <a href="index.php?url=member/index&tab=<?= $tab; ?>&limit=<?= $limit; ?>&page=<?= $i; ?>&search=<?= urlencode($search ?? ''); ?>" class="btn btn-sm <?= ($i === $page) ? 'btn-primary fw-bold' : 'btn-outline-secondary'; ?>">
                        <?= $i; ?>
                    </a>
                <?php endfor; ?>

                <!-- Next & Last -->
                <?php if ($page < $totalPages): ?>
                    <a href="index.php?url=member/index&tab=<?= $tab; ?>&limit=<?= $limit; ?>&page=<?= $page + 1; ?>&search=<?= urlencode($search ?? ''); ?>" class="btn btn-outline-secondary btn-sm" title="Halaman Berikutnya"><i class="fa-solid fa-angle-right"></i></a>
                    <a href="index.php?url=member/index&tab=<?= $tab; ?>&limit=<?= $limit; ?>&page=<?= $totalPages; ?>&search=<?= urlencode($search ?? ''); ?>" class="btn btn-outline-secondary btn-sm" title="Halaman Terakhir"><i class="fa-solid fa-angles-right"></i></a>
                <?php else: ?>
                    <span class="btn btn-outline-secondary btn-sm disabled opacity-50"><i class="fa-solid fa-angle-right"></i></span>
                    <span class="btn btn-outline-secondary btn-sm disabled opacity-50"><i class="fa-solid fa-angles-right"></i></span>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Detail Member -->
<div id="memberModal" class="custom-modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6); backdrop-filter: blur(5px); justify-content: center; align-items: center;">
    <div class="card border-0 shadow-sm rounded-4" style="position: relative; padding: 30px; max-width: 500px; width: 90%; margin: auto; animation: modalFadeIn 0.3s ease;">
        <button type="button" id="closeModal" aria-label="Tutup modal" style="position: absolute; right: 16px; top: 12px; background: transparent; border: 0; font-size: 24px; font-weight: bold; color: var(--text-muted); cursor: pointer; line-height: 1; padding: 4px 8px;">&times;</button>
        
        <div style="text-align: center; margin-bottom: 25px;">
            <div id="modalAvatar" style="display: inline-flex; align-items: center; justify-content: center; width: 70px; height: 70px; border-radius: 50%; background: var(--primary); color: white; font-size: 28px; font-weight: bold; margin-bottom: 15px;">
                M
            </div>
            <h2 id="modalNama" style="font-size: 20px; font-weight: 700; margin-bottom: 5px; color: var(--text-main);">Nama Lengkap</h2>
            <span class="badge badge-resolved" style="font-size: 11px; padding: 4px 10px;">MEMBER</span>
        </div>

        <div style="border-top: 1px solid var(--border-glass); padding-top: 20px;">
            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Nomor Induk Karyawan (NIK)</label>
                <div id="modalNik" style="font-size: 14px; font-weight: 500; font-family: monospace; background: rgba(0,0,0,0.1); padding: 6px 12px; border-radius: 6px; display: inline-block; color: var(--text-main);">
                    NIK
                </div>
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Jabatan</label>
                <div id="modalJabatan" style="font-size: 14px; font-weight: 500; color: var(--text-main);">
                    jabatan
                </div>
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Departemen</label>
                <div id="modalDepartemen" style="font-size: 14px; font-weight: 500; color: var(--text-main);">
                    departemen
                </div>
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Perusahaan / Subkontraktor</label>
                <div id="modalPerusahaan" style="font-size: 14px; font-weight: 500; color: var(--text-main);">
                    perusahaan
                </div>
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Status Member</label>
                <div id="modalStatus" style="font-size: 14px; font-weight: 500; color: var(--text-main);">
                    status
                </div>
            </div>
            
            <div style="margin-bottom: 0;">
                <label style="display: block; font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Terdaftar Sejak</label>
                <div id="modalCreated" style="font-size: 14px; font-weight: 500; color: var(--text-main);">
                    date
                </div>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="../public/css/member.css">

<script src="../public/js/member.js"></script>

<!-- Modal Import Excel -->
<div id="importModal" class="custom-modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6); backdrop-filter: blur(5px); justify-content: center; align-items: center;">
    <div class="card border-0 shadow-sm rounded-4" style="position: relative; padding: 30px; max-width: 520px; width: 90%; margin: auto; animation: modalFadeIn 0.3s ease;">
        <button type="button" onclick="document.getElementById('importModal').style.display='none'" aria-label="Tutup modal" style="position: absolute; right: 16px; top: 12px; background: transparent; border: 0; font-size: 24px; font-weight: bold; color: var(--text-muted); cursor: pointer; line-height: 1; padding: 4px 8px;">&times;</button>
        
        <h3 style="font-weight: 700; font-size: 18px; margin-bottom: 12px; color: var(--text-main);"><i class="fa-solid fa-file-excel" style="color: #217346; margin-right: 6px;"></i> Import Data Member</h3>
        
        <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 15px; line-height: 1.5;">
            Unggah berkas Excel (.xlsx) dengan 5 kolom standar: <strong>NIK</strong>, <strong>Nama Lengkap</strong>, <strong>Jabatan</strong>, <strong>Departemen</strong>, dan <strong>Perusahaan</strong>.
            <br>
            <a href="index.php?url=member/downloadTemplate" style="color: var(--primary); text-decoration: none; font-weight: 600; display: inline-block; margin-top: 8px;"><i class="fa-solid fa-download"></i> Unduh Template Excel (.xlsx)</a>
        </p>
        
        <form action="index.php?url=member/import" method="POST" enctype="multipart/form-data" id="importForm">
            <div class="form-group" style="margin-bottom: 18px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 13px; color: var(--text-main);">Pilih Berkas Excel (.xlsx)</label>
                <div id="dropZone" style="border: 2px dashed #cbd5e1; border-radius: 12px; padding: 30px 20px; text-align: center; background: #f8fafc; transition: all 0.3s ease; cursor: pointer; position: relative;">
                    <input type="file" name="excel_file" id="excel_file" accept=".xlsx" required style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 10;">
                    
                    <div id="dropZonePrompt" style="display: flex; flex-direction: column; align-items: center; gap: 10px; pointer-events: none;">
                        <i class="fa-solid fa-cloud-arrow-up" style="font-size: 36px; color: var(--primary); opacity: 0.8; transition: all 0.3s ease;"></i>
                        <span style="font-size: 13px; color: var(--text-main); font-weight: 600;">Tarik & lepas berkas Excel di sini</span>
                        <span style="font-size: 12px; color: var(--text-muted);">atau klik untuk memilih berkas Template / hasil Export (.xlsx)</span>
                    </div>

                    <div id="dropZoneFile" style="display: none; flex-direction: column; align-items: center; gap: 10px; pointer-events: none;">
                        <i class="fa-solid fa-file-excel" style="font-size: 40px; color: #217346;"></i>
                        <span id="fileNameDisplay" style="font-size: 13px; color: var(--text-main); font-weight: 600; word-break: break-all; padding: 0 10px;"></span>
                        <span id="fileSizeDisplay" style="font-size: 12px; color: var(--text-muted);"></span>
                    </div>
                </div>
            </div>

            <div class="mb-3 p-3 rounded-3 border bg-light">
                <label class="form-label fw-semibold mb-2 d-block" style="font-size: 13px;">Jika NIK sudah terdaftar di sistem:</label>
                <div class="form-check mb-1">
                    <input class="form-check-input" type="radio" name="import_mode" id="importModeSkip" value="skip" checked>
                    <label class="form-check-label" for="importModeSkip" style="font-size: 13px;">Lewati baris tersebut (hanya tambah member baru)</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="import_mode" id="importModeUpdate" value="update">
                    <label class="form-check-label" for="importModeUpdate" style="font-size: 13px;">Perbarui data member (Nama, Jabatan, Departemen, Perusahaan)</label>
                </div>
            </div>
            
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('importModal').style.display='none'">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-upload me-1"></i> Import Data
                </button>
            </div>
        </form>
    </div>
</div>


<?php
include_once __DIR__ . '/../layouts/footer.php';
?>
