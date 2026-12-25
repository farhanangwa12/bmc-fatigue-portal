document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('memberModal');
    const closeModal = document.getElementById('closeModal');
    
    document.querySelectorAll('.btn-view-member').forEach(button => {
        button.addEventListener('click', function() {
            const nama = this.getAttribute('data-nama');
            const nik = this.getAttribute('data-nik');
            const jabatan = this.getAttribute('data-jabatan');
            const departemen = this.getAttribute('data-departemen');
            const perusahaan = this.getAttribute('data-perusahaan');
            const created = this.getAttribute('data-created');
            const status = this.getAttribute('data-status');
            
            document.getElementById('modalNama').textContent = nama;
            document.getElementById('modalNik').textContent = nik;
            document.getElementById('modalJabatan').textContent = jabatan;
            document.getElementById('modalDepartemen').textContent = departemen;
            document.getElementById('modalPerusahaan').textContent = perusahaan || '-';
            document.getElementById('modalCreated').textContent = created;
            
            const statusEl = document.getElementById('modalStatus');
            statusEl.textContent = status === 'aktif' ? 'Aktif' : 'Non-Aktif';
            statusEl.style.color = status === 'aktif' ? '#198754' : '#6c757d';
            
            document.getElementById('modalAvatar').textContent = nama.substring(0, 1).toUpperCase();
            
            modal.style.display = 'flex';
        });
    });
    
    closeModal.addEventListener('click', function() {
        modal.style.display = 'none';
    });
    
    window.addEventListener('click', function(event) {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
});
// Close import modal when clicking outside
window.addEventListener('click', function(event) {
    const importModal = document.getElementById('importModal');
    if (event.target === importModal) {
        importModal.style.display = 'none';
    }
});

// Drag and drop zone interactive events
document.addEventListener('DOMContentLoaded', function() {
    const dropZone = document.getElementById('dropZone');
    const excelFileInput = document.getElementById('excel_file');
    const dropZonePrompt = document.getElementById('dropZonePrompt');
    const dropZoneFile = document.getElementById('dropZoneFile');
    const fileNameDisplay = document.getElementById('fileNameDisplay');
    const fileSizeDisplay = document.getElementById('fileSizeDisplay');
    const cloudIcon = dropZonePrompt ? dropZonePrompt.querySelector('.fa-cloud-arrow-up') : null;
    const searchInput = document.getElementById('searchInput');
    const searchButton = document.getElementById('searchButton');
    const limitSelector = document.getElementById('limitSelector');

    // Drag-over highlights
    if (dropZone) {
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                dropZone.style.borderColor = 'var(--primary)';
                dropZone.style.background = 'rgba(255, 255, 255, 0.04)';
                if (cloudIcon) {
                    cloudIcon.style.transform = 'translateY(-5px)';
                    cloudIcon.style.opacity = '1';
                }
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                dropZone.style.borderColor = 'rgba(255,255,255,0.15)';
                dropZone.style.background = 'rgba(255,255,255,0.02)';
                if (cloudIcon) {
                    cloudIcon.style.transform = 'translateY(0)';
                    cloudIcon.style.opacity = '0.8';
                }
            }, false);
        });
    }

    // File change update
    if (excelFileInput) {
        excelFileInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                if (fileNameDisplay) fileNameDisplay.textContent = file.name;
                
                let sizeStr = '';
                if (file.size > 1024 * 1024) {
                    sizeStr = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
                } else {
                    sizeStr = (file.size / 1024).toFixed(2) + ' KB';
                }
                if (fileSizeDisplay) fileSizeDisplay.textContent = sizeStr;

                if (dropZonePrompt) dropZonePrompt.style.display = 'none';
                if (dropZoneFile) dropZoneFile.style.display = 'flex';
                if (dropZone) {
                    dropZone.style.borderColor = '#217346';
                    dropZone.style.background = 'rgba(33, 115, 70, 0.04)';
                }
            } else {
                if (dropZonePrompt) dropZonePrompt.style.display = 'flex';
                if (dropZoneFile) dropZoneFile.style.display = 'none';
                if (dropZone) {
                    dropZone.style.borderColor = 'rgba(255,255,255,0.15)';
                    dropZone.style.background = 'rgba(255,255,255,0.02)';
                }
            }
        });
    }

    // Auto focus search input with cursor at the end on load
    if (searchInput && searchInput.value !== '') {
        const val = searchInput.value;
        searchInput.value = '';
        searchInput.value = val;
        searchInput.focus();
    }

    const urlParams = new URLSearchParams(window.location.search);
    const currentTab = urlParams.get('tab') || 'aktif';

    function performSearch() {
        const query = encodeURIComponent(searchInput ? searchInput.value.trim() : '');
        window.location.href = `index.php?url=member/index&tab=${currentTab}&limit=${limitSelector ? limitSelector.value : 10}&page=1&search=${query}`;
    }

    if (searchButton) {
        searchButton.addEventListener('click', performSearch);
    }
    
    // Live search on typing with debounce (500ms)
    let searchTimeout = null;
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(performSearch, 500);
        });
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                clearTimeout(searchTimeout);
                performSearch();
            }
        });
    }

    // Limit selector change handler
    if (limitSelector) {
        limitSelector.addEventListener('change', function() {
            const query = encodeURIComponent(searchInput ? searchInput.value.trim() : '');
            window.location.href = `index.php?url=member/index&tab=${currentTab}&limit=${this.value}&page=1&search=${query}`;
        });
    }
});
