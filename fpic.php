<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'FPIC Records';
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

// Create FPIC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_fpic') {
        $cp_number = trim($_POST['cp_number'] ?? '');
        $cno_number = trim($_POST['cno_number'] ?? '');
        $ceb_resolution = trim($_POST['ceb_resolution'] ?? '');
        $date_issued = !empty($_POST['date_issued']) ? $_POST['date_issued'] : null;
        $project_name = trim($_POST['project_name'] ?? '');
        $project_type = trim($_POST['project_type'] ?? '');
        $project_class = trim($_POST['project_class'] ?? '');
        $project_subclass = trim($_POST['project_subclass'] ?? '');
        $proponent = trim($_POST['proponent'] ?? '');
        $affected_ad_ids = isset($_POST['affected_ad_ids']) && is_array($_POST['affected_ad_ids']) ? implode(',', array_map('intval', $_POST['affected_ad_ids'])) : '';
        $investment = isset($_POST['investment']) && $_POST['investment'] !== '' ? max(0, floatval($_POST['investment'])) : 0.00;
        $date_from = !empty($_POST['date_from']) ? $_POST['date_from'] : null;
        $date_to = !empty($_POST['date_to']) ? $_POST['date_to'] : null;
        $remarks = trim($_POST['remarks'] ?? '');

        if (empty($cp_number)) {
            $message = 'Please enter CP Number.';
            $messageType = 'danger';
        } else {
            $stmt = $conn->prepare("
                INSERT INTO fpic_records
                (cp_number, cno_number, ceb_resolution, date_issued, project_name, project_type, project_class, project_subclass, proponent, affected_ad_ids, investment, date_from, date_to, remarks, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $created_by = $_SESSION['user_id'];

            if (
                $stmt->execute([
                    $cp_number,
                    $cno_number,
                    $ceb_resolution,
                    $date_issued,
                    $project_name,
                    $project_type,
                    $project_class,
                    $project_subclass,
                    $proponent,
                    $affected_ad_ids,
                    $investment,
                    $date_from,
                    $date_to,
                    $remarks,
                    $created_by
                ])
            ) {
                $newId = $conn->lastInsertId();
                logActivity($conn, 'create', 'fpic_records', $newId, 'Created FPIC: ' . $cp_number);
                $message = 'FPIC record created successfully.';
                $messageType = 'success';
            } else {
                $message = 'Error creating FPIC.';
                $messageType = 'danger';
            }
        }
    }
}

// AD dropdown options for Affected AD
$adOptions = [];
$res = $conn->query("SELECT id, ad_name FROM ancestral_domains WHERE status='active' ORDER BY ad_name");
$adOptions = $res->fetchAll();

// Dashboard metrics
$metrics = [
    'total_fpic' => 0,
    'project_large_scale' => 0,
    'project_small_scale' => 0,
    'project_government' => 0,
    'total_investment' => 0.00,
];

$res = $conn->query("SELECT project_type, investment FROM fpic_records WHERE status='active'");
$metrics_rows = $res->fetchAll();
foreach ($metrics_rows as $r) {
    $metrics['total_fpic']++;
    $metrics['total_investment'] += floatval($r['investment'] ?? 0);
    $type = strtolower(trim($r['project_type'] ?? ''));
    if (strpos($type, 'large') !== false || strpos($type, 'large scale') !== false) {
        $metrics['project_large_scale']++;
    } else if (strpos($type, 'small') !== false || strpos($type, 'small scale') !== false) {
        $metrics['project_small_scale']++;
    } else if (strpos($type, 'government') !== false || strpos($type, 'gov') !== false) {
        $metrics['project_government']++;
    }
}

// List query
$whereClause = "f.status='active'";
$params = [];
$types = '';

if ($q !== '') {
    $whereClause .= " AND (f.cp_number LIKE ? OR f.cno_number LIKE ? OR f.ceb_resolution LIKE ? OR d.ad_name LIKE ?)";
    $searchTerm = '%' . $q . '%';
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
    $types = 'ssss';
}

$sql = "
    SELECT f.id, f.cp_number, f.affected_ad_ids, f.created_at,
           GROUP_CONCAT(d.ad_name SEPARATOR ' / ') as affected_ads
    FROM fpic_records f
    LEFT JOIN ancestral_domains d ON FIND_IN_SET(d.id, f.affected_ad_ids) > 0
    WHERE $whereClause
    GROUP BY f.id, f.cp_number, f.affected_ad_ids, f.created_at
    ORDER BY f.created_at DESC
    LIMIT " . (int) $limit;

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
} else {
    $stmt = $conn->prepare($sql);
    $stmt->execute([]);
}

$fpicList = $stmt->fetchAll();

// Get view row if viewing details
if ($viewId > 0) {
    $stmt = $conn->prepare("SELECT * FROM fpic_records WHERE id = ? AND status='active' LIMIT 1");
    $stmt->execute([$viewId]);
    $viewRow = $stmt->fetch();
}

// Connection will be closed at the end of the file
// $conn = null; 
?>

<div class="container-fluid">
    <!-- Glass Page Header -->
    <div class="page-header-block mb-4"
        style="background: var(--glass-bg); backdrop-filter: var(--glass-blur); border: 1px solid var(--glass-border); border-radius: 20px; padding: 24px 28px; box-shadow: var(--glass-shadow); display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2 style="font-size: 20px; font-weight: 700; color: var(--primary-dark); margin-bottom: 4px;">
                <i class="bi bi-shield-check me-2"></i> FPIC Records
            </h2>
            <div style="font-size: 13px; color: var(--text-light); font-weight: 500;">Manage Free and Prior Informed
                Consent records</div>
        </div>
        <div class="d-flex gap-2">
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#fpicModal">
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
                    <label class="form-label fw-semibold">Search FPIC records</label>
                    <div class="input-group flex-nowrap">
                        <input class="form-control" name="q" value="<?php echo htmlspecialchars($q); ?>"
                            placeholder="Search CP, CNO, CEB, AD">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
                        <a class="btn btn-outline-secondary"
                            href="fpic.php?<?php echo http_build_query(['limit' => $limit]); ?>">Clear</a>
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
                </div>
                <div class="col-12 col-md-5 mt-3 mt-md-0 d-flex flex-wrap justify-content-md-end gap-2">
                    <?php if ($canManage): ?>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#fpicModal">
                            <i class="bi bi-plus-circle"></i> Add New
                        </button>
                        <div class="btn-group ms-0 ms-md-2">
                            <button type="button" class="btn btn-outline-primary" onclick="openImportModal('fpic')"
                                title="Import"><i class="bi bi-upload"></i></button>
                            <button type="button" class="btn btn-outline-success"
                                onclick="exportTableToExcel('fpicTable', 'FPIC_Records')" title="Export"><i
                                    class="bi bi-file-earmark-excel"></i></button>
                            <button type="button" class="btn btn-outline-secondary" onclick="window.print()"
                                title="Print"><i class="bi bi-printer"></i></button>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-4">
            <div class="status-card">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon-box bg-primary bg-opacity-10 me-3">
                        <i class="bi bi-folder text-primary"></i>
                    </div>
                    <div class="metric-label">Total FPICs</div>
                </div>
                <div class="metric-value"><?php echo number_format($metrics['total_fpic']); ?></div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="status-card">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon-box bg-success bg-opacity-10 me-3">
                        <i class="bi bi-briefcase text-success"></i>
                    </div>
                    <div class="metric-label">Project Types</div>
                </div>
                <div class="metric-value mb-2">
                    <?php echo number_format($metrics['project_large_scale'] + $metrics['project_small_scale'] + $metrics['project_government']); ?>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-light text-dark border-0 rounded-pill" style="font-size: 10px;">Large:
                        <?php echo $metrics['project_large_scale']; ?></span>
                    <span class="badge bg-light text-dark border-0 rounded-pill" style="font-size: 10px;">Small:
                        <?php echo $metrics['project_small_scale']; ?></span>
                    <span class="badge bg-light text-dark border-0 rounded-pill" style="font-size: 10px;">Gov:
                        <?php echo $metrics['project_government']; ?></span>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="status-card">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon-box bg-warning bg-opacity-10 me-3">
                        <i class="bi bi-currency-dollar text-warning"></i>
                    </div>
                    <div class="metric-label">Total Investment</div>
                </div>
                <div class="metric-value">P<?php echo number_format($metrics['total_investment'], 2); ?></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header border-bottom">CP Number / Affected AD</div>
        <div class="card-body" id="fpicList">
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="fpicTable">
                    <thead>
                        <tr>
                            <th>CP Number / Affected AD</th>
                            <th>Date Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($fpicList && count($fpicList) > 0): ?>
                            <?php foreach ($fpicList as $r): ?>
                                <?php
                                $isOpen = ($viewRow && (int) $viewRow['id'] === (int) $r['id']);
                                $baseParams = ['q' => $q, 'limit' => $limit];
                                $qsOpen = http_build_query(array_merge($baseParams, ['view' => (int) $r['id']]));
                                $qsClose = http_build_query($baseParams);
                                $affectedAds = $r['affected_ads'] ?? '—';
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold">
                                            <?php echo htmlspecialchars($r['cp_number']); ?>
                                            <?php if ($affectedAds !== '—'): ?>
                                                - <?php echo htmlspecialchars($affectedAds); ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($r['created_at'])); ?> at
                                        <?php echo date('g:i A', strtotime($r['created_at'])); ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($isOpen): ?>
                                            <a class="btn btn-sm btn-outline-primary"
                                                href="fpic.php?<?php echo $qsClose; ?>#fpicList">View</a>
                                        <?php else: ?>
                                            <a class="btn btn-sm btn-outline-primary"
                                                href="fpic.php?<?php echo $qsOpen; ?>#fpicList">View</a>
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
                                                            <?php echo htmlspecialchars($viewRow['cp_number']); ?></div>
                                                        <div class="mb-2"><strong>CNO Number:</strong>
                                                            <?php echo htmlspecialchars($viewRow['cno_number'] ?: '—'); ?></div>
                                                        <div class="mb-2"><strong>CEB Resolution:</strong>
                                                            <?php echo htmlspecialchars($viewRow['ceb_resolution'] ?: '—'); ?></div>
                                                        <div class="mb-2"><strong>Date Issued:</strong>
                                                            <?php echo $viewRow['date_issued'] ? date('M d, Y', strtotime($viewRow['date_issued'])) : '—'; ?>
                                                        </div>
                                                        <div class="mb-2"><strong>Project Name:</strong>
                                                            <?php echo htmlspecialchars($viewRow['project_name'] ?: '—'); ?></div>
                                                        <div class="mb-2"><strong>Type:</strong>
                                                            <?php echo htmlspecialchars($viewRow['project_type'] ?: '—'); ?></div>
                                                        <div class="mb-2"><strong>Class:</strong>
                                                            <?php echo htmlspecialchars($viewRow['project_class'] ?: '—'); ?></div>
                                                        <div class="mb-2"><strong>Sub Class:</strong>
                                                            <?php echo htmlspecialchars($viewRow['project_subclass'] ?: '—'); ?>
                                                        </div>
                                                        <div class="mb-2"><strong>Proponent:</strong>
                                                            <?php echo htmlspecialchars($viewRow['proponent'] ?: '—'); ?></div>
                                                        <div class="mb-2"><strong>Investment:</strong>
                                                            P<?php echo number_format(floatval($viewRow['investment']), 2); ?></div>
                                                        <div class="mb-2"><strong>Date From:</strong>
                                                            <?php echo $viewRow['date_from'] ? date('M d, Y', strtotime($viewRow['date_from'])) : '—'; ?>
                                                        </div>
                                                        <div class="mb-2"><strong>Date To:</strong>
                                                            <?php echo $viewRow['date_to'] ? date('M d, Y', strtotime($viewRow['date_to'])) : '—'; ?>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="fw-bold mb-2">Affected Ancestral Domains</div>
                                                        <?php
                                                        $adIds = !empty($viewRow['affected_ad_ids']) ? explode(',', $viewRow['affected_ad_ids']) : [];
                                                        if (!empty($adIds)):
                                                            $placeholders = implode(',', array_fill(0, count($adIds), '?'));
                                                            $stmt2 = $conn->prepare("SELECT ad_name FROM ancestral_domains WHERE id IN ($placeholders)");
                                                            $stmt2->execute($adIds);
                                                            $adRows = $stmt2->fetchAll();
                                                            foreach ($adRows as $adRow):
                                                                ?>
                                                                <div class="mb-1">• <?php echo htmlspecialchars($adRow['ad_name']); ?></div>
                                                                <?php
                                                            endforeach;
                                                            $conn2 = null;
                                                        else:
                                                            ?>
                                                            <div class="text-muted">—</div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($viewRow['remarks'])): ?>
                                                            <div class="mt-3">
                                                                <div class="fw-bold mb-2">Remarks</div>
                                                                <div><?php echo nl2br(htmlspecialchars($viewRow['remarks'])); ?></div>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="mt-3">
                                                    <a class="btn btn-sm btn-outline-secondary"
                                                        href="fpic.php?<?php echo $qsClose; ?>#fpicList">Close</a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted">No FPIC records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($fpicList && count($fpicList) > 0): ?>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <div class="text-muted">
                        Showing <strong><?php echo min($limit, count($fpicList)); ?></strong> to
                        <strong><?php echo count($fpicList); ?></strong> of <strong><?php echo count($fpicList); ?></strong>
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
            <?php endif; ?>
        </div>
    </div>

    <?php if ($canManage): ?>
        <div class="modal fade" id="fpicModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title mb-0">Add New FPIC</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST" id="fpicForm" class="needs-validation" novalidate>
                        <input type="hidden" name="action" value="create_fpic">
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">CP Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="cp_number" required>
                                    <div class="invalid-feedback">Please enter CP Number.</div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">CNO Number</label>
                                    <input type="text" class="form-control" name="cno_number">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">CEB Resolution</label>
                                    <input type="text" class="form-control" name="ceb_resolution">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Date Issued</label>
                                    <input type="date" class="form-control" name="date_issued">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Project Name</label>
                                    <input type="text" class="form-control" name="project_name">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Type</label>
                                    <select class="form-select" name="project_type">
                                        <option value="">Select Type</option>
                                        <option value="Large Scale">Large Scale</option>
                                        <option value="Small Scale">Small Scale</option>
                                        <option value="Government">Government</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Class</label>
                                    <select class="form-select" name="project_class">
                                        <option value="">Select Class</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Sub Class</label>
                                    <select class="form-select" name="project_subclass">
                                        <option value="">Select Sub Class</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Proponent</label>
                                    <input type="text" class="form-control" name="proponent">
                                    <small class="text-muted">For missing proponents please encode using <a
                                            href="module.php?m=proponents" class="text-success">Proponents
                                            Module</a></small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Affected AD</label>
                                    <select class="form-select" name="affected_ad_ids[]" multiple size="5">
                                        <?php foreach ($adOptions as $ad): ?>
                                            <option value="<?php echo (int) $ad['id']; ?>">
                                                <?php echo htmlspecialchars($ad['ad_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Investment (P)</label>
                                    <input type="number" class="form-control" name="investment" step="0.01" min="0"
                                        value="0.00">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Date From</label>
                                    <input type="date" class="form-control" name="date_from">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Date To</label>
                                    <input type="date" class="form-control" name="date_to">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Remarks</label>
                                    <textarea class="form-control" name="remarks" rows="3"></textarea>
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
                const form = document.getElementById('fpicForm');
                if (!form) return;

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

<?php
$conn = null;
require_once 'includes/footer.php';
?>