<?php
$member      = $member      ?? [];
$positions   = $positions   ?? [];
$departments = $departments ?? [];
$companies   = $companies   ?? [];

include_once __DIR__ . '/../layouts/header.php';

$currPosition   = $member['jabatan'] ?? '';
$currDepartment = $member['departemen'] ?? '';
$currCompany    = $member['perusahaan'] ?? '';
?>

<div class="content-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title fs-3 fw-bold text-slate-900 mb-1" style="color: #0f172a;">
            <i class="fa-solid fa-user-pen text-primary me-2"></i>Edit Data Member
        </h1>
        <p class="page-subtitle text-muted mb-0" style="color: #64748b; font-size: 14px;">
            Perbarui data karyawan / inspektor untuk validasi laporan OHS
        </p>
    </div>
    <div>
        <a href="index.php?url=member/index" class="btn btn-outline-secondary rounded-pill px-3 py-2 fw-semibold shadow-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali
        </a>
    </div>
</div>

<!-- Alerts -->
<?php if (!empty($_SESSION['member_error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
        <i class="fa-solid fa-circle-xmark me-2"></i><?= htmlspecialchars($_SESSION['member_error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['member_error']); ?>
<?php endif; ?>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4" style="max-width: 950px; margin: 0 auto;">
    <div class="card-body p-4 p-md-5">
        <form action="index.php?url=member/edit/<?= $member['id']; ?>" method="POST">
            <div class="row g-3 mb-4">
                <!-- Nama Lengkap -->
                <div class="col-md-6">
                    <label for="nama_lengkap" class="form-label fw-semibold fs-7 text-dark">
                        Nama Lengkap <span class="text-danger">*</span>
                    </label>
                    <input type="text" name="nama_lengkap" id="nama_lengkap" class="form-control" 
                           value="<?= htmlspecialchars($member['nama_lengkap']); ?>" placeholder="Contoh: Budi Luhur" required autofocus>
                </div>

                <!-- NIK -->
                <div class="col-md-6">
                    <label for="nik" class="form-label fw-semibold fs-7 text-dark">
                        Nomor Induk Karyawan (NIK) <span class="text-danger">*</span>
                    </label>
                    <input type="text" name="nik" id="nik" class="form-control" 
                           value="<?= htmlspecialchars($member['nik']); ?>" placeholder="Contoh: BMC-EMP-055" required>
                </div>

                <!-- Jabatan (Pure Dropdown) -->
                <div class="col-md-6">
                    <label for="jabatan" class="form-label fw-semibold fs-7 text-dark">
                        Jabatan <span class="text-muted fw-normal fs-8">(Pilih dari Pengaturan)</span>
                    </label>
                    <?php $posFound = false; ?>
                    <select name="jabatan" id="jabatan" class="form-select">
                        <option value="">-- Pilih Jabatan --</option>
                        <?php if (!empty($positions)): ?>
                            <?php foreach ($positions as $p): ?>
                                <?php 
                                $isSel = ($currPosition === $p['nama_jabatan']);
                                if ($isSel) $posFound = true;
                                ?>
                                <option value="<?= htmlspecialchars($p['nama_jabatan']); ?>" <?= $isSel ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($p['nama_jabatan']); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if (!empty($currPosition) && !$posFound): ?>
                            <option value="<?= htmlspecialchars($currPosition); ?>" selected>
                                <?= htmlspecialchars($currPosition); ?> (Tersimpan)
                            </option>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Departemen (Pure Dropdown) -->
                <div class="col-md-6">
                    <label for="departemen" class="form-label fw-semibold fs-7 text-dark">
                        Departemen <span class="text-muted fw-normal fs-8">(Pilih dari Pengaturan)</span>
                    </label>
                    <?php $deptFound = false; ?>
                    <select name="departemen" id="departemen" class="form-select">
                        <option value="">-- Pilih Departemen --</option>
                        <?php if (!empty($departments)): ?>
                            <?php foreach ($departments as $d): ?>
                                <?php 
                                $isSel = ($currDepartment === $d['nama_departemen']);
                                if ($isSel) $deptFound = true;
                                ?>
                                <option value="<?= htmlspecialchars($d['nama_departemen']); ?>" <?= $isSel ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($d['nama_departemen']); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if (!empty($currDepartment) && !$deptFound): ?>
                            <option value="<?= htmlspecialchars($currDepartment); ?>" selected>
                                <?= htmlspecialchars($currDepartment); ?> (Tersimpan)
                            </option>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Perusahaan (Pure Dropdown) -->
                <div class="col-12">
                    <label for="perusahaan" class="form-label fw-semibold fs-7 text-dark">
                        <i class="fa-solid fa-building text-primary me-1"></i>
                        Perusahaan / Subkontraktor <span class="text-muted fw-normal fs-8">(Pilih dari Pengaturan)</span>
                    </label>
                    <?php $compFound = false; ?>
                    <select name="perusahaan" id="perusahaan" class="form-select">
                        <option value="">-- Pilih Perusahaan / Subkontraktor --</option>
                        <?php if (!empty($companies)): ?>
                            <?php foreach ($companies as $c): ?>
                                <?php 
                                $isSel = ($currCompany === $c['nama_perusahaan']);
                                if ($isSel) $compFound = true;
                                ?>
                                <option value="<?= htmlspecialchars($c['nama_perusahaan']); ?>" <?= $isSel ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($c['nama_perusahaan']); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if (!empty($currCompany) && !$compFound): ?>
                            <option value="<?= htmlspecialchars($currCompany); ?>" selected>
                                <?= htmlspecialchars($currCompany); ?> (Tersimpan)
                            </option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>

            <!-- Info box -->
            <div class="p-3 bg-light rounded-3 border mb-4 d-flex gap-3 align-items-start">
                <i class="fa-solid fa-circle-info text-primary mt-1"></i>
                <div class="fs-7 text-muted leading-relaxed">
                    Pilihan <strong>Jabatan</strong>, <strong>Departemen</strong>, dan <strong>Perusahaan</strong> dikelola secara terpusat melalui menu <a href="index.php?url=setting/index" class="fw-semibold text-primary">Settings / Pengaturan Sistem</a>.
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="index.php?url=member/index" class="btn btn-secondary rounded-pill px-4">Batal</a>
                <button type="submit" class="btn btn-primary rounded-pill px-4">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<?php
include_once __DIR__ . '/../layouts/footer.php';
?>
