<?php
$cur_tab  = $_GET['tab'] ?? 'app';
if (!in_array($cur_tab, ['app', 'storage', 'email'])) {
    $cur_tab = 'app';
}

include_once __DIR__ . '/../layouts/header.php';
?>

<div class="content-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title"><i class="fa-solid fa-gear me-2 text-primary"></i>Pengaturan Sistem</h1>
        <p class="page-subtitle text-muted mb-0">
            Kelola identitas aplikasi, logo perusahaan, serta konfigurasi penyimpanan portal K3
        </p>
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

<!-- Tab Navigation Segmented Kompak (Settings Only) -->
<div class="mb-4">
    <div class="setting-segmented-nav d-inline-flex flex-wrap align-items-center bg-white rounded-3 border shadow-sm p-1">
        <a href="index.php?url=setting/index&tab=app"
           class="setting-tab-compact <?= $cur_tab === 'app' ? 'active' : ''; ?>">
            <i class="fa-solid fa-sliders"></i><span>Pengaturan Aplikasi</span>
        </a>
        <div class="setting-tab-divider"></div>
        <a href="index.php?url=setting/index&tab=storage"
           class="setting-tab-compact <?= $cur_tab === 'storage' ? 'active' : ''; ?>">
            <i class="fa-solid fa-cloud-arrow-up"></i><span>Pengaturan Penyimpanan</span>
        </a>
        <div class="setting-tab-divider"></div>
        <a href="index.php?url=setting/index&tab=email"
           class="setting-tab-compact <?= $cur_tab === 'email' ? 'active' : ''; ?>">
            <i class="fa-solid fa-envelope-open-text"></i><span>Pengaturan Email (SMTP)</span>
        </a>
    </div>
</div>

<!-- Tab: Pengaturan Aplikasi -->
<?php if ($cur_tab === 'app'): ?>
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 p-4 p-md-5 bg-white" style="max-width: 800px;">
    <form action="index.php?url=setting/save&tab=app" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="form_type" value="app">

        <div class="setting-section-label">
            <i class="fa-solid fa-id-card"></i> Identitas Aplikasi
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label for="app_name_short">
                    <i class="fa-solid fa-tag" style="color: var(--primary); margin-right: 6px;"></i>
                    Nama Aplikasi (Singkat)
                </label>
                <input type="text" name="app_name_short" id="app_name_short" class="form-control"
                       value="<?= htmlspecialchars($settings['app_name_short'] ?? ''); ?>"
                       placeholder="Contoh: BMC PORTAL" required>
                <small class="field-hint">Untuk tab browser &amp; sidebar</small>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="app_name_long">
                    <i class="fa-solid fa-tags" style="color: var(--primary); margin-right: 6px;"></i>
                    Nama Aplikasi (Panjang)
                </label>
                <input type="text" name="app_name_long" id="app_name_long" class="form-control"
                       value="<?= htmlspecialchars($settings['app_name_long'] ?? ''); ?>"
                       placeholder="Contoh: Occupational Health &amp; Safety Portal" required>
                <small class="field-hint">Untuk header form &amp; footer</small>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="company_name_short">
                    <i class="fa-solid fa-building" style="color: var(--primary); margin-right: 6px;"></i>
                    Nama Perusahaan (Singkat)
                </label>
                <input type="text" name="company_name_short" id="company_name_short" class="form-control"
                       value="<?= htmlspecialchars($settings['company_name_short'] ?? ''); ?>"
                       placeholder="Contoh: BMC" required>
                <small class="field-hint">Untuk tab browser</small>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="company_name_long">
                    <i class="fa-solid fa-building-flag" style="color: var(--primary); margin-right: 6px;"></i>
                    Nama Perusahaan (Panjang)
                </label>
                <input type="text" name="company_name_long" id="company_name_long" class="form-control"
                       value="<?= htmlspecialchars($settings['company_name_long'] ?? ''); ?>"
                       placeholder="Contoh: BMC Project" required>
                <small class="field-hint">Untuk halaman utama</small>
            </div>
        </div>

        <div class="setting-section-label" style="margin-top: 8px;">
            <i class="fa-solid fa-image"></i> Logo Perusahaan
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 28px;">
            <!-- Current Logo Preview -->
            <div style="text-align: center; padding: 20px; border: 1px dashed var(--border-glass); border-radius: 12px; background: rgba(0,0,0,0.05);">
                <label style="display: block; font-size: 12px; font-weight: 700; margin-bottom: 14px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.4px;">Logo Saat Ini</label>
                <?php if (!empty($settings['logo_path'])): ?>
                    <div style="display: inline-block; padding: 10px; border-radius: 12px; background: var(--bg-card); border: 1px solid var(--border-glass);">
                        <img src="<?= htmlspecialchars($settings['logo_path']); ?>" alt="Company Logo"
                             style="max-height: 60px; max-width: 180px; object-fit: contain; display: block;">
                    </div>
                    <div style="margin-top: 12px;">
                        <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; color: var(--accent-hazard); cursor: pointer;">
                            <input type="checkbox" name="remove_logo" value="1" style="accent-color: var(--accent-hazard);">
                            <i class="fa-solid fa-trash-can" style="font-size: 11px;"></i> Hapus logo
                        </label>
                    </div>
                <?php else: ?>
                    <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 12px; background: var(--bg-card); border: 1px dashed var(--border-glass); color: var(--text-muted);">
                        <i class="fa-solid fa-image" style="font-size: 24px; opacity: 0.3;"></i>
                    </div>
                    <p style="font-size: 11px; color: var(--text-muted); margin-top: 10px; opacity: 0.6;">Belum ada logo</p>
                <?php endif; ?>
            </div>

            <!-- Upload Logo Baru -->
            <div class="form-group" style="margin-bottom: 0;">
                <label style="display: block; font-size: 12px; font-weight: 700; margin-bottom: 14px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.4px;">Upload Logo Baru (Khusus Gambar)</label>
                
                <div id="logo-dropzone" class="upload-dropzone">
                    <div class="dz-content" id="dz-default" style="text-align: center; padding: 10px; pointer-events: none;">
                        <i class="fa-solid fa-cloud-arrow-up" style="font-size: 32px; color: var(--primary); margin-bottom: 8px; display: block; transition: transform 0.2s;"></i>
                        <span style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 4px; color: var(--text-main);">Pilih atau Tarik file logo gambar ke sini</span>
                        <span style="font-size: 11px; color: var(--text-muted); opacity: 0.8;">Format Gambar: PNG, JPG, JPEG, SVG, WebP (Maks: 2MB)</span>
                    </div>
                    <div class="dz-content" id="dz-preview" style="display: none; text-align: center; padding: 10px; width: 100%;">
                        <div style="display: inline-block; padding: 8px 16px; border-radius: 10px; background: #ffffff; border: 1px solid var(--border-glass); margin-bottom: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                            <img id="logo-preview-img" src="" alt="Preview Logo" style="max-height: 55px; max-width: 170px; object-fit: contain; display: block; margin: auto;">
                        </div>
                        <p id="dz-filename" style="margin: 0 0 8px; font-size: 12px; font-weight: 600; color: var(--text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 220px; margin-left: auto; margin-right: auto;"></p>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="resetLogoUpload(event)" style="font-size: 11px; padding: 3px 12px; margin: 0 auto; display: inline-flex; align-items: center; gap: 4px; z-index: 10; position: relative;">
                            <i class="fa-solid fa-xmark"></i> Ganti Berkas
                        </button>
                    </div>
                    <input type="file" name="logo" id="logo" accept="image/png,image/jpeg,image/jpg,image/svg+xml,image/webp,.png,.jpg,.jpeg,.svg,.webp" class="dz-file-input">
                </div>
            </div>
        </div>

        <div class="setting-form-footer">
            <a href="index.php?url=dashboard/index" class="btn btn-secondary" style="width: 120px;">Batal</a>
            <button type="submit" class="btn btn-primary" style="width: 200px;">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Simpan Pengaturan</span>
            </button>
        </div>
    </form>
</div>

<!-- Tab: Pengaturan Penyimpanan -->
<?php elseif ($cur_tab === 'storage'): ?>
<?php
$cur_provider = $settings['storage_provider'] ?? 'local';
$cur_config   = !empty($settings['storage_config']) ? json_decode($settings['storage_config'], true) : [];
$provider_list = [
    'local' => [
        'name' => 'Penyimpanan Lokal Server',
        'icon' => 'fa-solid fa-hard-drive',
        'color' => '#64748b'
    ],
    'onedrive_biz' => [
        'name' => 'OneDrive for Business (Microsoft 365)',
        'icon' => 'fa-brands fa-microsoft',
        'color' => '#0078d4'
    ],
    'sharepoint' => [
        'name' => 'SharePoint Online Document Library',
        'icon' => 'fa-solid fa-cloud',
        'color' => '#036c70'
    ],
    'onedrive_personal' => [
        'name' => 'OneDrive Personal',
        'icon' => 'fa-solid fa-cloud-arrow-up',
        'color' => '#0284c7'
    ],
    'google_drive' => [
        'name' => 'Google Drive (Service Account API)',
        'icon' => 'fa-brands fa-google-drive',
        'color' => '#4285F4'
    ]
];
$selected_meta = $provider_list[$cur_provider] ?? $provider_list['local'];
?>
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 p-4 p-md-5 bg-white" style="max-width: 960px;">
    <form action="index.php?url=setting/save&tab=storage" method="POST">
        <input type="hidden" name="form_type" value="storage">

        <div class="setting-section-label">
            <i class="fa-solid fa-server text-primary"></i> Lokasi Penyimpanan Lampiran &amp; Dokumen
        </div>

        <div class="mb-4" style="max-width: 540px;">
            <label class="form-label fw-bold text-dark fs-7 mb-2">
                <i class="fa-solid fa-cloud-arrow-up text-primary me-1"></i> Pilih Provider / Lokasi Penyimpanan
            </label>
            <input type="hidden" name="storage_provider" id="storage_provider_input" value="<?= htmlspecialchars($cur_provider); ?>">
            
            <div class="dropdown">
                <button class="btn bg-white border border-secondary-subtle rounded-3 shadow-sm dropdown-toggle w-100 d-flex align-items-center justify-content-between py-2.5 px-3 fs-6 text-dark" 
                        type="button" id="dropdownProviderBtn" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="d-flex align-items-center gap-2" id="selectedProviderDisplay">
                        <i class="<?= $selected_meta['icon']; ?>" style="color: <?= $selected_meta['color']; ?>; font-size: 18px; width: 22px; text-align: center;"></i>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($selected_meta['name']); ?></span>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-start shadow border-light-subtle rounded-3 w-100 py-1" aria-labelledby="dropdownProviderBtn" style="min-width: 100%;">
                    <?php foreach ($provider_list as $pkey => $pdata): ?>
                    <li>
                        <a class="dropdown-item py-2.5 px-3 d-flex align-items-center justify-content-between <?= $cur_provider === $pkey ? 'active bg-primary-subtle text-primary fw-bold' : 'text-dark'; ?>" 
                           href="javascript:void(0)" 
                           onclick="chooseStorageProvider('<?= $pkey; ?>', '<?= addslashes($pdata['name']); ?>', '<?= $pdata['icon']; ?>', '<?= $pdata['color']; ?>', this)">
                            <span class="d-flex align-items-center gap-2.5">
                                <i class="<?= $pdata['icon']; ?>" style="color: <?= $pdata['color']; ?>; font-size: 17px; width: 22px; text-align: center;"></i>
                                <span><?= htmlspecialchars($pdata['name']); ?></span>
                            </span>
                            <?php if ($cur_provider === $pkey): ?>
                                <i class="fa-solid fa-check text-primary fs-7 item-check-icon"></i>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <small class="field-hint text-muted mt-1">Pilih destinasi penyimpanan untuk seluruh lampiran laporan dan dokumen K3.</small>
        </div>

        <!-- Panel 1: Konfigurasi Lokal -->
        <div id="panel-storage-local" class="storage-cfg-panel mb-4" style="<?= $cur_provider === 'local' ? '' : 'display: none;'; ?>">
            <div class="alert alert-info border-0 rounded-4 p-3 d-flex align-items-center gap-3">
                <i class="fa-solid fa-circle-info fs-4 text-info"></i>
                <div class="fs-7 text-dark">
                    <strong>Mode Penyimpanan Lokal:</strong> Berkas lampiran laporan (Hazard, Near Miss, Incident) dan dokumen K3 akan disimpan langsung di direktori server portal (<code>public/uploads/</code>).
                </div>
            </div>
        </div>

        <!-- Panel 2: Konfigurasi OneDrive Bisnis -->
        <div id="panel-storage-onedrive_biz" class="storage-cfg-panel mb-4" style="<?= $cur_provider === 'onedrive_biz' ? '' : 'display: none;'; ?>">
            <div class="card border border-light-subtle rounded-4 p-4 bg-light mb-3">
                <h6 class="fw-bold mb-3 text-dark"><i class="fa-brands fa-microsoft text-primary me-2"></i>Konfigurasi OneDrive for Business (Microsoft 365)</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7 text-dark">Application / Client ID <span class="text-danger">*</span></label>
                        <input type="text" name="od_client_id" class="form-control bg-white"
                               value="<?= htmlspecialchars($cur_provider === 'onedrive_biz' ? ($cur_config['client_id'] ?? '') : ''); ?>"
                               placeholder="Contoh: 12345678-abcd-1234-abcd-123456789abc">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7 text-dark">Directory / Tenant ID <span class="text-danger">*</span></label>
                        <input type="text" name="od_tenant_id" class="form-control bg-white"
                               value="<?= htmlspecialchars($cur_provider === 'onedrive_biz' ? ($cur_config['tenant_id'] ?? '') : ''); ?>"
                               placeholder="Contoh: 87654321-dcba-4321-dcba-987654321cba">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7 text-dark">Client Secret Value <span class="text-danger">*</span></label>
                        <div class="position-relative">
                            <input type="password" name="od_client_secret" id="od_client_secret_biz" class="form-control bg-white pe-5"
                                   value="<?= htmlspecialchars($cur_provider === 'onedrive_biz' ? ($cur_config['client_secret'] ?? '') : ''); ?>"
                                   placeholder="Client secret value dari Azure Portal" style="padding-right: 42px !important;">
                            <button type="button" class="btn border-0 position-absolute end-0 top-50 translate-middle-y me-1 text-muted" 
                                    onclick="togglePasswordVisibility('od_client_secret_biz', this)" style="z-index: 10; background: transparent;" title="Tampilkan / Sembunyikan Secret">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7 text-dark">Target Folder Path <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="text" name="od_folder_path" class="form-control bg-white"
                               value="<?= htmlspecialchars($cur_provider === 'onedrive_biz' ? ($cur_config['folder_path'] ?? '') : ''); ?>"
                               placeholder="Contoh: /Portal OHS">
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel 3: Konfigurasi SharePoint Online -->
        <div id="panel-storage-sharepoint" class="storage-cfg-panel mb-4" style="<?= $cur_provider === 'sharepoint' ? '' : 'display: none;'; ?>">
            <div class="card border border-light-subtle rounded-4 p-4 bg-light mb-3">
                <h6 class="fw-bold mb-3 text-dark"><i class="fa-solid fa-cloud text-success me-2"></i>Konfigurasi SharePoint Online Library</h6>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold fs-7 text-dark">SharePoint Site URL <span class="text-danger">*</span></label>
                        <input type="text" name="sp_site_url" class="form-control bg-white"
                               value="<?= htmlspecialchars($cur_config['site_url'] ?? ''); ?>"
                               placeholder="Contoh: https://perusahaan.sharepoint.com/sites/SafetyPortal">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold fs-7 text-dark">Document Library Name <span class="text-danger">*</span></label>
                        <input type="text" name="sp_library" class="form-control bg-white"
                               value="<?= htmlspecialchars($cur_config['library'] ?? ''); ?>"
                               placeholder="Contoh: Documents atau Dokumen K3">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold fs-7 text-dark">Client ID <span class="text-danger">*</span></label>
                        <input type="text" name="sp_client_id" class="form-control bg-white"
                               value="<?= htmlspecialchars($cur_config['client_id'] ?? ''); ?>"
                               placeholder="Azure App Client ID">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold fs-7 text-dark">Tenant ID <span class="text-danger">*</span></label>
                        <input type="text" name="sp_tenant_id" class="form-control bg-white"
                               value="<?= htmlspecialchars($cur_config['tenant_id'] ?? ''); ?>"
                               placeholder="Azure Directory Tenant ID">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold fs-7 text-dark">Client Secret <span class="text-danger">*</span></label>
                        <div class="position-relative">
                            <input type="password" name="sp_client_secret" id="sp_client_secret_input" class="form-control bg-white pe-5"
                                   value="<?= htmlspecialchars($cur_config['client_secret'] ?? ''); ?>"
                                   placeholder="Client Secret Value" style="padding-right: 42px !important;">
                            <button type="button" class="btn border-0 position-absolute end-0 top-50 translate-middle-y me-1 text-muted" 
                                    onclick="togglePasswordVisibility('sp_client_secret_input', this)" style="z-index: 10; background: transparent;" title="Tampilkan / Sembunyikan Secret">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="mt-3 p-3 bg-white rounded-3 border border-secondary-subtle fs-7 text-dark">
                    <i class="fa-solid fa-circle-info text-primary me-1"></i>
                    <strong>Catatan Otomatisasi SharePoint:</strong> Saat Anda menekan tombol <strong>Simpan Konfigurasi</strong>, sistem akan menguji autentikasi Microsoft Graph API dan otomatis membuat folder sesuai dengan <strong>Document Library Name</strong> (misal: <code>Portal OHS</code>) pada SharePoint Anda.
                </div>
            </div>
        </div>

        <!-- Panel 4: Konfigurasi OneDrive Personal -->
        <div id="panel-storage-onedrive_personal" class="storage-cfg-panel mb-4" style="<?= $cur_provider === 'onedrive_personal' ? '' : 'display: none;'; ?>">
            <div class="card border border-light-subtle rounded-4 p-4 bg-light mb-3">
                <h6 class="fw-bold mb-3 text-dark"><i class="fa-solid fa-cloud-arrow-up text-info me-2"></i>Konfigurasi OneDrive Personal</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7 text-dark">Application / Client ID <span class="text-danger">*</span></label>
                        <input type="text" name="od_client_id" class="form-control bg-white"
                               value="<?= htmlspecialchars($cur_provider === 'onedrive_personal' ? ($cur_config['client_id'] ?? '') : ''); ?>"
                               placeholder="Client ID dari Microsoft Entra ID">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7 text-dark">Tenant ID / Type <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="text" name="od_tenant_id" class="form-control bg-white"
                               value="<?= htmlspecialchars($cur_provider === 'onedrive_personal' ? ($cur_config['tenant_id'] ?? 'consumers') : 'consumers'); ?>"
                               placeholder="Default: consumers">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7 text-dark">Client Secret Value <span class="text-danger">*</span></label>
                        <div class="position-relative">
                            <input type="password" name="od_client_secret" id="od_client_secret_personal" class="form-control bg-white pe-5"
                                   value="<?= htmlspecialchars($cur_provider === 'onedrive_personal' ? ($cur_config['client_secret'] ?? '') : ''); ?>"
                                   placeholder="Client Secret Value" style="padding-right: 42px !important;">
                            <button type="button" class="btn border-0 position-absolute end-0 top-50 translate-middle-y me-1 text-muted" 
                                    onclick="togglePasswordVisibility('od_client_secret_personal', this)" style="z-index: 10; background: transparent;" title="Tampilkan / Sembunyikan Secret">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-7 text-dark">Target Folder Path</label>
                        <input type="text" name="od_folder_path" class="form-control bg-white"
                               value="<?= htmlspecialchars($cur_provider === 'onedrive_personal' ? ($cur_config['folder_path'] ?? '') : ''); ?>"
                               placeholder="Contoh: /OHS_Uploads">
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel 5: Konfigurasi Google Drive -->
        <div id="panel-storage-google_drive" class="storage-cfg-panel mb-4" style="<?= $cur_provider === 'google_drive' ? '' : 'display: none;'; ?>">
            <div class="card border border-light-subtle rounded-4 p-4 bg-light mb-3">
                <h6 class="fw-bold mb-3 text-dark"><i class="fa-brands fa-google-drive text-primary me-2"></i>Parameter Google Drive Cloud</h6>
                
                <div class="mb-3">
                    <label class="form-label fw-semibold fs-7 text-dark">Google Drive Folder ID <span class="text-danger">*</span></label>
                    <input type="text" name="gd_folder_id" class="form-control bg-white"
                           value="<?= htmlspecialchars($cur_config['folder_id'] ?? ''); ?>"
                           placeholder="Contoh: 1BxiMVs0XRA5nFMdKvBHK_MDw5V5ZnxYZ">
                    <small class="field-hint">ID folder Google Drive tempat berkas K3 akan diunggah.</small>
                </div>

                <div class="mb-0">
                    <label class="form-label fw-semibold fs-7 text-dark">Service Account JSON Credentials <span class="text-danger">*</span></label>
                    <textarea name="gd_service_json" class="form-control bg-white font-monospace fs-8" rows="5" 
                              placeholder='{"type": "service_account", "project_id": "...", ...}'><?= htmlspecialchars($cur_config['service_account_json'] ?? ''); ?></textarea>
                    <small class="field-hint">Paste seluruh isi file JSON kredensial Google Service Account Anda di sini.</small>
                </div>
            </div>
        </div>

        <div id="storage-test-result" class="mb-3" style="display: none;"></div>

        <div class="setting-form-footer d-flex align-items-center justify-content-end gap-2">
            <a href="index.php?url=dashboard/index" class="btn btn-outline-secondary rounded-pill px-4 me-auto">Batal</a>
            
            <button type="button" class="btn btn-outline-info rounded-pill px-3 shadow-sm me-2" title="Import / Export Konfigurasi" data-bs-toggle="modal" data-bs-target="#importConfigModal">
                <i class="fa-solid fa-file-import me-1"></i> Import / Export
            </button>

            <button type="button" id="btnTestStorageConnection" onclick="runTestStorageConnection()" class="btn btn-outline-primary rounded-pill px-4 shadow-sm">
                <i class="fa-solid fa-plug-circle-bolt me-1"></i>
                <span>Test Koneksi</span>
            </button>
            <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm">
                <i class="fa-solid fa-floppy-disk me-1"></i>
                <span>Simpan Konfigurasi</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Import Config -->
<div class="modal fade" id="importConfigModal" tabindex="-1" aria-labelledby="importConfigModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-dark" id="importConfigModalLabel"><i class="fa-solid fa-file-import text-primary me-2"></i>Import / Export Konfigurasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="index.php?url=setting/importStorageConfig" method="POST" enctype="multipart/form-data">
                <div class="modal-body py-4">
                    <div class="alert alert-info rounded-3 border-0 fs-7 mb-4">
                        <i class="fa-solid fa-circle-info me-1"></i> File template <code>.txt</code> akan disesuaikan otomatis dengan penyedia penyimpanan yang Anda pilih di halaman utama.
                    </div>
                    
                    <label class="form-label fw-bold text-dark fs-7 mb-2 text-uppercase" style="letter-spacing: 0.4px;">1. Template / Export Konfigurasi (.txt)</label>
                    <div class="row g-2 mb-4">
                        <div class="col-6">
                            <a id="btnDownloadTemplate" href="index.php?url=setting/exportStorageConfig&mode=template" class="btn btn-outline-primary w-100 rounded-3 py-2 fw-semibold shadow-sm d-flex flex-column align-items-center justify-content-center h-100 gap-1 text-center">
                                <i class="fa-solid fa-file-arrow-down fs-5"></i>
                                <span class="fs-7" style="line-height: 1.2;">Template <strong id="templateProviderName">Penyimpanan</strong></span>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="index.php?url=setting/exportStorageConfig&mode=backup" class="btn btn-outline-success w-100 rounded-3 py-2 fw-semibold shadow-sm d-flex flex-column align-items-center justify-content-center h-100 gap-1 text-center" title="Ekspor seluruh pengaturan penyimpanan yang sedang aktif saat ini">
                                <i class="fa-solid fa-file-export fs-5"></i>
                                <span class="fs-7" style="line-height: 1.2;">Export Setting Aktif</span>
                            </a>
                        </div>
                    </div>

                    <label class="form-label fw-bold text-dark fs-7 mb-2 text-uppercase" style="letter-spacing: 0.4px;">2. Upload File Konfigurasi</label>
                    <div id="config-dropzone" class="upload-dropzone" style="min-height: 120px;">
                        <div class="dz-content" id="dz-config-default" style="text-align: center; pointer-events: none;">
                            <i class="fa-solid fa-file-lines" style="font-size: 28px; color: var(--primary); margin-bottom: 8px; display: block; transition: transform 0.2s;"></i>
                            <span style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 4px; color: var(--text-main);">Tarik file .txt ke sini</span>
                            <span style="font-size: 11px; color: var(--text-muted);">atau klik untuk mencari berkas</span>
                        </div>
                        <div class="dz-content" id="dz-config-preview" style="display: none; text-align: center; width: 100%;">
                            <i class="fa-solid fa-file-circle-check text-success mb-2" style="font-size: 28px;"></i>
                            <p id="dz-config-filename" style="margin: 0 0 8px; font-size: 13px; font-weight: 600; color: var(--text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 250px; margin-left: auto; margin-right: auto;"></p>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="resetConfigUpload(event)" style="font-size: 11px; padding: 3px 12px; position: relative; z-index: 10;">
                                <i class="fa-solid fa-xmark"></i> Ganti Berkas
                            </button>
                        </div>
                        <input type="file" name="import_file" id="import_file_input" accept=".txt" class="dz-file-input">
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm" id="btnSubmitImport" disabled>
                        <i class="fa-solid fa-upload me-1"></i> Impor Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Tab: Pengaturan Email (SMTP) -->
<?php if ($cur_tab === 'email'):
    $smtp = !empty($settings['smtp_config']) ? (json_decode($settings['smtp_config'], true) ?: []) : [];
    $smtpEnabled    = !empty($smtp['enabled']);
    $smtpProvider   = $smtp['provider'] ?? 'microsoft365';
    $smtpHost       = $smtp['host'] ?? ($smtpProvider === 'microsoft365' ? 'smtp.office365.com' : '');
    $smtpPort       = $smtp['port'] ?? 587;
    $smtpEncryption = $smtp['encryption'] ?? 'tls';
    $smtpUsername   = $smtp['username'] ?? '';
    $hasSmtpPass    = !empty($smtp['password']);
    $smtpFromEmail  = $smtp['from_email'] ?? '';
    $smtpFromName   = $smtp['from_name'] ?? ($settings['app_name_short'] ?? 'BMC PORTAL');
    $smtpCcOhs      = $smtp['cc_ohs'] ?? '';
?>
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 p-4 p-md-5 bg-white" style="max-width: 820px;">
    <form action="index.php?url=setting/save&tab=email" method="POST" id="smtpSettingsForm">
        <input type="hidden" name="form_type" value="smtp">

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4 pb-3 border-bottom">
            <div>
                <h5 class="fw-bold text-dark mb-1"><i class="fa-solid fa-envelope-circle-check text-primary me-2"></i>Konfigurasi Email SMTP</h5>
                <p class="text-muted small mb-0">Digunakan untuk mengirim notifikasi penugasan Hazard Report ke Email PIC &amp; Departemen PIC.</p>
            </div>
            <div class="form-check form-switch m-0">
                <input class="form-check-input" type="checkbox" role="switch" id="smtp_enabled" name="smtp_enabled" value="1" <?= $smtpEnabled ? 'checked' : ''; ?> style="width: 44px; height: 22px; cursor: pointer;">
                <label class="form-check-label fw-semibold ms-2" for="smtp_enabled">Aktifkan Notifikasi Email</label>
            </div>
        </div>

        <div class="mb-3">
            <label for="smtp_provider" class="form-label fw-semibold">Pilih Layanan Email (Otomatis / Manual)</label>
            <select class="form-select" id="smtp_provider" name="smtp_provider">
                <option value="microsoft365" <?= $smtpProvider === 'microsoft365' ? 'selected' : ''; ?>>Microsoft 365 / Outlook Bisnis (Otomatis: smtp.office365.com)</option>
                <option value="outlook" <?= $smtpProvider === 'outlook' ? 'selected' : ''; ?>>Outlook.com / Hotmail (Otomatis: smtp-mail.outlook.com)</option>
                <option value="google" <?= $smtpProvider === 'google' ? 'selected' : ''; ?>>Google / Gmail / Workspace (Otomatis: smtp.gmail.com)</option>
                <option value="yahoo" <?= $smtpProvider === 'yahoo' ? 'selected' : ''; ?>>Yahoo Mail (Otomatis: smtp.mail.yahoo.com)</option>
                <option value="custom" <?= $smtpProvider === 'custom' ? 'selected' : ''; ?>>Manual / Server Email Sendiri (cPanel, Zimbra, VPS)</option>
            </select>
            <div id="smtpProviderHint" class="small text-primary mt-1"></div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="smtp_host" class="form-label fw-semibold">SMTP Host <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="smtp_host" name="smtp_host" value="<?= htmlspecialchars($smtpHost); ?>" placeholder="Contoh: smtp.office365.com">
            </div>
            <div class="col-md-3">
                <label for="smtp_port" class="form-label fw-semibold">SMTP Port <span class="text-danger">*</span></label>
                <input type="number" class="form-control" id="smtp_port" name="smtp_port" value="<?= (int)$smtpPort; ?>" min="1" max="65535" placeholder="587">
            </div>
            <div class="col-md-3">
                <label for="smtp_encryption" class="form-label fw-semibold">Enkripsi</label>
                <select class="form-select" id="smtp_encryption" name="smtp_encryption">
                    <option value="tls" <?= $smtpEncryption === 'tls' ? 'selected' : ''; ?>>TLS (587)</option>
                    <option value="ssl" <?= $smtpEncryption === 'ssl' ? 'selected' : ''; ?>>SSL (465)</option>
                    <option value="none" <?= $smtpEncryption === 'none' ? 'selected' : ''; ?>>None (25)</option>
                </select>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="smtp_username" class="form-label fw-semibold">Username / Email Akun SMTP</label>
                <input type="text" class="form-control" id="smtp_username" name="smtp_username" value="<?= htmlspecialchars($smtpUsername); ?>" placeholder="ohs-noreply@bmcproject.com" autocomplete="off">
            </div>
            <div class="col-md-6">
                <label for="smtp_password" class="form-label fw-semibold">Password / App Password</label>
                <div class="position-relative">
                    <input type="password" class="form-control" id="smtp_password" name="smtp_password" value="" placeholder="<?= $hasSmtpPass ? '•••••••• (kosongkan jika tidak diubah)' : 'Masukkan password / App Password'; ?>" autocomplete="new-password" style="padding-right: 42px;">
                    <button type="button" id="btnToggleSmtpPass" aria-label="Tampilkan/Sembunyikan Password" title="Tampilkan / Sembunyikan Password" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: transparent; border: 0; color: #64748b; cursor: pointer; padding: 4px; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="smtp_from_email" class="form-label fw-semibold">Email Pengirim (From Email) <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="smtp_from_email" name="smtp_from_email" value="<?= htmlspecialchars($smtpFromEmail); ?>" placeholder="ohs-noreply@bmcproject.com">
            </div>
            <div class="col-md-6">
                <label for="smtp_from_name" class="form-label fw-semibold">Nama Pengirim (From Name)</label>
                <input type="text" class="form-control" id="smtp_from_name" name="smtp_from_name" value="<?= htmlspecialchars($smtpFromName); ?>" placeholder="OHS Portal - BMC">
            </div>
        </div>

        <div class="mb-4">
            <label for="smtp_cc_ohs" class="form-label fw-semibold">CC Otomatis ke Tim OHS (Opsional)</label>
            <input type="text" class="form-control" id="smtp_cc_ohs" name="smtp_cc_ohs" value="<?= htmlspecialchars($smtpCcOhs); ?>" placeholder="Contoh: ohs@bmcproject.com, safety@bmcproject.com (pisahkan dengan koma)">
            <small class="text-muted">Setiap notifikasi penugasan PIC juga akan dikirimkan salinan (CC) ke alamat email ini.</small>
        </div>

        <div class="p-3 rounded-3 border bg-light mb-4">
            <label for="test_email_target" class="form-label fw-bold text-dark mb-2"><i class="fa-solid fa-paper-plane text-primary me-1"></i> Uji Coba Kirim Email</label>
            <div class="d-flex flex-wrap gap-2">
                <input type="email" class="form-control flex-grow-1" id="test_email_target" placeholder="Masukkan alamat email tujuan uji coba..." style="min-width: 240px;">
                <button type="button" class="btn btn-outline-primary rounded-3 px-3 fw-semibold flex-shrink-0" id="btnTestSmtp">
                    <i class="fa-solid fa-vial me-1"></i> Kirim Email Uji Coba
                </button>
            </div>
            <div id="testSmtpResult" class="small mt-2 d-none"></div>
        </div>

        <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm">
                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Pengaturan Email
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const providerSelect = document.getElementById('smtp_provider');
    const hostInput      = document.getElementById('smtp_host');
    const portInput      = document.getElementById('smtp_port');
    const encSelect      = document.getElementById('smtp_encryption');
    const hintEl         = document.getElementById('smtpProviderHint');
    const userInput      = document.getElementById('smtp_username');
    const fromInput      = document.getElementById('smtp_from_email');

    const presets = {
        microsoft365: {
            host: 'smtp.office365.com',
            port: 587,
            encryption: 'tls',
            hint: 'Microsoft 365 otomatis terisi (TLS 587). Pastikan Authenticated SMTP aktif & gunakan App Password jika MFA aktif.'
        },
        outlook: {
            host: 'smtp-mail.outlook.com',
            port: 587,
            encryption: 'tls',
            hint: 'Outlook.com / Hotmail otomatis terisi (TLS 587).'
        },
        google: {
            host: 'smtp.gmail.com',
            port: 587,
            encryption: 'tls',
            hint: 'Google / Gmail otomatis terisi (TLS 587). Wajib gunakan App Password 16 digit dari Pengaturan Keamanan Google.'
        },
        yahoo: {
            host: 'smtp.mail.yahoo.com',
            port: 465,
            encryption: 'ssl',
            hint: 'Yahoo Mail otomatis terisi (SSL 465). Gunakan App Password dari menu Account Security Yahoo.'
        },
        custom: {
            host: null,
            port: null,
            encryption: null,
            hint: 'Mode Manual: masukkan Host, Port, dan jenis enkripsi server email Anda sendiri.'
        }
    };

    function applyProviderPreset(providerKey, overwriteFields) {
        const p = presets[providerKey] || presets.custom;
        if (overwriteFields && p.host !== null) {
            hostInput.value = p.host;
            portInput.value = p.port;
            encSelect.value = p.encryption;
        }
        const isPreset = p.host !== null;
        hostInput.readOnly = isPreset;
        portInput.readOnly = isPreset;
        hostInput.classList.toggle('bg-light', isPreset);
        portInput.classList.toggle('bg-light', isPreset);
        if (hintEl) hintEl.textContent = p.hint;
    }

    if (providerSelect) {
        applyProviderPreset(providerSelect.value, false);
        providerSelect.addEventListener('change', function() {
            applyProviderPreset(this.value, true);
        });
    }

    if (userInput && fromInput) {
        userInput.addEventListener('blur', function() {
            if (fromInput.value.trim() === '' && this.value.includes('@')) {
                fromInput.value = this.value.trim();
            }
        });
    }

    const btnTogglePass = document.getElementById('btnToggleSmtpPass');
    const passInput     = document.getElementById('smtp_password');
    if (btnTogglePass && passInput) {
        btnTogglePass.addEventListener('click', function() {
            const isHidden = passInput.type === 'password';
            passInput.type = isHidden ? 'text' : 'password';
            this.innerHTML = isHidden ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
        });
    }

    const btnTest = document.getElementById('btnTestSmtp');
    if (!btnTest) return;
    btnTest.addEventListener('click', function() {
        const target = document.getElementById('test_email_target').value.trim();
        const resultEl = document.getElementById('testSmtpResult');
        if (!target) {
            resultEl.className = 'small mt-2 text-danger fw-semibold';
            resultEl.textContent = 'Masukkan alamat email tujuan uji coba terlebih dahulu.';
            resultEl.classList.remove('d-none');
            return;
        }
        btnTest.disabled = true;
        const origHtml = btnTest.innerHTML;
        btnTest.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Mengirim...';
        resultEl.classList.add('d-none');

        const fd = new FormData();
        fd.append('test_email', target);
        fd.append('smtp_host', document.getElementById('smtp_host').value);
        fd.append('smtp_port', document.getElementById('smtp_port').value);
        fd.append('smtp_encryption', document.getElementById('smtp_encryption').value);
        fd.append('smtp_username', document.getElementById('smtp_username').value);
        fd.append('smtp_password', document.getElementById('smtp_password').value);
        fd.append('smtp_from_email', document.getElementById('smtp_from_email').value);
        fd.append('smtp_from_name', document.getElementById('smtp_from_name').value);

        fetch('index.php?url=setting/testSmtpConnection', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                resultEl.classList.remove('d-none');
                if (res.success) {
                    resultEl.className = 'small mt-2 text-success fw-semibold';
                    resultEl.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Email uji coba berhasil dikirim ke ' + target + '!';
                } else {
                    resultEl.className = 'small mt-2 text-danger fw-semibold';
                    resultEl.innerHTML = '<i class="fa-solid fa-circle-xmark me-1"></i> Gagal: ' + (res.error || 'Terjadi kesalahan.');
                }
            })
            .catch(() => {
                resultEl.className = 'small mt-2 text-danger fw-semibold';
                resultEl.textContent = 'Gagal menghubungi server.';
                resultEl.classList.remove('d-none');
            })
            .finally(() => {
                btnTest.disabled = false;
                btnTest.innerHTML = origHtml;
            });
    });
});
</script>
<?php endif; ?>

<style>
.upload-dropzone {
    position: relative;
    border: 2px dashed #cbd5e1;
    border-radius: 14px;
    padding: 16px;
    text-align: center;
    background: #f8fafc;
    transition: all 0.25s ease;
    cursor: pointer;
    overflow: hidden;
    min-height: 145px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.upload-dropzone:hover, .upload-dropzone.dz-hover {
    border-color: #2563eb;
    background: #eff6ff;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.08);
}
.upload-dropzone:hover #dz-default i, .upload-dropzone.dz-hover #dz-default i {
    transform: scale(1.15);
    color: #2563eb;
}
.dz-file-input {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
    z-index: 5;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const logoDropzone = document.getElementById('logo-dropzone');
    const logoInput = document.getElementById('logo');
    const dzDefault = document.getElementById('dz-default');
    const dzPreview = document.getElementById('dz-preview');
    const previewImg = document.getElementById('logo-preview-img');
    const dzFilename = document.getElementById('dz-filename');

    if (logoDropzone && logoInput) {
        const allowedExtensions = ['png', 'jpg', 'jpeg', 'svg', 'webp'];
        const allowedMimeTypes = ['image/png', 'image/jpeg', 'image/jpg', 'image/svg+xml', 'image/webp'];

        function validateAndPreview(file) {
            if (!file) return;
            const ext = file.name.split('.').pop().toLowerCase();
            const isValidType = allowedMimeTypes.includes(file.type) || allowedExtensions.includes(ext);

            if (!isValidType) {
                alert('Format berkas tidak didukung! Hanya berkas gambar (PNG, JPG, JPEG, SVG, WebP) yang dapat diunggah sebagai logo.');
                resetLogoUpload();
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran berkas logo terlalu besar! Maksimal 2MB.');
                resetLogoUpload();
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                dzFilename.textContent = file.name;
                dzDefault.style.display = 'none';
                dzPreview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }

        window.resetLogoUpload = function(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            logoInput.value = '';
            previewImg.src = '';
            dzFilename.textContent = '';
            dzPreview.style.display = 'none';
            dzDefault.style.display = 'block';
            logoDropzone.classList.remove('dz-hover');
        };

        logoInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                validateAndPreview(this.files[0]);
            }
        });

        logoDropzone.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dz-hover');
        });

        logoDropzone.addEventListener('dragleave', function(e) {
            e.preventDefault();
            if (!this.contains(e.relatedTarget)) {
                this.classList.remove('dz-hover');
            }
        });

        logoDropzone.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dz-hover');
            const files = e.dataTransfer.files;
            if (files && files[0]) {
                try {
                    const dt = new DataTransfer();
                    dt.items.add(files[0]);
                    logoInput.files = dt.files;
                } catch(err) {}
                validateAndPreview(files[0]);
            }
        });
    }

    // Modal Drag and Drop Logic for Config
    const configDropzone = document.getElementById('config-dropzone');
    const configInput = document.getElementById('import_file_input');
    const dzConfigDefault = document.getElementById('dz-config-default');
    const dzConfigPreview = document.getElementById('dz-config-preview');
    const dzConfigFilename = document.getElementById('dz-config-filename');
    const btnSubmitImport = document.getElementById('btnSubmitImport');

    if (configDropzone && configInput) {
        function validateConfig(file) {
            if (!file) return;
            const ext = file.name.split('.').pop().toLowerCase();
            if (ext !== 'txt') {
                alert('Hanya file berformat .txt yang diizinkan untuk impor konfigurasi!');
                resetConfigUpload();
                return;
            }
            dzConfigFilename.textContent = file.name;
            dzConfigDefault.style.display = 'none';
            dzConfigPreview.style.display = 'block';
            btnSubmitImport.disabled = false;
        }

        window.resetConfigUpload = function(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            configInput.value = '';
            dzConfigFilename.textContent = '';
            dzConfigPreview.style.display = 'none';
            dzConfigDefault.style.display = 'block';
            configDropzone.classList.remove('dz-hover');
            btnSubmitImport.disabled = true;
        };

        configInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                validateConfig(this.files[0]);
            }
        });

        configDropzone.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dz-hover');
        });

        configDropzone.addEventListener('dragleave', function(e) {
            e.preventDefault();
            if (!this.contains(e.relatedTarget)) {
                this.classList.remove('dz-hover');
            }
        });

        configDropzone.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dz-hover');
            const files = e.dataTransfer.files;
            if (files && files[0]) {
                try {
                    const dt = new DataTransfer();
                    dt.items.add(files[0]);
                    configInput.files = dt.files;
                } catch(err) {}
                validateConfig(files[0]);
            }
        });
    }
});

function chooseStorageProvider(provider, name, iconClass, iconColor, el) {
    document.getElementById('storage_provider_input').value = provider;
    document.getElementById('selectedProviderDisplay').innerHTML = 
        `<i class="${iconClass}" style="color: ${iconColor}; font-size: 18px; width: 22px; text-align: center;"></i>` +
        `<span class="fw-semibold text-dark">${name}</span>`;
    
    // Update active highlight on dropdown items
    document.querySelectorAll('.dropdown-menu .dropdown-item').forEach(item => {
        item.classList.remove('active', 'bg-primary-subtle', 'text-primary', 'fw-bold');
        item.classList.add('text-dark');
        const check = item.querySelector('.item-check-icon');
        if (check) check.remove();
    });
    
    if (el) {
        el.classList.remove('text-dark');
        el.classList.add('active', 'bg-primary-subtle', 'text-primary', 'fw-bold');
        const checkIcon = document.createElement('i');
        checkIcon.className = 'fa-solid fa-check text-primary fs-7 item-check-icon';
        el.appendChild(checkIcon);
    }
    
    selectProvider(provider);
    updateDownloadTemplateLink();
}

function updateDownloadTemplateLink() {
    const providerInput = document.getElementById('storage_provider_input');
    const provider = providerInput ? providerInput.value : 'local';
    const btnDownload = document.getElementById('btnDownloadTemplate');
    const spanName = document.getElementById('templateProviderName');
    
    if (btnDownload) {
        btnDownload.href = 'index.php?url=setting/exportStorageConfig&mode=template&provider=' + provider;
    }
    
    const providerNames = {
        'sharepoint': 'SharePoint',
        'onedrive_biz': 'OneDrive Bisnis',
        'onedrive_personal': 'OneDrive Pribadi',
        'google_drive': 'Google Drive',
        'local': 'Lokal Server'
    };
    
    if (spanName) {
        spanName.textContent = providerNames[provider] || provider;
    }
}

// Event listener saat modal diklik/dibuka
document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('importConfigModal');
    if (modalEl) {
        modalEl.addEventListener('show.bs.modal', function() {
            updateDownloadTemplateLink();
        });
    }
});

function selectProvider(provider) {
    const providers = ['local', 'onedrive_biz', 'sharepoint', 'onedrive_personal', 'google_drive'];
    providers.forEach(function(p) {
        const panel = document.getElementById('panel-storage-' + p);
        if (panel) {
            panel.style.display = (p === provider) ? 'block' : 'none';
        }
    });
}

function togglePasswordVisibility(inputId, btn) {
    if (window.event) window.event.preventDefault();
    const input = document.getElementById(inputId);
    if (!input) return;
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        if (icon) {
            icon.className = 'fa-solid fa-eye-slash text-primary';
        }
    } else {
        input.type = 'password';
        if (icon) {
            icon.className = 'fa-solid fa-eye text-muted';
        }
    }
}

function runTestStorageConnection() {
    const btn = document.getElementById('btnTestStorageConnection');
    const resultDiv = document.getElementById('storage-test-result');
    if (!btn || !resultDiv) return;

    const origContent = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i><span>Menguji Koneksi...</span>';

    resultDiv.style.display = 'none';
    resultDiv.innerHTML = '';

    const form = btn.closest('form');
    const formData = new FormData(form);

    fetch('index.php?url=setting/testStorageConnection', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = origContent;
        resultDiv.style.display = 'block';

        if (data.success) {
            resultDiv.innerHTML = `
                <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm mb-0" role="alert">
                    <i class="fa-solid fa-circle-check me-2"></i><strong>BERHASIL:</strong> ${data.message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>`;
        } else {
            resultDiv.innerHTML = `
                <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm mb-0" role="alert">
                    <i class="fa-solid fa-circle-xmark me-2"></i><strong>GAGAL:</strong> ${data.error || 'Gagal menguji koneksi.'}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>`;
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = origContent;
        resultDiv.style.display = 'block';
        resultDiv.innerHTML = `
            <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm mb-0" role="alert">
                <i class="fa-solid fa-circle-xmark me-2"></i><strong>KESALAHAN SISTEM:</strong> Terjadi kesalahan jaringan saat menguji koneksi.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>`;
    });
}
</script>

<?php
include_once __DIR__ . '/../layouts/footer.php';
?>
