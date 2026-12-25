        </main>
    </div>
    <!-- jQuery & Bootstrap 5 JS Bundle -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            if ($.fn.select2) {
                $('.select2-searchable').select2({
                    theme: 'bootstrap-5',
                    placeholder: '-- Ketik untuk mencari data --',
                    allowClear: true,
                    width: '100%'
                });
            }
        });

        // Global Password Visibility Toggle Listener
        document.addEventListener('click', function(e) {
            const toggleBtn = e.target.closest('.toggle-password-btn, .pw-eye-btn');
            if (toggleBtn) {
                const targetId = toggleBtn.getAttribute('data-target');
                let inputEl = targetId ? document.getElementById(targetId) : null;
                if (!inputEl) {
                    inputEl = toggleBtn.parentElement.querySelector('input[type="password"], input[type="text"]');
                }
                if (inputEl) {
                    const isPw = inputEl.getAttribute('type') === 'password';
                    inputEl.setAttribute('type', isPw ? 'text' : 'password');
                    const icon = toggleBtn.querySelector('i') || toggleBtn;
                    if (icon.classList.contains('fa-eye-slash') || icon.classList.contains('fa-eye')) {
                        icon.classList.toggle('fa-eye');
                        icon.classList.toggle('fa-eye-slash');
                    }
                }
            }
        });
        // Global State-Changing Link Interceptor (Convert GET to POST for Deletes & Toggles)
        document.addEventListener('click', function(e) {
            const selectors = [
                'a[href*="/delete"]', 'a[href*="deleteCompany"]', 'a[href*="deleteDepartment"]', 'a[href*="deleteSubDepartment"]', 'a[href*="deletePosition"]', 'a[href*="deleteRole"]',
                'a[href*="toggleStatus"]', 'a[href*="toggleCompany"]', 'a[href*="toggleDepartment"]', 'a[href*="toggleSubDepartment"]', 'a[href*="togglePosition"]'
            ];
            const el = e.target.closest(selectors.join(', '));
            if (el) {
                // Biarkan event default (seperti onclick="return confirm(...)") berjalan terlebih dahulu
                // Jika sudah diprevent (misal user klik Cancel), jangan eksekusi
                if (e.defaultPrevented) return;
                
                e.preventDefault();
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = el.href;
                
                // Tambahkan CSRF token (dummy untuk saat ini jika tidak ada meta tag)
                const csrfToken = document.querySelector('meta[name="csrf-token"]');
                if (csrfToken) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'csrf_token';
                    input.value = csrfToken.getAttribute('content');
                    form.appendChild(input);
                }
                
                document.body.appendChild(form);
                form.submit();
            }
        });

        // Global Morphing Loading Button on Form Submit
        document.addEventListener('submit', function(e) {
            if (e.defaultPrevented) return;
            const form = e.target;
            if (!form || form.tagName !== 'FORM') return;

            const submitBtn = e.submitter || form.querySelector('button[type="submit"]:not(:disabled)');
            if (!submitBtn || submitBtn.classList.contains('morph-submit-btn')) return;
            if (submitBtn.closest('.btn-group-sm, .input-group')) return;
            if (submitBtn.classList.contains('is-morph-loading')) {
                e.preventDefault();
                return;
            }

            const rect = submitBtn.getBoundingClientRect();
            const targetSize = Math.max(38, Math.round(rect.height || 44));
            submitBtn.style.width = rect.width + 'px';
            submitBtn.style.height = targetSize + 'px';
            submitBtn.classList.add('btn-morph-auto');

            requestAnimationFrame(() => {
                submitBtn.style.width = targetSize + 'px';
                submitBtn.style.minWidth = targetSize + 'px';
                submitBtn.classList.add('is-morph-loading');
            });

            setTimeout(() => {
                submitBtn.disabled = true;
            }, 0);
        });
    </script>
</body>
</html>
