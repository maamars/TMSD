<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'IPS';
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

// Create IPS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_ips') {
        $ad_id = isset($_POST['ad_id']) && $_POST['ad_id'] !== '' ? intval($_POST['ad_id']) : null;
        $ad_owner = trim($_POST['ad_owner'] ?? '');
        $status = trim($_POST['status'] ?? 'active');

        if (empty($ad_id)) {
            $message = 'Please select AD Name.';
            $messageType = 'danger';
        } elseif (empty($ad_owner)) {
            $message = 'Please select AD Owner.';
            $messageType = 'danger';
        } else {
            $created_by = $_SESSION['user_id'];
            $ad_id_val = $ad_id;

            $stmt = $conn->prepare("
                INSERT INTO ips_records
                (ad_id, ad_owner, status, created_by)
                VALUES (?, ?, ?, ?)
            ");

            if ($stmt->execute([$ad_id_val, $ad_owner, $status, $created_by])) {
                $newId = $conn->lastInsertId();
                logActivity($conn, 'create', 'ips_records', $newId, 'Created IPS record');
                $message = 'IPS record created successfully.';
                $messageType = 'success';
            } else {
                $message = 'Error creating IPS.';
                $messageType = 'danger';
            }
        }
    }

    // Update IPS
    if ($action === 'update_ips') {
        $ips_id = isset($_POST['ips_id']) ? intval($_POST['ips_id']) : 0;
        if ($ips_id <= 0) {
            $message = 'Invalid record selected for update.';
            $messageType = 'danger';
        } else {
            $stmt = $conn->prepare("SELECT id FROM ips_records WHERE id = ? AND status='active' LIMIT 1");
            $stmt->execute([$ips_id]);
            $existing = $stmt->fetch();

            if (!$existing) {
                $message = 'Record not found.';
                $messageType = 'danger';
            } else {
                $ad_id = isset($_POST['ad_id']) && $_POST['ad_id'] !== '' ? intval($_POST['ad_id']) : null;
                $ad_owner = trim($_POST['ad_owner'] ?? '');
                $status = trim($_POST['status'] ?? 'active');

                if (empty($ad_id)) {
                    $message = 'Please select AD Name.';
                    $messageType = 'danger';
                } elseif (empty($ad_owner)) {
                    $message = 'Please select AD Owner.';
                    $messageType = 'danger';
                } else {
                    $ad_id_val = $ad_id;

                    $stmt = $conn->prepare("
                        UPDATE ips_records SET
                        ad_id = ?, ad_owner = ?, status = ?
                        WHERE id = ?
                    ");

                    if ($stmt->execute([$ad_id_val, $ad_owner, $status, $ips_id])) {
                        logActivity($conn, 'update', 'ips_records', $ips_id, 'Updated IPS record');
                        $message = 'IPS record updated successfully.';
                        $messageType = 'success';
                        header("Location: ips.php?" . http_build_query(['view' => $ips_id, 'q' => $q, 'limit' => $limit]) . "#adList");
                        exit;
                    } else {
                        $message = 'Error updating IPS.';
                        $messageType = 'danger';
                    }
                }
            }
        }
    }
}

// AD dropdown options
$adOptions = [];
$res = $conn->query("SELECT id, ad_name FROM ancestral_domains WHERE status='active' ORDER BY ad_name");
$adOptions = $res->fetchAll();

// IP Owners list
$ipOwners = [];
try {
    $ipOwners = require __DIR__ . '/data/region_ix_ip_owners.php';
    if (!is_array($ipOwners))
        $ipOwners = [];
} catch (Throwable $e) {
    $ipOwners = [];
}

// List query
$whereClause = "i.status='active'";
$params = [];
$types = '';

if ($q !== '') {
    $whereClause .= " AND (d.ad_name LIKE ? OR i.ad_owner LIKE ?)";
    $searchTerm = '%' . $q . '%';
    $params = [$searchTerm, $searchTerm];
    $types = 'ss';
}

$sql = "
    SELECT i.id, i.ad_owner, i.status, i.created_at,
           d.ad_name
    FROM ips_records i
    LEFT JOIN ancestral_domains d ON i.ad_id = d.id
    WHERE $whereClause
    ORDER BY i.created_at DESC
    LIMIT " . (int) $limit;

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
} else {
    $stmt = $conn->prepare($sql);
    $stmt->execute([]);
}

$ipsList = $stmt->fetchAll();

// Get view row if viewing details
$viewAdName = null;
$viewProvinceId = null;
$viewLguId = null;
$viewBarangayId = null;

if ($viewId > 0) {
    $stmt = $conn->prepare("SELECT * FROM ips_records WHERE id = ? AND status='active' LIMIT 1");
    $stmt->execute([$viewId]);
    $viewRow = $stmt->fetch();

    // Get AD name for view
    if ($viewRow && isset($viewRow['ad_id']) && $viewRow['ad_id']) {
        $stmt = $conn->prepare("SELECT ad_name FROM ancestral_domains WHERE id = ? LIMIT 1");
        $stmt->execute([$viewRow['ad_id']]);
        $res = $stmt->fetch();
        if ($res) {
            $viewAdName = $res['ad_name'];
        }
    }
}

$conn = null;
?>

<div class="container-fluid">
    <!-- Glass Page Header -->
    <div class="page-header-block mb-4"
        style="background: var(--glass-bg); backdrop-filter: var(--glass-blur); border: 1px solid var(--glass-border); border-radius: 20px; padding: 24px 28px; box-shadow: var(--glass-shadow); display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2 style="font-size: 20px; font-weight: 700; color: var(--primary-dark); margin-bottom: 4px;">
                <i class="bi bi-people me-2"></i> IPS Records
            </h2>
            <div style="font-size: 13px; color: var(--text-light); font-weight: 500;">Indigenous Political Structures
                records management</div>
        </div>
        <div class="d-flex gap-2">
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ipsModal">
                    <i class="bi bi-plus-circle me-2"></i> Add IPS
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
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold">Search IPS</label>
                    <div class="input-group flex-nowrap">
                        <input class="form-control" name="q" value="<?php echo htmlspecialchars($q); ?>"
                            placeholder="Search IPS (AD name, IP group)">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
                        <a class="btn btn-outline-secondary"
                            href="ips.php?<?php echo http_build_query(['limit' => $limit]); ?>">Clear</a>
                    </div>
                </div>
                <div class="col-12 col-md-3 col-lg-2">
                    <label class="form-label fw-semibold">Show</label>
                    <select class="form-select" name="limit" onchange="this.form.submit()">
                        <?php foreach ([10, 25, 50, 100] as $n): ?>
                            <option value="<?php echo $n; ?>" <?php echo $limit === $n ? 'selected' : ''; ?>><?php echo $n; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <!-- IPS List Table -->
    <div class="card" id="adList">
        <div class="card-header border-bottom">
            Ancestral Domain / IP Group
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Ancestral Domain</th>
                            <th>IP Group</th>
                            <th>Status</th>
                            <th>Date Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($ipsList && count($ipsList) > 0): ?>
                            <?php foreach ($ipsList as $row): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($row['ad_name'] ?? '—'); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['ad_owner'] ?? '—'); ?></td>
                                    <td><span class="ad-chip"><?php echo htmlspecialchars($row['status']); ?></span></td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></td>
                                    <td class="text-end">
                                        <?php
                                        $isOpen = ($viewRow && (int) $viewRow['id'] === (int) $row['id']);
                                        $qsOpen = http_build_query([
                                            'q' => $q,
                                            'limit' => $limit,
                                            'view' => $row['id']
                                        ]);
                                        $qsClose = http_build_query([
                                            'q' => $q,
                                            'limit' => $limit,
                                        ]);
                                        ?>
                                        <?php if ($isOpen): ?>
                                            <a class="btn btn-sm btn-outline-primary" href="ips.php?<?php echo $qsClose; ?>#adList">
                                                View
                                            </a>
                                        <?php else: ?>
                                            <a class="btn btn-sm btn-outline-primary" href="ips.php?<?php echo $qsOpen; ?>#adList">
                                                View
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <?php if ($viewRow && (int) $viewRow['id'] === (int) $row['id']): ?>
                                    <tr>
                                        <td colspan="5" class="p-0">
                                            <div class="ad-detail">
                                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                                    <div>
                                                        <div class="fw-bold" style="font-size: 15px;">
                                                            <?php echo htmlspecialchars($viewAdName ?? '—'); ?>
                                                        </div>
                                                        <div class="ad-row-meta mt-1">
                                                            <span class="meta-item"><i class="bi bi-people"></i>
                                                                <?php echo htmlspecialchars($viewRow['ad_owner'] ?? '—'); ?></span>
                                                            <span class="meta-item"><i class="bi bi-calendar3"></i>
                                                                <?php echo date('M d, Y h:i A', strtotime($viewRow['created_at'])); ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="d-flex gap-2">
                                                        <a class="btn btn-sm btn-outline-secondary"
                                                            href="ips.php?<?php echo http_build_query(['q' => $q, 'limit' => $limit]); ?>#adList">Close</a>
                                                        <?php if ($canManage): ?>
                                                            <button class="btn btn-sm btn-success" type="button" id="ipsEditBtn"
                                                                data-bs-toggle="modal" data-bs-target="#ipsModal">Edit</button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <div class="row g-3">
                                                    <div class="col-lg-8">
                                                        <h6 class="mb-2">Basic Information</h6>
                                                        <div class="ad-kv">
                                                            <div>
                                                                <div class="k">AD Name</div>
                                                                <div class="v">
                                                                    <?php echo $viewAdName ? htmlspecialchars($viewAdName) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">AD Owner / IP Group</div>
                                                                <div class="v">
                                                                    <?php echo htmlspecialchars($viewRow['ad_owner'] ?? '—'); ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">Status</div>
                                                                <div class="v"><span
                                                                        class="ad-chip"><?php echo htmlspecialchars($viewRow['status']); ?></span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-lg-4">
                                                        <h6 class="mb-2">Record Information</h6>
                                                        <div class="ad-kv">
                                                            <div>
                                                                <div class="k">Created At</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['created_at'] ? date('M d, Y h:i A', strtotime($viewRow['created_at'])) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">Updated At</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['updated_at'] ? date('M d, Y h:i A', strtotime($viewRow['updated_at'])) : '—'; ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">No IPS records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if ($canManage): ?>
    <!-- Add New IPS Modal -->
    <div class="modal fade" id="ipsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title mb-0" id="ipsModalTitle">Add New Document</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="ipsForm" class="needs-validation" novalidate>
                    <input type="hidden" name="action" id="ipsAction" value="create_ips">
                    <input type="hidden" name="ips_id" id="ipsId" value="">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label">AD NAME <span class="text-danger">*</span></label>
                                <select class="form-select" name="ad_id" id="ipsAdSelect" required>
                                    <option value="">Select AD Name</option>
                                    <?php foreach ($adOptions as $ad): ?>
                                        <option value="<?php echo (int) $ad['id']; ?>">
                                            <?php echo htmlspecialchars($ad['ad_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Please select AD Name.</div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">AD OWNER <span class="text-danger">*</span></label>
                                <select class="form-select" name="ad_owner" id="ipsOwnerSelect" required>
                                    <option value="">Select AD Owner</option>
                                    <?php foreach ($ipOwners as $owner): ?>
                                        <option value="<?php echo htmlspecialchars($owner); ?>">
                                            <?php echo htmlspecialchars($owner); ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="__OTHER__">Other (Specify)</option>
                                </select>
                                <input class="form-control mt-2 d-none" id="ipsOwnerCustom"
                                    placeholder="Type AD Owner (comma-separated if multiple)">
                                <small class="text-muted d-block mt-1">If multiple owners, type them comma-separated under
                                    "Other (Specify)".</small>
                                <div class="invalid-feedback">Please select AD Owner.</div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">STATUS <span class="text-danger">*</span></label>
                                <select class="form-select" name="status" required>
                                    <option value="active" selected>Active</option>
                                    <option value="archived">Archived</option>
                                </select>
                                <div class="invalid-feedback">Please select Status.</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success" id="ipsSubmitBtn">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    // IPS Owner UI handling (similar to AD form)
    (function () {
        const ownerSelect = document.getElementById('ipsOwnerSelect');
        const ownerCustom = document.getElementById('ipsOwnerCustom');

        if (!ownerSelect || !ownerCustom) return;

        ownerSelect.addEventListener('change', function () {
            if (this.value === '__OTHER__') {
                ownerCustom.classList.remove('d-none');
                ownerCustom.focus();
            } else {
                ownerCustom.classList.add('d-none');
                ownerCustom.value = '';
            }
        });
    })();

    // IPS Edit functionality
    (function () {
        const modal = document.getElementById('ipsModal');
        const form = document.getElementById('ipsForm');
        const actionEl = document.getElementById('ipsAction');
        const idEl = document.getElementById('ipsId');
        const submitBtn = document.getElementById('ipsSubmitBtn');
        const editBtn = document.getElementById('ipsEditBtn');
        const addBtn = document.querySelector('[data-bs-target="#ipsModal"]');

        if (!modal || !form || !actionEl || !idEl || !submitBtn) return;

        const f = (name) => form.querySelector(`[name="${name}"]`);
        const ownerSelect = document.getElementById('ipsOwnerSelect');
        const ownerCustom = document.getElementById('ipsOwnerCustom');

        function setCreateMode() {
            actionEl.value = 'create_ips';
            idEl.value = '';
            submitBtn.textContent = 'Submit';
            const modalTitle = document.getElementById('ipsModalTitle');
            if (modalTitle) modalTitle.textContent = 'Add New Document';
            form.reset();
            if (ownerCustom) ownerCustom.classList.add('d-none');
        }

        function setEditMode() {
            const viewData = <?php echo $viewRow ? json_encode($viewRow) : 'null'; ?>;
            if (!viewData || !viewData.id) return;

            actionEl.value = 'update_ips';
            idEl.value = String(viewData.id);
            submitBtn.textContent = 'Update';
            const modalTitle = document.getElementById('ipsModalTitle');
            if (modalTitle) modalTitle.textContent = 'Edit Document';

            // Fill form fields
            if (f('ad_id')) f('ad_id').value = viewData.ad_id || '';
            if (f('status')) f('status').value = viewData.status || 'active';

            // Handle owner
            const owner = (viewData.ad_owner || '').trim();
            if (owner && ownerSelect) {
                const opts = Array.from(ownerSelect.options).map(o => o.value);
                if (opts.includes(owner)) {
                    ownerSelect.value = owner;
                } else {
                    ownerSelect.value = '__OTHER__';
                    if (ownerCustom) {
                        ownerCustom.classList.remove('d-none');
                        ownerCustom.value = owner;
                    }
                }
            }
        }

        // When opening modal from "Add New IPS", use create mode
        if (addBtn) {
            addBtn.addEventListener('click', () => setCreateMode());
        }

        // When opening modal from edit button, prefill
        if (editBtn) {
            editBtn.addEventListener('click', () => {
                form.reset();
                setEditMode();
            });
        }

        // Reset on modal close
        modal.addEventListener('hidden.bs.modal', function () {
            setCreateMode();
        });

        // Form submission - sync owner value
        form.addEventListener('submit', function (e) {
            const ownerSelect = document.getElementById('ipsOwnerSelect');
            const ownerField = f('ad_owner');
            if (ownerField && ownerSelect) {
                if (ownerSelect.value === '__OTHER__' && ownerCustom) {
                    ownerField.value = (ownerCustom.value || '').trim();
                } else {
                    ownerField.value = (ownerSelect.value || '').trim();
                }
            }
        });
    })();

    // Form validation
    (function () {
        const form = document.getElementById('ipsForm');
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

<?php require_once 'includes/footer.php'; ?>