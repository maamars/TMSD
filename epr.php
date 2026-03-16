<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'EPR Records';
require_once 'includes/header.php';

$conn = getDBConnection();
$canManage = in_array($_SESSION['user_role'], ['super_admin', 'admin'], true);

$message = '';
$messageType = '';

// Filters
$q = sanitizeInput($_GET['q'] ?? '');
$limit = isset($_GET['limit']) ? max(10, min(100, intval($_GET['limit']))) : 10;
$viewId = isset($_GET['view']) ? intval($_GET['view']) : 0;
$viewRow = null;

// Create EPR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_epr') {
        $fpic_id = isset($_POST['fpic_id']) && $_POST['fpic_id'] !== '' ? intval($_POST['fpic_id']) : null;
        $ad_id = isset($_POST['ad_id']) && $_POST['ad_id'] !== '' ? intval($_POST['ad_id']) : null;
        $adsdpp_reference = trim($_POST['adsdpp_reference'] ?? 'No ADSDPP Reference');
        $adsdpp_year_raw = trim($_POST['adsdpp_year'] ?? '');
        $adsdpp_year = null;
        if ($adsdpp_year_raw !== '') {
            // Extract year from range like "2015 - 2018" or just "2015"
            if (preg_match('/^(\d{4})/', $adsdpp_year_raw, $matches)) {
                $adsdpp_year = intval($matches[1]);
            }
        }
        $project_title = trim($_POST['project_title'] ?? '');
        $date_of_issuance = !empty($_POST['date_of_issuance']) ? $_POST['date_of_issuance'] : null;

        // Handle file upload
        $document_file = null;
        if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/epr/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $file = $_FILES['document_file'];
            $allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
            $maxSize = 10 * 1024 * 1024; // 10MB

            if (in_array($file['type'], $allowedTypes) && $file['size'] <= $maxSize) {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $fileName = 'epr_' . time() . '_' . uniqid() . '.' . $ext;
                $filePath = $uploadDir . $fileName;

                if (move_uploaded_file($file['tmp_name'], $filePath)) {
                    $document_file = $fileName;
                } else {
                    $message = 'Error uploading file.';
                    $messageType = 'danger';
                }
            } else {
                $message = 'Invalid file type or file too large (max 10MB).';
                $messageType = 'danger';
            }
        }

        if (empty($fpic_id) || empty($ad_id) || empty($adsdpp_year) || empty($project_title) || empty($date_of_issuance) || empty($document_file)) {
            if (empty($message)) {
                $message = 'Please fill in all required fields.';
                $messageType = 'danger';
            }
        } else if (empty($message)) {
            $stmt = $conn->prepare("
                INSERT INTO epr_records
                (fpic_id, ad_id, adsdpp_reference, adsdpp_year, project_title, date_of_issuance, document_file, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $created_by = $_SESSION['user_id'];

            if (
                $stmt->execute([
                    $fpic_id,
                    $ad_id,
                    $adsdpp_reference,
                    $adsdpp_year,
                    $project_title,
                    $date_of_issuance,
                    $document_file,
                    $created_by
                ])
            ) {
                $newId = $conn->lastInsertId();
                logActivity($conn, 'create', 'epr_records', $newId, 'Created EPR record');
                $message = 'EPR record created successfully.';
                $messageType = 'success';
            } else {
                $message = 'Error creating EPR.';
                $messageType = 'danger';
            }
        }
    }
}

// FPIC dropdown options
$fpicOptions = [];
$res = $conn->query("SELECT id, cp_number, project_name FROM fpic_records WHERE status='active' ORDER BY cp_number");
$fpicOptions = $res->fetchAll();

// AD dropdown options
$adOptions = [];
$res = $conn->query("SELECT id, ad_name FROM ancestral_domains WHERE status='active' ORDER BY ad_name");
$adOptions = $res->fetchAll();

// ADSDPP years for dropdown
$adsdppYears = [];
$res = $conn->query("SELECT DISTINCT inclusive_start_year, inclusive_end_year FROM adsdpp_records WHERE status='active' AND inclusive_start_year IS NOT NULL ORDER BY inclusive_start_year DESC");
$adsdpp_rows = $res->fetchAll();
foreach ($adsdpp_rows as $r) {
    if ($r['inclusive_start_year'] && $r['inclusive_end_year']) {
        $adsdppYears[] = $r['inclusive_start_year'] . ' - ' . $r['inclusive_end_year'];
    } elseif ($r['inclusive_start_year']) {
        $adsdppYears[] = $r['inclusive_start_year'];
    }
}

// Project titles from FPIC
$projectTitles = [];
$res = $conn->query("SELECT DISTINCT project_name FROM fpic_records WHERE status='active' AND project_name IS NOT NULL AND project_name != '' ORDER BY project_name");
$titles_rows = $res->fetchAll();
foreach ($titles_rows as $r) {
    $projectTitles[] = $r['project_name'];
}

// List query
$whereClause = "e.status='active'";
$params = [];
$types = '';

if ($q !== '') {
    $whereClause .= " AND (f.cp_number LIKE ? OR d.ad_name LIKE ?)";
    $searchTerm = '%' . $q . '%';
    $params = [$searchTerm, $searchTerm];
    $types = 'ss';
}

$sql = "
    SELECT e.id, e.date_of_issuance, e.created_at,
           f.cp_number, d.ad_name
    FROM epr_records e
    LEFT JOIN fpic_records f ON f.id = e.fpic_id
    LEFT JOIN ancestral_domains d ON d.id = e.ad_id
    WHERE $whereClause
    ORDER BY e.created_at DESC
    LIMIT " . (int) $limit;

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
} else {
    $stmt = $conn->prepare($sql);
    $stmt->execute([]);
}

$eprList = $stmt->fetchAll();

// Get view row if viewing details
if ($viewId > 0) {
    $stmt = $conn->prepare("
        SELECT e.*, f.cp_number, f.project_name as fpic_project_name, d.ad_name
        FROM epr_records e
        LEFT JOIN fpic_records f ON f.id = e.fpic_id
        LEFT JOIN ancestral_domains d ON d.id = e.ad_id
        WHERE e.id = ? AND e.status='active' LIMIT 1
    ");
    $stmt->execute([$viewId]);
    $viewRow = $stmt->fetch();
}

$conn = null;
?>

<div class="container-fluid">
    <!-- Glass Page Header -->
    <div class="page-header-block mb-4"
        style="background: var(--glass-bg); backdrop-filter: var(--glass-blur); border: 1px solid var(--glass-border); border-radius: 20px; padding: 24px 28px; box-shadow: var(--glass-shadow); display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2 style="font-size: 20px; font-weight: 700; color: var(--primary-dark); margin-bottom: 4px;">
                <i class="bi bi-file-earmark-check me-2"></i> EPR Records
            </h2>
            <div style="font-size: 13px; color: var(--text-light); font-weight: 500;">Exercise of Priority Rights
                records management</div>
        </div>
        <div class="d-flex gap-2">
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#eprModal">
                    <i class="bi bi-plus-circle me-2"></i> Add Record
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form class="row g-3 align-items-md-end" method="GET">
                <div class="col-12 col-md-5">
                    <label class="form-label fw-semibold">Search EPR records</label>
                    <div class="input-group flex-nowrap">
                        <input class="form-control" name="q" value="<?php echo htmlspecialchars($q); ?>"
                            placeholder="Search EPR records...">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
                        <a class="btn btn-outline-secondary"
                            href="epr.php?<?php echo http_build_query(['limit' => $limit]); ?>">Clear</a>
                    </div>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label fw-semibold">Show</label>
                    <div class="d-flex align-items-center gap-1">
                        <select class="form-select flex-grow-1" name="limit" onchange="this.form.submit()">
                            <?php foreach ([10, 25, 50, 100] as $n): ?>
                                <option value="<?php echo $n; ?>" <?php echo $limit === $n ? 'selected' : ''; ?>>
                                    <?php echo $n; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted d-none d-md-inline-block">entries</small>
                    </div>
                </div>
                <div class="col-12 col-md-5 mt-3 mt-md-0 d-flex flex-wrap justify-content-md-end gap-2">
                    <?php if ($canManage): ?>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#eprModal">
                            <i class="bi bi-plus-circle"></i> Add New
                        </button>
                        <div class="btn-group ms-0 ms-md-2">
                            <button type="button" class="btn btn-outline-primary" onclick="openImportModal('epr')"
                                title="Import"><i class="bi bi-upload"></i></button>
                            <button type="button" class="btn btn-outline-success"
                                onclick="exportTableToExcel('eprTable', 'EPR_Records')" title="Export"><i
                                    class="bi bi-file-earmark-excel"></i></button>
                            <button type="button" class="btn btn-outline-secondary" onclick="window.print()"
                                title="Print"><i class="bi bi-printer"></i></button>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header border-bottom">Certificate of Precondition Number / Ancestral Domain</div>
        <div class="card-body" id="eprList">
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="eprTable">
                    <thead>
                        <tr>
                            <th>Certificate of Precondition Number / Ancestral Domain</th>
                            <th>Date Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($eprList && count($eprList) > 0): ?>
                            <?php foreach ($eprList as $r): ?>
                                <?php
                                $isOpen = ($viewRow && (int) $viewRow['id'] === (int) $r['id']);
                                $baseParams = ['q' => $q, 'limit' => $limit];
                                $qsOpen = http_build_query(array_merge($baseParams, ['view' => (int) $r['id']]));
                                $qsClose = http_build_query($baseParams);
                                $displayText = array_filter([$r['cp_number'], $r['ad_name']]);
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold">
                                            <?php echo htmlspecialchars(implode(' / ', $displayText) ?: '—'); ?>
                                        </div>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($r['created_at'])); ?> at
                                        <?php echo date('g:i A', strtotime($r['created_at'])); ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($isOpen): ?>
                                            <a class="btn btn-sm btn-outline-primary"
                                                href="epr.php?<?php echo $qsClose; ?>#eprList">View</a>
                                        <?php else: ?>
                                            <a class="btn btn-sm btn-outline-primary"
                                                href="epr.php?<?php echo $qsOpen; ?>#eprList">View</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php if ($isOpen && $viewRow): ?>
                                    <tr>
                                        <td colspan="3" class="p-0">
                                            <div class="border-top bg-light p-4">
                                                <div class="row g-3">
                                                    <div class="col-md-6">
                                                        <div class="fw-bold mb-2">Basic Information</div>
                                                        <div class="mb-2"><strong>CP Number:</strong>
                                                            <?php echo htmlspecialchars($viewRow['cp_number'] ?: '—'); ?></div>
                                                        <div class="mb-2"><strong>Ancestral Domain:</strong>
                                                            <?php echo htmlspecialchars($viewRow['ad_name'] ?: '—'); ?></div>
                                                        <div class="mb-2"><strong>Project Title:</strong>
                                                            <?php echo htmlspecialchars($viewRow['project_title'] ?: '—'); ?></div>
                                                        <div class="mb-2"><strong>Date of Issuance:</strong>
                                                            <?php echo $viewRow['date_of_issuance'] ? date('M d, Y', strtotime($viewRow['date_of_issuance'])) : '—'; ?>
                                                        </div>
                                                        <div class="mb-2"><strong>ADSDPP Reference:</strong>
                                                            <?php echo htmlspecialchars($viewRow['adsdpp_reference'] ?: '—'); ?>
                                                        </div>
                                                        <?php if ($viewRow['adsdpp_year']): ?>
                                                            <div class="mb-2"><strong>ADSDPP Year:</strong>
                                                                <?php echo htmlspecialchars($viewRow['adsdpp_year']); ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <?php if (!empty($viewRow['document_file'])): ?>
                                                            <div class="fw-bold mb-2">EPR Document</div>
                                                            <div class="mb-2">
                                                                <a href="uploads/epr/<?php echo htmlspecialchars($viewRow['document_file']); ?>"
                                                                    target="_blank" class="btn btn-sm btn-outline-primary">
                                                                    <i class="bi bi-file-earmark"></i> View Document
                                                                </a>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div class="mb-2"><strong>Date Created:</strong>
                                                            <?php echo date('M d, Y', strtotime($viewRow['created_at'])); ?> at
                                                            <?php echo date('g:i A', strtotime($viewRow['created_at'])); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="mt-3">
                                                    <a class="btn btn-sm btn-outline-secondary"
                                                        href="epr.php?<?php echo $qsClose; ?>#eprList">Close</a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted">No EPR records found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($eprList && count($eprList) > 0): ?>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <div class="text-muted">
                        Showing <strong><?php echo min($limit, count($eprList)); ?></strong> to
                        <strong><?php echo count($eprList); ?></strong> of <strong><?php echo count($eprList); ?></strong>
                        entries
                    </div>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item disabled"><a class="page-link" href="#">&laquo; First</a></li>
                            <li class="page-item disabled"><a class="page-link" href="#">&lt; Prev</a></li>
                            <li class="page-item active"><a class="page-link" href="#">1</a></li>
                            <li class="page-item disabled"><a class="page-link" href="#">Next &gt;</a></li>
                            <li class="page-item disabled"><a class="page-link" href="#">Last &raquo;</a></li>
                        </ul>
                    </nav>
                </div>
            <?php else: ?>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <div class="text-muted">
                        Showing <strong>0</strong> to <strong>0</strong> of <strong>0</strong> entries
                    </div>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item disabled"><a class="page-link" href="#">&laquo; First</a></li>
                            <li class="page-item disabled"><a class="page-link" href="#">&lt; Prev</a></li>
                            <li class="page-item active"><a class="page-link" href="#">1</a></li>
                            <li class="page-item disabled"><a class="page-link" href="#">Next &gt;</a></li>
                            <li class="page-item disabled"><a class="page-link" href="#">Last &raquo;</a></li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($canManage): ?>
        <div class="modal fade" id="eprModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title mb-0">Add New EPR</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST" id="eprForm" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <input type="hidden" name="action" value="create_epr">
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label">CP Number Selection <span class="text-danger">*</span></label>
                                    <select class="form-select" name="fpic_id" id="eprFpicSelect" required>
                                        <option value="">Select FPIC</option>
                                        <?php foreach ($fpicOptions as $fpic): ?>
                                            <option value="<?php echo (int) $fpic['id']; ?>"
                                                data-project="<?php echo htmlspecialchars($fpic['project_name'] ?? ''); ?>">
                                                <?php echo htmlspecialchars($fpic['cp_number']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Please select CP Number.</div>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label">Ancestral Domain <span class="text-danger">*</span></label>
                                    <select class="form-select" name="ad_id" required>
                                        <option value="">Select AD</option>
                                        <?php foreach ($adOptions as $ad): ?>
                                            <option value="<?php echo (int) $ad['id']; ?>">
                                                <?php echo htmlspecialchars($ad['ad_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Please select Ancestral Domain.</div>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label">ADSDPP Reference</label>
                                    <input type="text" class="form-control" name="adsdpp_reference"
                                        value="No ADSDPP Reference">
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label">Select Year <span class="text-danger">*</span></label>
                                    <select class="form-select" name="adsdpp_year" id="eprAdsdppYear" required>
                                        <option value="">Select Year</option>
                                        <?php foreach ($adsdppYears as $year): ?>
                                            <option value="<?php echo htmlspecialchars($year); ?>">
                                                <?php echo htmlspecialchars($year); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Please select Year.</div>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label">Title of the project <span
                                            class="text-danger">*</span></label>
                                    <select class="form-select" name="project_title" id="eprProjectTitle" required>
                                        <option value="">Select Project</option>
                                        <?php foreach ($projectTitles as $title): ?>
                                            <option value="<?php echo htmlspecialchars($title); ?>">
                                                <?php echo htmlspecialchars($title); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Please select Project Title.</div>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label">Date of Issuance <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="date_of_issuance" required>
                                    <div class="invalid-feedback">Please enter Date of Issuance.</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">EPR Document File <span class="text-danger">*</span></label>
                                    <div class="border rounded p-4 text-center"
                                        style="border: 2px dashed #c8e6c9; background-color: #f1f8f4;">
                                        <input type="file" class="form-control d-none" name="document_file"
                                            id="eprDocumentFile" accept=".pdf,.jpg,.jpeg,.png" required>
                                        <label for="eprDocumentFile" style="cursor: pointer;">
                                            <i class="bi bi-cloud-upload" style="font-size: 48px; color: #4caf50;"></i>
                                            <div class="mt-2">Select a file or drag and drop here</div>
                                            <small class="text-muted d-block mt-2">PDF, JPG, JPEG or PNG. File size no more
                                                than 10MB</small>
                                        </label>
                                    </div>
                                    <div id="eprFileName" class="mt-2 text-muted" style="display: none;"></div>
                                    <div class="invalid-feedback">Please upload EPR Document File.</div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success">Submit</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            (function () {
                const form = document.getElementById('eprForm');
                const fpicSelect = document.getElementById('eprFpicSelect');
                const projectTitle = document.getElementById('eprProjectTitle');
                const documentFile = document.getElementById('eprDocumentFile');
                const fileName = document.getElementById('eprFileName');

                if (!form) return;

                // Auto-fill project title from FPIC selection
                fpicSelect.addEventListener('change', function () {
                    const selected = fpicSelect.options[fpicSelect.selectedIndex];
                    const project = selected.getAttribute('data-project');
                    if (project) {
                        // Try to find matching project title
                        for (let opt of projectTitle.options) {
                            if (opt.value === project) {
                                projectTitle.value = project;
                                break;
                            }
                        }
                    }
                });

                // Show selected file name
                documentFile.addEventListener('change', function (e) {
                    if (e.target.files.length > 0) {
                        fileName.textContent = 'Selected: ' + e.target.files[0].name;
                        fileName.style.display = 'block';
                    } else {
                        fileName.style.display = 'none';
                    }
                });

                // Drag and drop
                const dropZone = documentFile.closest('.border');
                ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                    dropZone.addEventListener(eventName, preventDefaults, false);
                });

                function preventDefaults(e) {
                    e.preventDefault();
                    e.stopPropagation();
                }

                ['dragenter', 'dragover'].forEach(eventName => {
                    dropZone.addEventListener(eventName, () => {
                        dropZone.style.backgroundColor = '#e8f5e9';
                    }, false);
                });

                ['dragleave', 'drop'].forEach(eventName => {
                    dropZone.addEventListener(eventName, () => {
                        dropZone.style.backgroundColor = '#f1f8f4';
                    }, false);
                });

                dropZone.addEventListener('drop', (e) => {
                    const dt = e.dataTransfer;
                    const files = dt.files;
                    documentFile.files = files;
                    if (files.length > 0) {
                        fileName.textContent = 'Selected: ' + files[0].name;
                        fileName.style.display = 'block';
                    }
                }, false);

                form.addEventListener('submit', function (e) {
                    if (!form.checkValidity()) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                    form.classList.add('was-validated');
                });
            })();
        </script>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>