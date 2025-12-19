    </div> <!-- End main-content -->
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mobile sidebar toggle
        (function () {
            const toggle = document.getElementById('sidebarToggle');
            const overlay = document.getElementById('appOverlay');

            function closeSidebar() {
                document.body.classList.remove('sidebar-open');
            }

            function toggleSidebar() {
                document.body.classList.toggle('sidebar-open');
            }

            if (toggle) toggle.addEventListener('click', toggleSidebar);
            if (overlay) overlay.addEventListener('click', closeSidebar);

            // Close sidebar when navigating on mobile
            document.addEventListener('click', function (e) {
                const a = e.target.closest('a');
                if (!a) return;
                if (window.matchMedia('(max-width: 767.98px)').matches) {
                    closeSidebar();
                }
            });
        })();

        // Dashboard tabs (UI-only switching)
        (function () {
            const tabs = document.querySelectorAll('[data-dash-tab]');
            const panelRad = document.getElementById('dashPanelRad');
            const panelRsg = document.getElementById('dashPanelRsg');
            if (!tabs.length || !panelRad || !panelRsg) return;

            function setActive(key) {
                tabs.forEach((t) => t.classList.toggle('active', t.getAttribute('data-dash-tab') === key));
                panelRad.classList.toggle('d-none', key !== 'rad');
                panelRsg.classList.toggle('d-none', key !== 'rsg');
            }

            tabs.forEach((t) => {
                t.addEventListener('click', () => setActive(t.getAttribute('data-dash-tab')));
            });
        })();

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>

