<?php
include_once __DIR__ . '/../layouts/header.php';
?>

<div class="content-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title"><i class="fa-solid fa-user-circle me-2 text-primary"></i>Profil Saya</h1>
        <p class="page-subtitle text-muted mb-0">Kelola data diri, informasi organisasi, dan keamanan password akun Anda</p>
    </div>
    <div class="d-flex gap-2">
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 fw-bold">
            <i class="fa-solid fa-shield-halved me-1"></i>
            <?= htmlspecialchars(strtoupper(str_replace('_', ' ', $user['role'] ?? 'USER'))); ?>
        </span>
    </div>
</div>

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

<div class="row g-4">
    <!-- Kartu 1: Data Diri & Organisasi -->
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 h-100">
            <div class="card-body p-4">
                <h2 class="card-title mb-1"><i class="fa-solid fa-id-card me-2 text-primary"></i>Data Diri &amp; Organisasi</h2>
                <p class="text-muted mb-4"><small>Anda hanya dapat mengubah Nama Lengkap; NIK dan data organisasi dikelola oleh Admin.</small></p>

                <form action="index.php?url=profile/updateProfile" method="POST">
                    <?= csrf_field(); ?>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="prof_nama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama_lengkap" id="prof_nama" class="form-control" value="<?= htmlspecialchars($user['nama_lengkap'] ?? ''); ?>" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="prof_nik" class="form-label">NIK / Username Login</label>
                            <input type="text" id="prof_nik" class="form-control bg-light text-muted" value="<?= htmlspecialchars($user['nik'] ?? ''); ?>" readonly tabindex="-1">
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="prof_perusahaan" class="form-label">Perusahaan</label>
                            <input type="text" id="prof_perusahaan" class="form-control bg-light text-muted" value="<?= htmlspecialchars($user['perusahaan'] ?: '-'); ?>" readonly tabindex="-1">
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="prof_departemen" class="form-label">Departemen</label>
                            <input type="text" id="prof_departemen" class="form-control bg-light text-muted" value="<?= htmlspecialchars($user['departemen'] ?: '-'); ?>" readonly tabindex="-1">
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="prof_jabatan" class="form-label">Jabatan</label>
                            <input type="text" id="prof_jabatan" class="form-control bg-light text-muted" value="<?= htmlspecialchars($user['jabatan'] ?: '-'); ?>" readonly tabindex="-1">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mt-4 pt-2 border-top">
                        <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold shadow-sm">
                            <i class="fa-solid fa-floppy-disk me-2"></i>Simpan Data Diri
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Kartu 2: Ubah Password -->
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 h-100">
            <div class="card-body p-4">
                <h2 class="card-title mb-1"><i class="fa-solid fa-key me-2 text-warning"></i>Ubah Password</h2>
                <p class="text-muted mb-4"><small>Gunakan minimal 6 karakter kombinasi huruf &amp; angka.</small></p>

                <form action="index.php?url=profile/updatePassword" method="POST">
                    <?= csrf_field(); ?>
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Password Saat Ini <span class="text-danger">*</span></label>
                        <div class="position-relative">
                            <input type="password" name="current_password" id="current_password" class="form-control pe-5" placeholder="Masukkan password lama..." required>
                            <i class="fa-solid fa-eye-slash toggle-password-btn text-muted opacity-50 position-absolute end-0 top-50 translate-middle-y me-3 cursor-pointer" data-target="current_password" title="Tampilkan / Sembunyikan Password"></i>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label">Password Baru <span class="text-danger">*</span></label>
                        <div class="position-relative">
                            <input type="password" name="new_password" id="new_password" class="form-control pe-5" placeholder="Minimal 6 karakter..." minlength="6" required>
                            <i class="fa-solid fa-eye-slash toggle-password-btn text-muted opacity-50 position-absolute end-0 top-50 translate-middle-y me-3 cursor-pointer" data-target="new_password" title="Tampilkan / Sembunyikan Password"></i>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                        <div class="position-relative">
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control pe-5" placeholder="Ulangi password baru..." minlength="6" required>
                            <i class="fa-solid fa-eye-slash toggle-password-btn text-muted opacity-50 position-absolute end-0 top-50 translate-middle-y me-3 cursor-pointer" data-target="confirm_password" title="Tampilkan / Sembunyikan Password"></i>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end pt-2 border-top">
                        <button type="submit" class="btn btn-warning text-dark rounded-pill px-4 py-2 fw-semibold shadow-sm">
                            <i class="fa-solid fa-lock me-2"></i>Perbarui Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>
