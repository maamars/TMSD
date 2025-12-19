<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'ADSDPP Records';
require_once 'includes/header.php';

$conn = getDBConnection();
$canManage = in_array($_SESSION['user_role'], ['super_admin', 'admin'], true);

$message = '';
$messageType = '';

// Tabs
$tab = sanitizeInput($_GET['tab'] ?? 'records');
if (!in_array($tab, ['records', 'investment'], true)) $tab = 'records';

// Filters
$q = sanitizeInput($_GET['q'] ?? '');
$limit = isset($_GET['limit']) ? max(10, min(100, intval($_GET['limit']))) : 10;
$viewId = isset($_GET['view']) ? intval($_GET['view']) : 0;
$viewRow = null;

// Create ADSDPP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_adsdpp') {
        $ad_id = isset($_POST['ad_id']) ? intval($_POST['ad_id']) : 0;
        $year_formulated = isset($_POST['year_formulated']) && $_POST['year_formulated'] !== '' ? intval($_POST['year_formulated']) : null;
        $inclusive_start_year = isset($_POST['inclusive_start_year']) && $_POST['inclusive_start_year'] !== '' ? intval($_POST['inclusive_start_year']) : null;
        $inclusive_end_year = isset($_POST['inclusive_end_year']) && $_POST['inclusive_end_year'] !== '' ? intval($_POST['inclusive_end_year']) : null;
        $lgu_adoption_year = isset($_POST['lgu_adoption_year']) && $_POST['lgu_adoption_year'] !== '' ? intval($_POST['lgu_adoption_year']) : null;
        $enhanced_version_year = isset($_POST['enhanced_version_year']) && $_POST['enhanced_version_year'] !== '' ? intval($_POST['enhanced_version_year']) : null;

        $total_projects = isset($_POST['total_projects']) && $_POST['total_projects'] !== '' ? max(0, intval($_POST['total_projects'])) : 0;
        $completed_projects = isset($_POST['completed_projects']) && $_POST['completed_projects'] !== '' ? max(0, intval($_POST['completed_projects'])) : 0;
        $ongoing_projects = isset($_POST['ongoing_projects']) && $_POST['ongoing_projects'] !== '' ? max(0, intval($_POST['ongoing_projects'])) : 0;

        if ($ad_id <= 0) {
            $message = 'Please select an AD Name.';
            $messageType = 'danger';
        } else if ($inclusive_start_year !== null && $inclusive_end_year !== null && $inclusive_end_year < $inclusive_start_year) {
            $message = 'Inclusive Years: End Year must be greater than or equal to Start Year.';
            $messageType = 'danger';
        } else {
            // Ensure AD exists
            $stmt = $conn->prepare("SELECT id, ad_name FROM ancestral_domains WHERE id = ? AND status='active' LIMIT 1");
            $stmt->bind_param("i", $ad_id);
            $stmt->execute();
            $res = $stmt->get_result();
            $adRow = $res->fetch_assoc();
            $stmt->close();

            if (!$adRow) {
                $message = 'Selected AD does not exist.';
                $messageType = 'danger';
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO adsdpp_records
                    (ad_id, year_formulated, inclusive_start_year, inclusive_end_year, lgu_adoption_year, enhanced_version_year, total_projects, completed_projects, ongoing_projects, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $created_by = $_SESSION['user_id'];
                // Use strings for nullable ints
                $yf = $year_formulated === null ? null : (string)$year_formulated;
                $isy = $inclusive_start_year === null ? null : (string)$inclusive_start_year;
                $iey = $inclusive_end_year === null ? null : (string)$inclusive_end_year;
                $lay = $lgu_adoption_year === null ? null : (string)$lgu_adoption_year;
                $evy = $enhanced_version_year === null ? null : (string)$enhanced_version_year;
                $stmt->bind_param(
                    "isssssiiii",
                    $ad_id,
                    $yf,
                    $isy,
                    $iey,
                    $lay,
                    $evy,
                    $total_projects,
                    $completed_projects,
                    $ongoing_projects,
                    $created_by
                );

                if ($stmt->execute()) {
                    $newId = $conn->insert_id;
                    logActivity($conn, 'create', 'adsdpp_records', $newId, 'Created ADSDPP for AD: ' . ($adRow['ad_name'] ?? ''));
                    $message = 'ADSDPP record created successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Error creating ADSDPP: ' . $conn->error;
                    $messageType = 'danger';
                }
                $stmt->close();
            }
        }
    }
}

// AD dropdown options
$adOptions = [];
$res = $conn->query("SELECT id, ad_name FROM ancestral_domains WHERE status='active' ORDER BY ad_name");
if ($res) {
    while ($r = $res->fetch_assoc()) $adOptions[] = $r;
}

// Dashboard metrics
$currentYear = (int)date('Y');
$metrics = [
    'total_adsdpp' => 0,
    'lgu_lt5' => 0,
    'lgu_5to10' => 0,
    'lgu_10plus' => 0,
    'lgu_none' => 0,
    'enh_lt5' => 0,
    'enh_5to10' => 0,
    'enh_10plus' => 0,
    'enh_none' => 0,
    'projects_total' => 0,
    'projects_government' => 0,
    'projects_large_scale' => 0,
    'projects_small_scale' => 0,
];

$res = $conn->query("SELECT * FROM adsdpp_records WHERE status='active'");
$rowsForDashboard = [];
if ($res) {
    while ($r = $res->fetch_assoc()) $rowsForDashboard[] = $r;
}
$metrics['total_adsdpp'] = count($rowsForDashboard);
foreach ($rowsForDashboard as $r) {
    $metrics['projects_total'] += (int)($r['total_projects'] ?? 0);
    $metrics['projects_government'] += (int)($r['government_basic_services'] ?? 0);
    $metrics['projects_large_scale'] += (int)($r['large_scale_projects'] ?? 0);
    $metrics['projects_small_scale'] += (int)($r['small_scale_projects'] ?? 0);

    $lguYear = $r['lgu_adoption_year'] !== null && trim((string)$r['lgu_adoption_year']) !== '' ? (int)$r['lgu_adoption_year'] : null;
    if ($lguYear === null || $lguYear <= 0) {
        $metrics['lgu_none']++;
    } else {
        $age = max(0, $currentYear - $lguYear);
        if ($age < 5) $metrics['lgu_lt5']++;
        else if ($age < 10) $metrics['lgu_5to10']++;
        else $metrics['lgu_10plus']++;
    }

    $enhYear = $r['enhanced_version_year'] !== null && trim((string)$r['enhanced_version_year']) !== '' ? (int)$r['enhanced_version_year'] : null;
    if ($enhYear === null || $enhYear <= 0) {
        $metrics['enh_none']++;
    } else {
        $age = max(0, $currentYear - $enhYear);
        if ($age < 5) $metrics['enh_lt5']++;
        else if ($age < 10) $metrics['enh_5to10']++;
        else $metrics['enh_10plus']++;
    }
}

// List query
if ($q !== '') {
    $stmt = $conn->prepare("
        SELECT a.id, a.ad_id, d.ad_name, a.year_formulated, a.inclusive_start_year, a.inclusive_end_year, a.created_at
        FROM adsdpp_records a
        JOIN ancestral_domains d ON d.id = a.ad_id
        WHERE a.status='active' AND d.ad_name LIKE CONCAT('%', ?, '%')
        ORDER BY a.created_at DESC
        LIMIT ?
    ");
    $stmt->bind_param("si", $q, $limit);
    $stmt->execute();
    $adsdppList = $stmt->get_result();
    $stmt->close();
} else {
    $stmt = $conn->prepare("
        SELECT a.id, a.ad_id, d.ad_name, a.year_formulated, a.inclusive_start_year, a.inclusive_end_year, a.created_at
        FROM adsdpp_records a
        JOIN ancestral_domains d ON d.id = a.ad_id
        WHERE a.status='active'
        ORDER BY a.created_at DESC
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $adsdppList = $stmt->get_result();
    $stmt->close();
}

// View details (selected ADSDPP)
if ($viewId > 0 && $tab === 'records') {
    $stmt = $conn->prepare("
        SELECT a.*, d.ad_name
        FROM adsdpp_records a
        JOIN ancestral_domains d ON d.id = a.ad_id
        WHERE a.id = ? AND a.status='active'
        LIMIT 1
    ");
    $stmt->bind_param("i", $viewId);
    $stmt->execute();
    $res = $stmt->get_result();
    $viewRow = $res->fetch_assoc();
    $stmt->close();
}

$conn->close();

// Year options
$years = [];
for ($y = $currentYear + 1; $y >= 1990; $y--) $years[] = $y;
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <div class="d-flex gap-3 align-items-center mb-2">
                <a class="btn btn-sm <?php echo $tab === 'records' ? 'btn-success' : 'btn-outline-secondary'; ?>" href="adsdpp.php?<?php echo http_build_query(['tab'=>'records']); ?>">ADSDPP RECORDS</a>
                <a class="btn btn-sm <?php echo $tab === 'investment' ? 'btn-success' : 'btn-outline-secondary'; ?>" href="adsdpp.php?<?php echo http_build_query(['tab'=>'investment']); ?>">INVESTMENT PLAN</a>
            </div>
            <h2 class="mb-0">ADSDPP RECORDS</h2>
        </div>

        <?php if ($canManage && $tab === 'records'): ?>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#adsdppModal">
                <i class="bi bi-plus-circle"></i> ADD NEW ADSDPP
            </button>
        <?php endif; ?>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($tab === 'investment'): ?>
        <div class="card">
            <div class="card-body text-muted">
                Investment Plan UI placeholder — connect to your Investment Plan dataset when ready.
            </div>
        </div>
    <?php else: ?>
        <div class="card mb-3">
            <div class="card-body">
                <form class="row g-2 align-items-end" method="GET">
                    <input type="hidden" name="tab" value="records">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Search ADSDPP records</label>
                        <div class="input-group">
                            <input class="form-control" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Search ADSDPP records...">
                            <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
                            <a class="btn btn-outline-secondary" href="adsdpp.php?<?php echo http_build_query(['tab'=>'records','limit'=>$limit]); ?>">Clear</a>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Show</label>
                        <select class="form-select" name="limit" onchange="this.form.submit()">
                            <?php foreach ([10,25,50,100] as $n): ?>
                                <option value="<?php echo $n; ?>" <?php echo $limit===$n ? 'selected' : ''; ?>><?php echo $n; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <div class="fw-bold mb-3">ADSDPP Dashboard</div>
                <div class="row g-3">
                    <!-- LGU Adoption Card -->
                    <div class="col-lg-4">
                        <div class="border rounded-3 p-4 h-100 bg-white shadow-sm">
                            <div class="d-flex align-items-center mb-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; background-color: #9c27b0;">
                                    <i class="bi bi-shield-check text-white" style="font-size: 24px;"></i>
                                </div>
                                <div class="fw-bold" style="font-size: 1.1rem;">LGU Adoption</div>
                            </div>
                            <div class="fs-3 fw-bold text-center mb-3"><?php echo $metrics['lgu_lt5'] + $metrics['lgu_5to10'] + $metrics['lgu_10plus'] + $metrics['lgu_none']; ?></div>
                            <div class="d-flex flex-row gap-2 mb-2">
                                <div class="rounded p-2 flex-fill" style="background-color: #c8e6c9;">
                                    <span class="fw-semibold">&lt;5 yrs: <?php echo $metrics['lgu_lt5']; ?></span>
                                </div>
                                <div class="rounded p-2 flex-fill" style="background-color: #fff9c4;">
                                    <span class="fw-semibold">&lt;10 yrs: <?php echo $metrics['lgu_5to10']; ?></span>
                                </div>
                                <div class="rounded p-2 flex-fill" style="background-color: #ffcdd2;">
                                    <span class="fw-semibold">10+ yrs: <?php echo $metrics['lgu_10plus']; ?></span>
                                </div>
                            </div>
                            <div class="rounded p-2" style="background-color: #e1bee7;">
                                <span class="fw-semibold">No LGU Adoption: <?php echo $metrics['lgu_none']; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Enhanced Versions Card -->
                    <div class="col-lg-4">
                        <div class="border rounded-3 p-4 h-100 bg-white shadow-sm">
                            <div class="d-flex align-items-center mb-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; background-color: #ff9800;">
                                    <i class="bi bi-lightning-charge text-white" style="font-size: 24px;"></i>
                                </div>
                                <div class="fw-bold" style="font-size: 1.1rem;">Enhanced Versions</div>
                            </div>
                            <div class="fs-3 fw-bold text-center mb-3"><?php echo $metrics['enh_lt5'] + $metrics['enh_5to10'] + $metrics['enh_10plus'] + $metrics['enh_none']; ?></div>
                            <div class="d-flex flex-row gap-2 mb-2">
                                <div class="rounded p-2 flex-fill" style="background-color: #c8e6c9;">
                                    <span class="fw-semibold">&lt;5 years: <?php echo $metrics['enh_lt5']; ?></span>
                                </div>
                                <div class="rounded p-2 flex-fill" style="background-color: #fff9c4;">
                                    <span class="fw-semibold">&lt;10 years: <?php echo $metrics['enh_5to10']; ?></span>
                                </div>
                                <div class="rounded p-2 flex-fill" style="background-color: #ffcdd2;">
                                    <span class="fw-semibold">10+ years: <?php echo $metrics['enh_10plus']; ?></span>
                                </div>
                            </div>
                            <div class="rounded p-2" style="background-color: #e1bee7;">
                                <span class="fw-semibold">No Enhanced: <?php echo $metrics['enh_none']; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Total Projects Card -->
                    <div class="col-lg-4">
                        <div class="border rounded-3 p-4 h-100 bg-white shadow-sm">
                            <div class="d-flex align-items-center mb-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; background-color: #4caf50;">
                                    <i class="bi bi-lightning-charge text-white" style="font-size: 24px;"></i>
                                </div>
                                <div class="fw-bold" style="font-size: 1.1rem;">Total Projects</div>
                            </div>
                            <div class="fs-3 fw-bold text-center mb-3"><?php echo number_format($metrics['projects_total']); ?></div>
                            <div class="d-flex flex-row flex-wrap gap-2">
                                <div class="rounded p-2 flex-fill" style="background-color: #ffe0b2;">
                                    <span class="fw-semibold">Government Basic Services: <?php echo $metrics['projects_government']; ?></span>
                                </div>
                                <div class="rounded p-2 flex-fill" style="background-color: #ffe0b2;">
                                    <span class="fw-semibold">Large Scale Projects: <?php echo $metrics['projects_large_scale']; ?></span>
                                </div>
                                <div class="rounded p-2 flex-fill" style="background-color: #ffe0b2;">
                                    <span class="fw-semibold">Small Scale Projects: <?php echo $metrics['projects_small_scale']; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="ad-listbar">AD Name / Inclusive Years</div>
            <div class="card-body" id="adsdppList">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>AD Name / Inclusive Years</th>
                                <th>Date Created</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($adsdppList && $adsdppList->num_rows > 0): ?>
                                <?php while ($r = $adsdppList->fetch_assoc()): ?>
                                    <?php
                                        $isOpen = ($viewRow && (int)$viewRow['id'] === (int)$r['id']);
                                        $baseParams = ['tab' => 'records', 'q' => $q, 'limit' => $limit];
                                        $qsOpen = http_build_query(array_merge($baseParams, ['view' => (int)$r['id']]));
                                        $qsClose = http_build_query($baseParams);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">
                                                <?php
                                                    $start = $r['inclusive_start_year'] ?? '';
                                                    $end = $r['inclusive_end_year'] ?? '';
                                                    $range = ($start && $end) ? ($start . ' - ' . $end) : '—';
                                                    echo htmlspecialchars($r['ad_name'] . ' - ' . $range);
                                                ?>
                                            </div>
                                        </td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($r['created_at'])); ?></td>
                                        <td class="text-end">
                                            <?php if ($isOpen): ?>
                                                <a class="btn btn-sm btn-outline-primary" href="adsdpp.php?<?php echo $qsClose; ?>#adsdppList">View</a>
                                            <?php else: ?>
                                                <a class="btn btn-sm btn-outline-primary" href="adsdpp.php?<?php echo $qsOpen; ?>#adsdppList">View</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>

                                    <?php if ($isOpen): ?>
                                        <tr>
                                            <td colspan="3" class="p-0">
                                                <div class="p-3 border-top bg-white">
                                                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                                        <div class="fw-bold"><?php echo htmlspecialchars($viewRow['ad_name'] ?? ''); ?></div>
                                                        <a class="btn btn-sm btn-outline-secondary" href="adsdpp.php?<?php echo $qsClose; ?>#adsdppList">Close</a>
                                                    </div>

                                                    <div class="row g-3">
                                                        <div class="col-lg-8">
                                                            <div class="fw-semibold mb-2">ADSDPP Details</div>
                                                            <div class="row g-2">
                                                                <div class="col-md-6">
                                                                    <div class="text-muted">Year Formulated</div>
                                                                    <div class="fw-semibold"><?php echo ($viewRow['year_formulated'] ?? '') !== '' ? htmlspecialchars($viewRow['year_formulated']) : '—'; ?></div>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <div class="text-muted">Inclusive Years</div>
                                                                    <div class="fw-semibold">
                                                                        <?php
                                                                            $s = $viewRow['inclusive_start_year'] ?? null;
                                                                            $e = $viewRow['inclusive_end_year'] ?? null;
                                                                            echo ($s && $e) ? htmlspecialchars($s . ' - ' . $e) : '—';
                                                                        ?>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <div class="text-muted">LGU Adoption Year</div>
                                                                    <div class="fw-semibold"><?php echo ($viewRow['lgu_adoption_year'] ?? '') !== '' ? htmlspecialchars($viewRow['lgu_adoption_year']) : '—'; ?></div>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <div class="text-muted">Enhanced Version Year</div>
                                                                    <div class="fw-semibold"><?php echo ($viewRow['enhanced_version_year'] ?? '') !== '' ? htmlspecialchars($viewRow['enhanced_version_year']) : '—'; ?></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-4">
                                                            <div class="fw-semibold mb-2">Projects</div>
                                                            <div class="d-flex flex-column gap-2">
                                                                <div class="border rounded-3 p-2">
                                                                    <div class="text-muted">Total</div>
                                                                    <div class="fw-bold"><?php echo number_format((int)($viewRow['total_projects'] ?? 0)); ?></div>
                                                                </div>
                                                                <div class="border rounded-3 p-2">
                                                                    <div class="text-muted">Completed</div>
                                                                    <div class="fw-bold"><?php echo number_format((int)($viewRow['completed_projects'] ?? 0)); ?></div>
                                                                </div>
                                                                <div class="border rounded-3 p-2">
                                                                    <div class="text-muted">Ongoing</div>
                                                                    <div class="fw-bold"><?php echo number_format((int)($viewRow['ongoing_projects'] ?? 0)); ?></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">No ADSDPP records found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($adsdppList && $adsdppList->num_rows > 0): ?>
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div class="text-muted">
                            Showing <strong><?php echo min($limit, $adsdppList->num_rows); ?></strong> to <strong><?php echo $adsdppList->num_rows; ?></strong> of <strong><?php echo $adsdppList->num_rows; ?></strong> entries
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
        <div class="modal fade" id="adsdppModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-0">ADSDPP</h5>
                            <small class="text-muted">Step <span id="adsStepText">1</span> of 2</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST" id="adsForm" class="needs-validation" novalidate>
                        <input type="hidden" name="action" value="create_adsdpp">
                        <div class="modal-body">
                            <div class="progress mb-3" style="height: 6px;">
                                <div class="progress-bar" id="adsStepBar" role="progressbar" style="width: 50%; background: var(--primary-color);"></div>
                            </div>

                            <div id="adsStep1">
                                <div class="row g-3">
                                    <div class="col-md-12">
                                        <label class="form-label">AD Name <span class="text-danger">*</span></label>
                                        <select class="form-select" name="ad_id" required>
                                            <option value="" selected disabled hidden></option>
                                            <?php foreach ($adOptions as $ad): ?>
                                                <option value="<?php echo (int)$ad['id']; ?>"><?php echo htmlspecialchars($ad['ad_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">Please select an AD Name.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Year Formulated</label>
                                        <select class="form-select" name="year_formulated">
                                            <option value="">—</option>
                                            <?php foreach ($years as $y): ?>
                                                <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label">Inclusive Years of ADSDPP</label>
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <select class="form-select" name="inclusive_start_year">
                                                    <option value="">Start Year</option>
                                                    <?php foreach ($years as $y): ?>
                                                        <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <select class="form-select" name="inclusive_end_year">
                                                    <option value="">End Year</option>
                                                    <?php foreach ($years as $y): ?>
                                                        <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="adsStep2" class="d-none">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">LGU Adoption Year</label>
                                        <select class="form-select" name="lgu_adoption_year">
                                            <option value="">No LGU Adoption</option>
                                            <?php foreach ($years as $y): ?>
                                                <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Enhanced Version Year</label>
                                        <select class="form-select" name="enhanced_version_year">
                                            <option value="">Not Enhanced</option>
                                            <?php foreach ($years as $y): ?>
                                                <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Total Projects</label>
                                        <input type="number" class="form-control" name="total_projects" min="0" value="0">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Completed Projects</label>
                                        <input type="number" class="form-control" name="completed_projects" min="0" value="0">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Ongoing Projects</label>
                                        <input type="number" class="form-control" name="ongoing_projects" min="0" value="0">
                                    </div>
                                    <div class="col-12 text-muted" style="font-size:0.95rem;">
                                        Step 2 is optional — you can expand this later with more ADSDPP sections.
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-outline-secondary d-none" id="adsBackBtn">Back</button>
                            <button type="button" class="btn btn-success" id="adsNextBtn">Next</button>
                            <button type="submit" class="btn btn-success d-none" id="adsSaveBtn">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            (function () {
                const form = document.getElementById('adsForm');
                const step1 = document.getElementById('adsStep1');
                const step2 = document.getElementById('adsStep2');
                const stepText = document.getElementById('adsStepText');
                const bar = document.getElementById('adsStepBar');
                const next = document.getElementById('adsNextBtn');
                const back = document.getElementById('adsBackBtn');
                const save = document.getElementById('adsSaveBtn');
                if (!form || !step1 || !step2 || !next || !back || !save) return;

                let step = 1;
                function render() {
                    stepText.textContent = String(step);
                    bar.style.width = step === 1 ? '50%' : '100%';
                    step1.classList.toggle('d-none', step !== 1);
                    step2.classList.toggle('d-none', step !== 2);
                    back.classList.toggle('d-none', step !== 2);
                    next.classList.toggle('d-none', step !== 1);
                    save.classList.toggle('d-none', step !== 2);
                }

                next.addEventListener('click', () => {
                    form.classList.add('was-validated');
                    if (!form.checkValidity()) {
                        form.reportValidity();
                        return;
                    }
                    step = 2;
                    render();
                });
                back.addEventListener('click', () => {
                    step = 1;
                    render();
                });

                form.addEventListener('submit', (e) => {
                    form.classList.add('was-validated');
                    if (!form.checkValidity()) {
                        e.preventDefault();
                        form.reportValidity();
                    }
                });

                const modal = document.getElementById('adsdppModal');
                if (modal) {
                    modal.addEventListener('show.bs.modal', () => {
                        step = 1;
                        form.classList.remove('was-validated');
                        form.reset();
                        render();
                    });
                }
            })();
        </script>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>


