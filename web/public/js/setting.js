    // Logo dropzone
    const dz = document.getElementById('logo-dropzone');
    const input = document.getElementById('logo');
    const dzDefault = document.getElementById('dz-default');
    const dzPreview = document.getElementById('dz-preview');
    const previewImg = document.getElementById('logo-preview-img');
    const filenameEl = document.getElementById('dz-filename');

    if (dz && input) {
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(evt => {
            dz.addEventListener(evt, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(evt => {
            dz.addEventListener(evt, () => dz.classList.add('drag-over'), false);
        });

        ['dragleave', 'drop'].forEach(evt => {
            dz.addEventListener(evt, () => dz.classList.remove('drag-over'), false);
        });

        dz.addEventListener('drop', (e) => {
            const dt = e.dataTransfer;
            const files = dt.files;
            if (files.length > 0) {
                input.files = files;
                handleFiles(files[0]);
            }
        });

        input.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                handleFiles(this.files[0]);
            }
        });

        function handleFiles(file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                filenameEl.textContent = file.name;
                dzDefault.style.display = 'none';
                dzPreview.style.display = 'block';
            }
            reader.readAsDataURL(file);
        }
    }

    function resetLogoUpload(e) {
        if (e) { e.preventDefault(); e.stopPropagation(); }
        if (input) input.value = '';
        if (previewImg) previewImg.src = '';
        if (filenameEl) filenameEl.textContent = '';
        if (dzPreview) dzPreview.style.display = 'none';
        if (dzDefault) dzDefault.style.display = 'block';
    }

    // Storage provider icon map
    const providerMeta = {
        'local':             { icon: 'fa-server',       color: '#21867a' },
        'onedrive_biz':      { icon: 'fa-brands fa-microsoft', color: '#0078d4' },
        'sharepoint':        { icon: 'fa-share-nodes',  color: '#036c70' },
        'onedrive_personal': { icon: 'fa-cloud',        color: '#0078d4' },
        'google_drive':      { icon: 'fa-brands fa-google-drive', color: '#ea4335' },
    };

    function switchStorageConfig(provider) {
        // Hide all panels
        document.querySelectorAll('.storage-cfg-panel').forEach(function(p) {
            p.style.display = 'none';
        });
        // Show selected
        var panel = document.getElementById('cfg-' + provider);
        if (panel) panel.style.display = 'block';

        // Update icon
        var icon = document.getElementById('provider-icon');
        if (icon && providerMeta[provider]) {
            icon.className = 'fa-solid ' + providerMeta[provider].icon;
            icon.style.color = providerMeta[provider].color;
        }
    }

    // Custom storage provider dropdown
    function selectStorageProvider(val, iconClass, iconColor, label) {
        // 1. Update hidden select value & trigger change
        const select = document.getElementById('storage_provider');
        if (select) {
            select.value = val;
            switchStorageConfig(val);
        }
        
        // 2. Update trigger button UI
        const btnContent = document.querySelector('#storageDropdownBtn .btn-content');
        if (btnContent) {
            btnContent.innerHTML = `<i class="${iconClass}" style="color: ${iconColor};"></i> <span class="label-text">${label}</span>`;
        }
        
        // 3. Update active state in menu
        document.querySelectorAll('.custom-dropdown-item').forEach(item => {
            if (item.dataset.value === val) {
                item.classList.add('active');
                if (!item.querySelector('.check-icon')) {
                    item.insertAdjacentHTML('beforeend', '<i class="fa-solid fa-check check-icon"></i>');
                }
            } else {
                item.classList.remove('active');
                const check = item.querySelector('.check-icon');
                if (check) check.remove();
            }
        });

        // 4. Close dropdown menu
        const dropdown = document.getElementById('customStorageDropdown');
        if (dropdown) dropdown.classList.remove('open');
    }

    document.addEventListener('DOMContentLoaded', () => {
        const dropdownBtn = document.getElementById('storageDropdownBtn');
        const dropdown = document.getElementById('customStorageDropdown');

        if (dropdownBtn && dropdown) {
            dropdownBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                dropdown.classList.toggle('open');
            });

            document.addEventListener('click', (e) => {
                if (!dropdown.contains(e.target)) {
                    dropdown.classList.remove('open');
                }
            });
        }
    });

    // Toggle password visibility
    function togglePw(inputId, btn) {
        var input = document.getElementById(inputId);
        var icon  = btn.querySelector('i');
        if (!input) return;
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
            btn.style.color = 'var(--primary)';
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
            btn.style.color = '';
        }
    }
