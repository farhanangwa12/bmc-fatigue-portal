<?php
/**
 * @var array $user
 * @var array $roles
 * @var array $companies
 * @var array $departments
 * @var array $positions
 */
include_once __DIR__ . '/../layouts/header.php';
?>

<div class="content-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title mb-1"><i class="fa-solid fa-user-pen me-2 text-primary"></i>Edit User</h1>
        <p class="page-subtitle text-muted mb-0">Perbarui informasi akun, organisasi, dan hak akses untuk <strong><?= htmlspecialchars($user['nama_lengkap']); ?></strong></p>
    </div>
    <div>
        <a href="index.php?url=user/index" class="btn btn-outline-secondary rounded-pill px-4 py-2 fw-semibold shadow-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali
        </a>
    </div>
</div>

<!-- Success/Error Alerts -->
<?php if (!empty($_SESSION['user_error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
        <i class="fa-solid fa-circle-xmark me-2"></i>
        <span><?= htmlspecialchars($_SESSION['user_error']); ?></span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['user_error']); ?>
<?php endif; ?>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-body p-4 p-md-5">
        <form action="index.php?url=user/edit/<?= $user['id']; ?>" method="POST">
            <?= csrf_field(); ?>
            <div class="row g-4 mb-4">
                <!-- Section 1: Informasi Utama Akun -->
                <div class="col-12 border-bottom pb-2">
                    <h6 class="fw-bold text-primary mb-1 fs-6"><i class="fa-solid fa-id-badge me-2"></i>Informasi Utama Akun</h6>
                </div>

                <div class="col-12 col-md-6">
                    <label for="nama_lengkap" class="form-label fs-7 fw-semibold text-slate-900">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama_lengkap" id="nama_lengkap" class="form-control rounded-3 fs-7" value="<?= htmlspecialchars($user['nama_lengkap']); ?>" required autofocus>
                </div>

                <div class="col-12 col-md-6">
                    <label for="nik" class="form-label fs-7 fw-semibold text-slate-900">Nomor Induk Karyawan (NIK) <span class="text-danger">*</span></label>
                    <input type="text" name="nik" id="nik" class="form-control rounded-3 fs-7" value="<?= htmlspecialchars($user['nik']); ?>" required>
                </div>

                <div class="col-12 col-md-6">
                    <label for="password" class="form-label fs-7 fw-semibold text-slate-900">Password Baru (Opsional)</label>
                    <div class="position-relative">
                        <input type="password" name="password" id="password" class="form-control rounded-3 fs-7 pe-5" placeholder="Kosongkan jika tidak diubah...">
                        <i class="fa-solid fa-eye-slash toggle-password-btn text-muted opacity-50 position-absolute end-0 top-50 translate-middle-y me-3 cursor-pointer" data-target="password" title="Tampilkan / Sembunyikan Password"></i>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="role" class="form-label fs-7 fw-semibold text-slate-900">Hak Akses / Role <span class="text-danger">*</span></label>
                    <select name="role" id="role" class="form-select rounded-3 fs-7" required>
                        <?php 
                        $roleList = $roles ?? [];
                        if (empty($roleList)) {
                            $roleList = [
                                ['role_key' => 'karyawan', 'role_name' => 'Karyawan / Inspector'],
                                ['role_key' => 'safety_officer', 'role_name' => 'Safety Officer'],
                                ['role_key' => 'admin', 'role_name' => 'Admin Portal'],
                            ];
                            if ($_SESSION['role'] === 'super_admin') {
                                $roleList[] = ['role_key' => 'super_admin', 'role_name' => 'Super Admin'];
                            }
                        }
                        foreach ($roleList as $rOption): 
                            if ($rOption['role_key'] === 'super_admin' && $_SESSION['role'] !== 'super_admin') continue;
                        ?>
                            <option value="<?= htmlspecialchars($rOption['role_key']); ?>" <?= $user['role'] === $rOption['role_key'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($rOption['role_name']); ?> (<?= htmlspecialchars($rOption['role_key']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Section 2: Data Organisasi (Diambil dari Master Data) -->
                <div class="col-12 border-bottom pb-2 mt-4">
                    <h6 class="fw-bold text-primary mb-1 fs-6"><i class="fa-solid fa-sitemap me-2"></i>Data Perusahaan &amp; Jabatan (Master Data)</h6>
                </div>

                <!-- Perusahaan -->
                <div class="col-12 col-md-4">
                    <label for="perusahaan" class="form-label fs-7 fw-semibold text-slate-900">Perusahaan</label>
                    <select name="perusahaan" id="perusahaan" class="form-select rounded-3 fs-7">
                        <option value="">-- Pilih Perusahaan (Master Data) --</option>
                        <?php if (!empty($companies)): ?>
                            <?php foreach ($companies as $comp): ?>
                                <option value="<?= htmlspecialchars($comp['nama_perusahaan']); ?>" <?= (isset($user['perusahaan']) && $user['perusahaan'] === $comp['nama_perusahaan']) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($comp['nama_perusahaan']); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Departemen -->
                <div class="col-12 col-md-4">
                    <label for="departemen" class="form-label fs-7 fw-semibold text-slate-900">Departemen</label>
                    <select name="departemen" id="departemen" class="form-select rounded-3 fs-7">
                        <option value="">-- Pilih Departemen (Master Data) --</option>
                        <?php if (!empty($departments)): ?>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?= htmlspecialchars($dept['nama_departemen']); ?>" <?= (isset($user['departemen']) && $user['departemen'] === $dept['nama_departemen']) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($dept['nama_departemen']); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Jabatan -->
                <div class="col-12 col-md-4">
                    <label for="jabatan" class="form-label fs-7 fw-semibold text-slate-900">Jabatan</label>
                    <select name="jabatan" id="jabatan" class="form-select rounded-3 fs-7">
                        <option value="">-- Pilih Jabatan (Master Data) --</option>
                        <?php if (!empty($positions)): ?>
                            <?php foreach ($positions as $pos): ?>
                                <option value="<?= htmlspecialchars($pos['nama_jabatan']); ?>" <?= (isset($user['jabatan']) && $user['jabatan'] === $pos['nama_jabatan']) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($pos['nama_jabatan']); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
            </div>

            <div class="d-flex gap-3 justify-content-end pt-3 border-top">
                <a href="index.php?url=user/index" class="btn btn-outline-secondary rounded-pill px-4 py-2.5 fw-semibold">Batal</a>
                <button type="submit" class="btn btn-primary rounded-pill px-5 py-2.5 fw-bold shadow-sm">
                    <i class="fa-solid fa-floppy-disk me-2"></i>Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<?php
include_once __DIR__ . '/../layouts/footer.php';
?>
