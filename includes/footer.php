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

    // Save and restore sidebar scroll position
    (function () {
        const sidebarNav = document.querySelector('.app-sidebar__nav');
        if (!sidebarNav) return;

        // Restore scroll position
        const scrollPos = sessionStorage.getItem('sidebarScrollPos');
        if (scrollPos) {
            sidebarNav.scrollTop = parseInt(scrollPos, 10);
        }

        // Save scroll position before navigating away
        window.addEventListener('beforeunload', function () {
            sessionStorage.setItem('sidebarScrollPos', sidebarNav.scrollTop);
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
    setTimeout(function () {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function (alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
</script>

<!-- Generic Import Modal -->
<div class="modal fade" id="universalImportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Import from Excel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Upload an Excel (.xlsx) file to import records. Ensure the headers match the
                    system requirements.</p>
                <div class="mb-3">
                    <label for="importFile" class="form-label">Select Excel File</label>
                    <input class="form-control" type="file" id="importFile" accept=".xlsx, .xls, .csv">
                </div>
                <div id="importStatus" class="alert d-none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btnConfirmImport" disabled>Import Data</button>
            </div>
        </div>
    </div>
</div>

<script>
    let currentImportType = '';

    // Function called by pages to open the modal
    function openImportModal(type) {
        currentImportType = type;
        document.getElementById('importFile').value = '';
        document.getElementById('btnConfirmImport').disabled = true;
        document.getElementById('importStatus').classList.add('d-none');
        const modal = new bootstrap.Modal(document.getElementById('universalImportModal'));
        modal.show();
    }

    // Enable button when file selected
    document.getElementById('importFile').addEventListener('change', function () {
        document.getElementById('btnConfirmImport').disabled = !this.files.length;
    });

    // Handle Import
    document.getElementById('btnConfirmImport').addEventListener('click', function () {
        const fileInput = document.getElementById('importFile');
        if (!fileInput.files.length) return;

        const file = fileInput.files[0];
        const reader = new FileReader();

        const status = document.getElementById('importStatus');
        status.className = 'alert alert-info';
        status.textContent = 'Reading file...';
        status.classList.remove('d-none');

        reader.onload = function (e) {
            try {
                const data = new Uint8Array(e.target.result);
                const workbook = XLSX.read(data, { type: 'array' });
                const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                const jsonData = XLSX.utils.sheet_to_json(firstSheet, { defval: "" });

                status.textContent = 'Uploading ' + jsonData.length + ' records...';

                // Send to backend
                fetch('import_handler.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        type: currentImportType,
                        data: jsonData
                    })
                })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            status.className = 'alert alert-success';
                            status.textContent = result.message || 'Import successful!';
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            status.className = 'alert alert-danger';
                            status.textContent = result.message || 'Import failed.';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        status.className = 'alert alert-danger';
                        status.textContent = 'Error communicating with server.';
                    });

            } catch (err) {
                console.error(err);
                status.className = 'alert alert-danger';
                status.textContent = 'Error parsing Excel file.';
            }
        };
        reader.readAsArrayBuffer(file);
    });

    // Export Function
    function exportTableToExcel(tableId, filename) {
        const table = document.getElementById(tableId);
        if (!table) return;
        // Clone table to avoid modifying DOM
        const clone = table.cloneNode(true);
        // Remove last column (Actions)
        const rows = clone.querySelectorAll('tr');
        rows.forEach(row => {
            const cells = row.querySelectorAll('td, th');
            if (cells.length > 0) {
                cells[cells.length - 1].remove(); // Remove last cell
            }
        });

        const wb = XLSX.utils.table_to_book(clone, { sheet: "Sheet1" });
        XLSX.writeFile(wb, filename + ".xlsx");
    }
</script>
</body>

</html>