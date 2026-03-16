<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'CRMDP Records';
require_once 'includes/header.php';

$conn = getDBConnection();
$canManage = in_array($_SESSION['user_role'], ['super_admin', 'admin'], true);

$message = '';
$messageType = '';

// Tabs
$tab = sanitizeInput($_GET['tab'] ?? 'lists');
if (!in_array($tab, ['lists', 'crmdp'], true))
    $tab = 'lists';

// Filters
$q = sanitizeInput($_GET['q'] ?? '');
$limit = isset($_GET['limit']) ? max(10, min(100, intval($_GET['limit']))) : 10;
$viewId = isset($_GET['view']) ? intval($_GET['view']) : 0;
$viewRow = null;

// Create CRMDP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_crmdp') {
        $fpic_id = isset($_POST['fpic_id']) && $_POST['fpic_id'] !== '' ? intval($_POST['fpic_id']) : null;
        $ad_id = isset($_POST['ad_id']) && $_POST['ad_id'] !== '' ? intval($_POST['ad_id']) : null;
        $adsdpp_reference = isset($_POST['adsdpp_reference']) && $_POST['adsdpp_reference'] === 'yes' ? 'yes' : 'no';
        $adsdpp_year_raw = trim($_POST['adsdpp_year'] ?? '');
        $adsdpp_year = null;
        if ($adsdpp_year_raw !== '') {
            // Extract year from range like "2015 - 2018" or just "2015"
            if (preg_match('/^(\d{4})/', $adsdpp_year_raw, $matches)) {
                $adsdpp_year = intval($matches[1]);
            }
        }
        $project_title = trim($_POST['project_title'] ?? '');
        $date_formulated = !empty($_POST['date_formulated']) ? $_POST['date_formulated'] : null;

        // Handle file upload
        $document_file = null;
        if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/crmdp/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $file = $_FILES['document_file'];
            $allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
            $maxSize = 100 * 1024 * 1024; // 100MB

            if (in_array($file['type'], $allowedTypes) && $file['size'] <= $maxSize) {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $fileName = 'crmdp_' . time() . '_' . uniqid() . '.' . $ext;
                $filePath = $uploadDir . $fileName;

                if (move_uploaded_file($file['tmp_name'], $filePath)) {
                    $document_file = $fileName;
                } else {
                    $message = 'Error uploading file.';
                    $messageType = 'danger';
                }
            } else {
                $message = 'Invalid file type or file too large (max 100MB).';
                $messageType = 'danger';
            }
        }

        if (empty($message)) {
            $stmt = $conn->prepare("
                INSERT INTO crmdp_records
                (fpic_id, ad_id, adsdpp_reference, adsdpp_year, project_title, date_formulated, document_file, created_by)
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
                    $date_formulated,
                    $document_file,
                    $created_by
                ])
            ) {
                $newId = $conn->lastInsertId();
                logActivity($conn, 'create', 'crmdp_records', $newId, 'Created CRMDP record');
                $message = 'CRMDP record created successfully.';
                $messageType = 'success';
            } else {
                $message = 'Error creating CRMDP.';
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
$whereClause = "c.status='active'";
$params = [];
$types = '';

if ($q !== '') {
    $whereClause .= " AND (c.project_title LIKE ? OR f.cp_number LIKE ? OR d.ad_name LIKE ?)";
    $searchTerm = '%' . $q . '%';
    $params = [$searchTerm, $searchTerm, $searchTerm];
    $types = 'sss';
}

$sql = "
    SELECT c.id, c.project_title, c.date_formulated, c.created_at,
           f.cp_number, d.ad_name
    FROM crmdp_records c
    LEFT JOIN fpic_records f ON f.id = c.fpic_id
    LEFT JOIN ancestral_domains d ON d.id = c.ad_id
    WHERE $whereClause
    ORDER BY c.created_at DESC
    LIMIT " . (int) $limit;

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
} else {
    $stmt = $conn->prepare($sql);
    $stmt->execute([]);
}

$crmdpList = $stmt->fetchAll();

// Get view row if viewing details
if ($viewId > 0) {
    $stmt = $conn->prepare("
        SELECT c.*, f.cp_number, f.project_name as fpic_project_name, d.ad_name
        FROM crmdp_records c
        LEFT JOIN fpic_records f ON f.id = c.fpic_id
        LEFT JOIN ancestral_domains d ON d.id = c.ad_id
        WHERE c.id = ? AND c.status='active' LIMIT 1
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
            <div class="d-flex gap-2 align-items-center mb-2">
                <a class="btn btn-xs <?php echo $tab === 'lists' ? 'btn-primary' : 'btn-light text-muted'; ?> rounded-pill px-3"
                    style="font-size: 10px; font-weight: 700; border: none;"
                    href="crmdp.php?<?php echo http_build_query(['tab' => 'lists']); ?>">LISTS</a>
                <a class="btn btn-xs <?php echo $tab === 'crmdp' ? 'btn-primary' : 'btn-light text-muted'; ?> rounded-pill px-3"
                    style="font-size: 10px; font-weight: 700; border: none;"
                    href="crmdp.php?<?php echo http_build_query(['tab' => 'crmdp']); ?>">CRMDP</a>
            </div>
            <h2 style="font-size: 20px; font-weight: 700; color: var(--primary-dark); margin-bottom: 4px;">
                <i class="bi bi-shield-check me-2"></i>
                <?php echo $tab === 'lists' ? 'CRMDP Records' : 'CRMDP Overview'; ?>
            </h2>
            <div style="font-size: 13px; color: var(--text-light); font-weight: 500;">Conflict Resolution and Management
                Development Plan</div>
        </div>
        <div class="d-flex gap-2">
            <?php if ($canManage && $tab === 'lists'): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#crmdpModal">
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

    <?php if ($tab === 'crmdp'): ?>
        <div class="card">
            <div class="card-body text-muted">
                CRMDP tab content — additional CRMDP features can be added here.
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-body">
                <form class="row g-3 align-items-md-end" method="GET">
                    <input type="hidden" name="tab" value="lists">
                    <div class="col-12 col-md-5">
                        <label class="form-label fw-semibold">Search CRMDP records</label>
                        <div class="input-group flex-nowrap">
                            <input class="form-control" name="q" value="<?php echo htmlspecialchars($q); ?>"
                                placeholder="Search CRMDP...">
                            <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
                            <a class="btn btn-outline-secondary"
                                href="crmdp.php?<?php echo http_build_query(['tab' => 'lists', 'limit' => $limit]); ?>">Clear</a>
                        </div>
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label fw-semibold">Show</label>
                        <select class="form-select" name="limit" onchange="this.form.submit()">
                            <?php foreach ([10, 25, 50, 100] as $n): ?>
                                <option value="<?php echo $n; ?>" <?php echo $limit === $n ? 'selected' : ''; ?>><?php echo $n; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted d-none d-md-block">entries</small>
                    </div>
                    <div class="col-12 col-md-5 mt-3 mt-md-0">
                        <?php if ($canManage && $tab === 'lists'): ?>
                            <div class="d-flex flex-wrap justify-content-md-end gap-2">
                                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#crmdpModal">
                                    <i class="bi bi-plus-circle"></i> Add New
                                </button>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-outline-primary" onclick="openImportModal('crmdp')"
                                        title="Import"><i class="bi bi-upload"></i></button>
                                    <button type="button" class="btn btn-outline-success"
                                        onclick="exportTableToExcel('crmdpTable', 'CRMDP_Records')" title="Export"><i
                                            class="bi bi-file-earmark-excel"></i></button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="window.print()"
                                        title="Print"><i class="bi bi-printer"></i></button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header border-bottom">Title of the project / CP Number / Ancestral Domain</div>
            <div class="card-body" id="crmdpList">
                <div class="table-responsive">
                    <table class="table table-hover align-middle" id="crmdpTable">
                        <thead>
                            <tr>
                                <th>Title of the project / CP Number / Ancestral Domain</th>
                                <th>Date Created</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($crmdpList && count($crmdpList) > 0): ?>
                                <?php foreach ($crmdpList as $r): ?>
                                    <?php
                                    $isOpen = ($viewRow && (int) $viewRow['id'] === (int) $r['id']);
                                    $baseParams = ['tab' => 'lists', 'q' => $q, 'limit' => $limit];
                                    $qsOpen = http_build_query(array_merge($baseParams, ['view' => (int) $r['id']]));
                                    $qsClose = http_build_query($baseParams);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">
                                                <?php
                                                $parts = array_filter([
                                                    $r['project_title'] ?: null,
                                                    $r['cp_number'] ?: null,
                                                    $r['ad_name'] ?: null
                                                ]);
                                                echo htmlspecialchars(implode(' / ', $parts) ?: '—');
                                                ?>
                                            </div>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($r['created_at'])); ?> at
                                            <?php echo date('g:i A', strtotime($r['created_at'])); ?>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($isOpen): ?>
                                                <a class="btn btn-sm btn-outline-primary"
                                                    href="crmdp.php?<?php echo $qsClose; ?>#crmdpList">View</a>
                                            <?php else: ?>
                                                <a class="btn btn-sm btn-outline-primary"
                                                    href="crmdp.php?<?php echo $qsOpen; ?>#crmdpList">View</a>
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
                                                            <div class="mb-2"><strong>Date Formulated:</strong>
                                                                <?php echo $viewRow['date_formulated'] ? date('M d, Y', strtotime($viewRow['date_formulated'])) : '—'; ?>
                                                            </div>
                                                            <div class="mb-2"><strong>ADSDPP Reference:</strong>
                                                                <?php echo $viewRow['adsdpp_reference'] === 'yes' ? 'Yes' : 'No'; ?>
                                                            </div>
                                                            <?php if ($viewRow['adsdpp_reference'] === 'yes' && $viewRow['adsdpp_year']): ?>
                                                                <div class="mb-2"><strong>ADSDPP Year:</strong>
                                                                    <?php echo htmlspecialchars($viewRow['adsdpp_year']); ?></div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <?php if (!empty($viewRow['document_file'])): ?>
                                                                <div class="fw-bold mb-2">CRMDP Document</div>
                                                                <div class="mb-2">
                                                                    <a href="uploads/crmdp/<?php echo htmlspecialchars($viewRow['document_file']); ?>"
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
                                                            href="crmdp.php?<?php echo $qsClose; ?>#crmdpList">Close</a>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">No CRMDPs found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($crmdpList && count($crmdpList) > 0): ?>
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div class="text-muted">
                            Showing <strong><?php echo min($limit, count($crmdpList)); ?></strong> to
                            <strong><?php echo count($crmdpList); ?></strong> of
                            <strong><?php echo count($crmdpList); ?></strong> entries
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
            <div class="modal fade" id="crmdpModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title mb-0">ADD NEW LIST</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form method="POST" id="crmdpForm" enctype="multipart/form-data" class="needs-validation" novalidate>
                            <input type="hidden" name="action" value="create_crmdp">
                            <div class="modal-body">
                                <div class="row g-3">
                                    <div class="col-md-12">
                                        <label class="form-label">CP Number Selection</label>
                                        <select class="form-select" name="fpic_id" id="fpicSelect">
                                            <option value="">Select FPIC</option>
                                            <?php foreach ($fpicOptions as $fpic): ?>
                                                <option value="<?php echo (int) $fpic['id']; ?>"
                                                    data-project="<?php echo htmlspecialchars($fpic['project_name'] ?? ''); ?>">
                                                    <?php echo htmlspecialchars($fpic['cp_number']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label">Ancestral Domain</label>
                                        <select class="form-select" name="ad_id">
                                            <option value="">Select AD</option>
                                            <?php foreach ($adOptions as $ad): ?>
                                                <option value="<?php echo (int) $ad['id']; ?>">
                                                    <?php echo htmlspecialchars($ad['ad_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label">ADSDPP Reference:</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="adsdpp_reference" id="adsdppNo"
                                                value="no" checked>
                                            <label class="form-check-label" for="adsdppNo">No ADSDPP Reference</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="adsdpp_reference" id="adsdppYes"
                                                value="yes">
                                            <label class="form-check-label" for="adsdppYes">Yes</label>
                                        </div>
                                    </div>
                                    <div class="col-md-12" id="adsdppYearGroup" style="display: none;">
                                        <label class="form-label">Year Selection</label>
                                        <select class="form-select" name="adsdpp_year" id="adsdppYear">
                                            <option value="">Select Year</option>
                                            <?php foreach ($adsdppYears as $year): ?>
                                                <option value="<?php echo htmlspecialchars($year); ?>">
                                                    <?php echo htmlspecialchars($year); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label">Title of the project:</label>
                                        <select class="form-select" name="project_title" id="projectTitle">
                                            <option value="">Select Project</option>
                                            <?php foreach ($projectTitles as $title): ?>
                                                <option value="<?php echo htmlspecialchars($title); ?>">
                                                    <?php echo htmlspecialchars($title); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label">Date Formulated</label>
                                        <input type="date" class="form-control" name="date_formulated">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">CRMDP Document File:</label>
                                        <div class="border rounded p-4 text-center"
                                            style="border: 2px dashed #c8e6c9; background-color: #f1f8f4;">
                                            <input type="file" class="form-control d-none" name="document_file"
                                                id="documentFile" accept=".pdf,.jpg,.jpeg,.png">
                                            <label for="documentFile" style="cursor: pointer;">
                                                <i class="bi bi-cloud-upload" style="font-size: 48px; color: #4caf50;"></i>
                                                <div class="mt-2">Select a file or drag and drop here</div>
                                                <small class="text-muted d-block mt-2">PDF, JPG, JPEG or PNG, file size no more
                                                    than 100MB</small>
                                            </label>
                                        </div>
                                        <div id="fileName" class="mt-2 text-muted" style="display: none;"></div>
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
                    const form = document.getElementById('crmdpForm');
                    const adsdppNo = document.getElementById('adsdppNo');
                    const adsdppYes = document.getElementById('adsdppYes');
                    const adsdppYearGroup = document.getElementById('adsdppYearGroup');
                    const fpicSelect = document.getElementById('fpicSelect');
                    const projectTitle = document.getElementById('projectTitle');
                    const documentFile = document.getElementById('documentFile');
                    const fileName = document.getElementById('fileName');

                    if (!form) return;

                    // Toggle ADSDPP year selection
                    function toggleYearGroup() {
                        adsdppYearGroup.style.display = adsdppYes.checked ? 'block' : 'none';
                        if (!adsdppYes.checked) {
                            document.getElementById('adsdppYear').value = '';
                        }
                    }

                    adsdppNo.addEventListener('change', toggleYearGroup);
                    adsdppYes.addEventListener('change', toggleYearGroup);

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
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>