<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'COC Records';
require_once 'includes/header.php';

$conn = getDBConnection();
$canManage = in_array($_SESSION['user_role'], ['super_admin', 'admin'], true);

$message = '';
$messageType = '';

// Tabs
$statusTab = sanitizeInput($_GET['status'] ?? 'issued');
if (!in_array($statusTab, ['issued', 'revoked', 'denied', 'summary']))
    $statusTab = 'issued';

// Filters
$q = sanitizeInput($_GET['q'] ?? '');
$limit = isset($_GET['limit']) ? max(10, min(100, intval($_GET['limit']))) : 10;
$viewId = isset($_GET['view']) ? intval($_GET['view']) : 0;
$viewRow = null;

// Mapping for tab titles
$tabTitles = [
    'issued' => 'ISSUED CERTIFICATE OF CONFIRMATION (COC) RECORDS',
    'revoked' => 'REVOKED COC RECORDS',
    'denied' => 'DENIED COC APPLICATIONS',
    'summary' => 'COC SUMMARY'
];
$currentTitle = $tabTitles[$statusTab] ?? $tabTitles['issued'];

// Create COC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_coc') {
        $ad_id = isset($_POST['ad_id']) ? intval($_POST['ad_id']) : 0;
        $coc_number = sanitizeInput($_POST['coc_number'] ?? '');
        $status = sanitizeInput($_POST['status'] ?? 'issued');

        if ($ad_id <= 0) {
            $message = 'Please select an AD Name.';
            $messageType = 'danger';
        } else {
            $stmt = $conn->prepare("INSERT INTO coc_records (ad_id, coc_number, status, created_by) VALUES (?, ?, ?, ?)");
            $created_by = $_SESSION['user_id'];

            if ($stmt->execute([$ad_id, $coc_number, $status, $created_by])) {
                $newId = $conn->lastInsertId();
                logActivity($conn, 'create', 'coc_records', $newId, "Created COC record ($status) for AD ID: $ad_id");
                $message = 'COC record created successfully.';
                $messageType = 'success';
            } else {
                $message = 'Error creating COC.';
                $messageType = 'danger';
            }
        }
    }
}

// AD dropdown options
$adOptions = [];
$res = $conn->query("SELECT id, ad_name FROM ancestral_domains WHERE status='active' ORDER BY ad_name");
$adOptions = $res->fetchAll();

// Summary Metrics
$metrics = [
    'issued' => 0,
    'revoked' => 0,
    'denied' => 0
];
$res = $conn->query("SELECT status, COUNT(*) as c FROM coc_records GROUP BY status");
$metrics_rows = $res->fetchAll();
foreach ($metrics_rows as $r) {
    if (isset($metrics[$r['status']]))
        $metrics[$r['status']] = (int) $r['c'];
}

// List query
// The user's screenshot suggests a list of ADs with their COC counts
if ($statusTab === 'summary') {
    $sql = "
        SELECT d.ad_name, 
               SUM(CASE WHEN c.status = 'issued' THEN 1 ELSE 0 END) as issued_count,
               SUM(CASE WHEN c.status = 'revoked' THEN 1 ELSE 0 END) as revoked_count,
               SUM(CASE WHEN c.status = 'denied' THEN 1 ELSE 0 END) as denied_count
        FROM ancestral_domains d
        LEFT JOIN coc_records c ON d.id = c.ad_id
        WHERE d.status = 'active'
        GROUP BY d.id
        ORDER BY d.ad_name ASC
        LIMIT " . (int) $limit . "
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([]);
} else {
    // Normal list for issued/revoked/denied
    $where = "c.status = ?";
    $params = [$statusTab];

    if ($q !== '') {
        $where .= " AND (d.ad_name LIKE ? OR c.coc_number LIKE ?)";
        $searchTerm = "%$q%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    $sql = "
        SELECT c.*, d.ad_name
        FROM coc_records c
        JOIN ancestral_domains d ON d.id = c.ad_id
        WHERE $where
        ORDER BY c.created_at DESC
        LIMIT " . (int) $limit . "
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
}

$cocList = $stmt->fetchAll();

// View Details
if ($viewId > 0) {
    $stmt = $conn->prepare("
        SELECT c.*, d.ad_name
        FROM coc_records c
        JOIN ancestral_domains d ON d.id = c.ad_id
        WHERE c.id = ?
        LIMIT 1
    ");
    $stmt->execute([$viewId]);
    $viewRow = $stmt->fetch();
}

$conn = null;
?>

<div class="container-fluid">

    <!-- Custom Tabs -->
    <div class="nav-tabs-custom">
        <a href="?status=issued" class="nav-link <?php echo $statusTab === 'issued' ? 'active' : ''; ?>">ISSUED</a>
        <a href="?status=revoked" class="nav-link <?php echo $statusTab === 'revoked' ? 'active' : ''; ?>">REVOKED</a>
        <a href="?status=denied" class="nav-link <?php echo $statusTab === 'denied' ? 'active' : ''; ?>">DENIED</a>
        <a href="?status=summary" class="nav-link <?php echo $statusTab === 'summary' ? 'active' : ''; ?>">SUMMARY</a>
    </div>

    <!-- Header Block -->
    <div class="page-header-block">
        <h2 class="mb-0 text-uppercase" style="font-size: 1.25rem;"><?php echo htmlspecialchars($currentTitle); ?></h2>
        <?php if ($canManage && $statusTab !== 'summary'): ?>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#cocModal">
                <i class="bi bi-plus-circle"></i> ADD NEW COC
            </button>
        <?php endif; ?>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filters -->
    <?php if ($statusTab !== 'summary'): ?>
        <div class="card">
            <div class="card-body">
                <form class="row g-3 align-items-md-end" method="GET">
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($statusTab); ?>">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Search COC records</label>
                        <div class="input-group flex-nowrap">
                            <input class="form-control" name="q" value="<?php echo htmlspecialchars($q); ?>"
                                placeholder="Search by AD Name or COC #...">
                            <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
                            <a class="btn btn-outline-secondary" href="coc.php?status=<?php echo $statusTab; ?>">Clear</a>
                        </div>
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label fw-semibold">Show</label>
                        <select class="form-select" name="limit" onchange="this.form.submit()">
                            <?php foreach ([10, 25, 50, 100] as $n): ?>
                                <option value="<?php echo $n; ?>" <?php echo $limit == $n ? 'selected' : ''; ?>><?php echo $n; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- List Table -->
    <div class="card" id="cocTableContainer">
        <div class="card-header border-bottom">
            <?php if ($statusTab === 'summary'): ?>
                Ancestral Domain / COC Summary
            <?php else: ?>
                Ancestral Domain / COC Details
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <?php if ($statusTab === 'summary'): ?>
                            <tr>
                                <th>Ancestral Domain</th>
                                <th class="text-center">Issued</th>
                                <th class="text-center">Revoked</th>
                                <th class="text-center">Denied</th>
                                <th class="text-end">Total</th>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <th>Ancestral Domain</th>
                                <th>COC Number</th>
                                <th>Date Created</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        <?php endif; ?>
                    </thead>
                    <tbody>
                        <?php if ($cocList && count($cocList) > 0): ?>
                            <?php foreach ($cocList as $row): ?>
                                <?php if ($statusTab === 'summary'): ?>
                                    <tr>
                                        <td class="fw-semibold"><?php echo htmlspecialchars($row['ad_name']); ?></td>
                                        <td class="text-center"><?php echo $row['issued_count']; ?></td>
                                        <td class="text-center"><?php echo $row['revoked_count']; ?></td>
                                        <td class="text-center"><?php echo $row['denied_count']; ?></td>
                                        <td class="text-end fw-bold">
                                            <?php echo ($row['issued_count'] + $row['revoked_count'] + $row['denied_count']); ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php
                                    $isOpen = ($viewRow && (int) $viewRow['id'] === (int) $row['id']);
                                    $baseParams = ['status' => $statusTab, 'q' => $q, 'limit' => $limit];
                                    $qsOpen = http_build_query(array_merge($baseParams, ['view' => $row['id']]));
                                    $qsClose = http_build_query($baseParams);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($row['ad_name']); ?></div>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['coc_number'] ?: '—'); ?></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></td>
                                        <td class="text-end">
                                            <?php if ($isOpen): ?>
                                                <a class="btn btn-sm btn-outline-primary"
                                                    href="coc.php?<?php echo $qsClose; ?>#cocTableContainer">View</a>
                                            <?php else: ?>
                                                <a class="btn btn-sm btn-outline-primary"
                                                    href="coc.php?<?php echo $qsOpen; ?>#cocTableContainer">View</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php if ($isOpen): ?>
                                        <tr>
                                            <td colspan="4" class="p-0">
                                                <div class="ad-detail">
                                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                                        <h6 class="mb-0 fw-bold">COC Detailed Information</h6>
                                                        <a class="btn btn-sm btn-outline-secondary"
                                                            href="coc.php?<?php echo $qsClose; ?>#cocTableContainer">Close</a>
                                                    </div>
                                                    <div class="ad-kv">
                                                        <div>
                                                            <div class="k">Ancestral Domain</div>
                                                            <div class="v"><?php echo htmlspecialchars($viewRow['ad_name']); ?></div>
                                                        </div>
                                                        <div>
                                                            <div class="k">COC Number</div>
                                                            <div class="v">
                                                                <?php echo htmlspecialchars($viewRow['coc_number'] ?: '—'); ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">Status</div>
                                                            <div class="v"><span
                                                                    class="ad-chip text-uppercase"><?php echo htmlspecialchars($viewRow['status']); ?></span>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">Created By</div>
                                                            <div class="v">System User</div>
                                                        </div>
                                                        <div>
                                                            <div class="k">Date Created</div>
                                                            <div class="v">
                                                                <?php echo date('M d, Y h:i A', strtotime($viewRow['created_at'])); ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Modal -->
<?php if ($canManage): ?>
    <div class="modal fade" id="cocModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New COC Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="create_coc">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Ancestral Domain <span class="text-danger">*</span></label>
                            <select class="form-select" name="ad_id" required>
                                <option value="">Select AD Name</option>
                                <?php foreach ($adOptions as $ad): ?>
                                    <option value="<?php echo $ad['id']; ?>"><?php echo htmlspecialchars($ad['ad_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">COC Number</label>
                            <input type="text" class="form-control" name="coc_number" placeholder="Enter COC Number">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                            <select class="form-select" name="status" required>
                                <option value="issued" <?php echo $statusTab === 'issued' ? 'selected' : ''; ?>>Issued
                                </option>
                                <option value="revoked" <?php echo $statusTab === 'revoked' ? 'selected' : ''; ?>>Revoked
                                </option>
                                <option value="denied" <?php echo $statusTab === 'denied' ? 'selected' : ''; ?>>Denied
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success px-4">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>