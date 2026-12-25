    </main>
    <footer style="text-align:center; padding: 20px; font-size: 12px; color: var(--text-muted); border-top: 1px solid var(--border-glass);">
        &copy; <?= date('Y'); ?> <?= htmlspecialchars($_SESSION['app_settings']['app_name_long'] ?? 'Occupational Health & Safety Portal'); ?> &mdash; <?= htmlspecialchars($_SESSION['app_settings']['company_name_long'] ?? 'BMC Project'); ?> &nbsp;|&nbsp;
        <a href="index.php?url=home/index" style="color: var(--primary); text-decoration:none;">
            <i class="fa-solid fa-house" style="font-size:11px;"></i> Halaman Utama
        </a>
    </footer>
</div>
    <!-- jQuery & Select2 JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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

