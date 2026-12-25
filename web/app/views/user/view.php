<?php
include_once __DIR__ . '/../layouts/header.php';

$role_badge = 'badge-pending';
if ($user['role'] === 'admin') {
    $role_badge = 'badge-resolved';
} elseif ($user['role'] === 'super_admin') {
    $role_badge = 'badge-resolved';
    $user['role'] = 'SUPER ADMIN';
} elseif ($user['role'] === 'safety_officer') {
    $role_badge = 'badge-investigating';
}
?>

<div class="content-header">
    <div class="content-title">
        <h1 class="page-title"><i class="fa-solid fa-user me-2 text-primary"></i>Detail User</h1>
        <p class="page-subtitle">Informasi profil dan hak akses pengguna</p>
    </div>
    <div>
        <a href="index.php?url=user/index" class="btn btn-secondary rounded-pill px-3 py-2 fw-semibold shadow-sm">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali</span>
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4" style="padding: 30px; max-width: 600px; margin: 0 auto;">
    <div style="text-align: center; margin-bottom: 30px;">
        <div style="display: inline-flex; align-items: center; justify-content: center; width: 80px; height: 80px; border-radius: 50%; background: var(--primary); color: white; font-size: 32px; font-weight: bold; margin-bottom: 15px;">
            <?= strtoupper(substr($user['nama_lengkap'], 0, 1)); ?>
        </div>
        <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 5px;"><?= htmlspecialchars($user['nama_lengkap']); ?></h2>
        <span class="badge <?= $role_badge; ?>" style="font-size: 12px; padding: 4px 10px;">
            <?= htmlspecialchars(strtoupper(str_replace('_', ' ', $user['role']))); ?>
        </span>
    </div>

    <div style="border-top: 1px solid var(--border-glass); padding-top: 20px;">
        <div style="margin-bottom: 15px;">
            <label style="display: block; font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">Nomor Induk Karyawan (NIK)</label>
            <div style="font-size: 15px; font-weight: 500; font-family: monospace; background: rgba(0,0,0,0.1); padding: 8px 12px; border-radius: 6px; display: inline-block;">
                <?= htmlspecialchars($user['nik']); ?>
            </div>
        </div>

        <div style="margin-bottom: 15px;">
            <label style="display: block; font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">Username (Login)</label>
            <div style="font-size: 15px; font-weight: 500;">
                <?= htmlspecialchars($user['username']); ?>
            </div>
        </div>
        
        <div style="margin-bottom: 15px;">
            <label style="display: block; font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">Terdaftar Sejak</label>
            <div style="font-size: 15px; font-weight: 500;">
                <?= isset($user['created_at']) ? date('d F Y', strtotime($user['created_at'])) : '-'; ?>
            </div>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../layouts/footer.php';
?>
