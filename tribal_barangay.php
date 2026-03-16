<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'Tribal Barangay Records';
require_once 'includes/header.php';

$conn = getDBConnection();
$canManage = in_array($_SESSION['user_role'], ['super_admin', 'admin'], true);

$message = '';
$messageType = '';

// Tabs (Simplified for now, focusing on active records)
$statusTab = sanitizeInput($_GET['status'] ?? 'active');
if (!in_array($statusTab, ['active', 'archived', 'summary']))
    $statusTab = 'active';

// Filters
$q = sanitizeInput($_GET['q'] ?? '');
$limit = isset($_GET['limit']) ? max(10, min(100, intval($_GET['limit']))) : 10;
$viewId = isset($_GET['view']) ? intval($_GET['view']) : 0;
$viewRow = null;

// Mapping for tab titles
$tabTitles = [
    'active' => 'ACTIVE TRIBAL BARANGAY RECORDS',
    'archived' => 'ARCHIVED TRIBAL BARANGAY RECORDS',
    'summary' => 'TRIBAL BARANGAY SUMMARY'
];
$currentTitle = $tabTitles[$statusTab] ?? $tabTitles['active'];

// Create Tribal Barangay
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_tb') {
        $ad_id = isset($_POST['ad_id']) ? intval($_POST['ad_id']) : 0;
        $barangay_id = isset($_POST['barangay_id']) ? intval($_POST['barangay_id']) : null;
        $barangay_name = sanitizeInput($_POST['barangay_text'] ?? ''); // Fallback
        $resolution_number = sanitizeInput($_POST['resolution_number'] ?? '');
        $date_recognized = sanitizeInput($_POST['date_recognized'] ?? '');
        $characterization = sanitizeInput($_POST['characterization'] ?? '');
        $status = sanitizeInput($_POST['status'] ?? 'active');

        // If barangay_id is provided, try to get the name for redundancy/compatibility
        if ($barangay_id > 0) {
            $bStmt = $conn->prepare("SELECT name FROM ph_barangays WHERE id = ?");
            $bStmt->execute([$barangay_id]);
            $bRow = $bStmt->fetch();
            if ($bRow) {
                $barangay_name = $bRow['name'];
            }
        }

        if ($ad_id <= 0) {
            $message = 'Please select an AD Name.';
            $messageType = 'danger';
        } else {
            $stmt = $conn->prepare("INSERT INTO tribal_barangay_records (ad_id, barangay_id, barangay_name, resolution_number, date_recognized, characterization, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $created_by = $_SESSION['user_id'];

            if ($stmt->execute([$ad_id, $barangay_id, $barangay_name, $resolution_number, $date_recognized, $characterization, $status, $created_by])) {
                $newId = $conn->lastInsertId();
                logActivity($conn, 'create', 'tribal_barangay_records', $newId, "Created Tribal Barangay record for AD ID: $ad_id");
                $message = 'Tribal Barangay record created successfully.';
                $messageType = 'success';
            } else {
                $message = 'Error creating record.';
                $messageType = 'danger';
            }
        }
    }
}

// AD dropdown options
$adOptions = [];
$res = $conn->query("SELECT id, ad_name FROM ancestral_domains WHERE status='active' ORDER BY ad_name");
$adOptions = $res->fetchAll();

// Region IX geographic data
$regionCode = 'R09';
$regionId = 0;
$fixedRegion = 'Region IX – Zamboanga Peninsula';
$res = $conn->query("SELECT id, name FROM ph_regions WHERE code='$regionCode' LIMIT 1");
$row = $res->fetch();
if ($row) {
    $regionId = (int) $row['id'];
    $fixedRegion = $row['name'];
}

if ($regionId > 0) {
    $provinces = $conn->query("SELECT id, name FROM ph_provinces WHERE region_id = $regionId ORDER BY name")->fetchAll();
    $independentCities = $conn->query("SELECT id, name FROM ph_lgus WHERE region_id = $regionId AND province_id IS NULL AND lgu_type='independent_city' ORDER BY name")->fetchAll();
}

// List query
if ($statusTab === 'summary') {
    $sql = "
        SELECT d.ad_name, 
               SUM(CASE WHEN t.status = 'active' THEN 1 ELSE 0 END) as active_count,
               SUM(CASE WHEN t.status = 'archived' THEN 1 ELSE 0 END) as archived_count
        FROM ancestral_domains d
        LEFT JOIN tribal_barangay_records t ON d.id = t.ad_id
        WHERE d.status = 'active'
        GROUP BY d.id
        ORDER BY d.ad_name ASC
        LIMIT " . (int) $limit . "
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([]);
    $tblList = $stmt->fetchAll();
} else {
    $where = "t.status = ?";
    $params = [$statusTab];

    if ($q !== '') {
        $where .= " AND (d.ad_name LIKE ? OR t.barangay_name LIKE ? OR t.resolution_number LIKE ?)";
        $searchTerm = "%$q%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    $sql = "
        SELECT t.*, d.ad_name
        FROM tribal_barangay_records t
        JOIN ancestral_domains d ON d.id = t.ad_id
        WHERE $where
        ORDER BY t.created_at DESC
        LIMIT " . (int) $limit . "
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $tblList = $stmt->fetchAll();
}

/* execute/fetch already happened in blocks above */

// View Details
if ($viewId > 0) {
    $stmt = $conn->prepare("
        SELECT t.*, d.ad_name,
               p.name as province_name,
               l.name as lgu_name
        FROM tribal_barangay_records t
        JOIN ancestral_domains d ON d.id = t.ad_id
        LEFT JOIN ph_barangays b ON t.barangay_id = b.id
        LEFT JOIN ph_lgus l ON b.lgu_id = l.id
        LEFT JOIN ph_provinces p ON l.province_id = p.id
        WHERE t.id = ?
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
        <a href="?status=active" class="nav-link <?php echo $statusTab === 'active' ? 'active' : ''; ?>">ACTIVE</a>
        <a href="?status=archived"
            class="nav-link <?php echo $statusTab === 'archived' ? 'active' : ''; ?>">ARCHIVED</a>
        <a href="?status=summary" class="nav-link <?php echo $statusTab === 'summary' ? 'active' : ''; ?>">SUMMARY</a>
    </div>

    <!-- Header Block -->
    <div class="page-header-block">
        <h2 class="mb-0 text-uppercase" style="font-size: 1.25rem;"><?php echo htmlspecialchars($currentTitle); ?></h2>
        <?php if ($canManage && $statusTab !== 'summary'): ?>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#tbModal">
                <i class="bi bi-plus-circle"></i> ADD NEW TRIBAL BARANGAY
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
                        <label class="form-label fw-semibold">Search records</label>
                        <div class="input-group flex-nowrap">
                            <input class="form-control" name="q" value="<?php echo htmlspecialchars($q); ?>"
                                placeholder="Search by AD Name, Barangay, or Resolution #...">
                            <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
                            <a class="btn btn-outline-secondary"
                                href="tribal_barangay.php?status=<?php echo $statusTab; ?>">Clear</a>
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
    <div class="card" id="tbTableContainer">
        <div class="card-header border-bottom">
            <?php if ($statusTab === 'summary'): ?>
                Ancestral Domain / Tribal Barangay Summary
            <?php else: ?>
                Ancestral Domain / Barangay Details
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <?php if ($statusTab === 'summary'): ?>
                            <tr>
                                <th>Ancestral Domain</th>
                                <th class="text-center">Active</th>
                                <th class="text-center">Archived</th>
                                <th class="text-end">Total</th>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <th>Ancestral Domain</th>
                                <th>Barangay Name</th>
                                <th>Resolution #</th>
                                <th>Date Recognized</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        <?php endif; ?>
                    </thead>
                    <tbody>
                        <?php if ($tblList && count($tblList) > 0): ?>
                            <?php foreach ($tblList as $row): ?>
                                <?php if ($statusTab === 'summary'): ?>
                                    <tr>
                                        <td class="fw-semibold"><?php echo htmlspecialchars($row['ad_name']); ?></td>
                                        <td class="text-center"><?php echo $row['active_count']; ?></td>
                                        <td class="text-center"><?php echo $row['archived_count']; ?></td>
                                        <td class="text-end fw-bold"><?php echo ($row['active_count'] + $row['archived_count']); ?>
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
                                        <td><?php echo htmlspecialchars($row['barangay_name'] ?: '—'); ?></td>
                                        <td><?php echo htmlspecialchars($row['resolution_number'] ?: '—'); ?></td>
                                        <td><?php echo $row['date_recognized'] ? date('M d, Y', strtotime($row['date_recognized'])) : '—'; ?>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($isOpen): ?>
                                                <a class="btn btn-sm btn-outline-primary"
                                                    href="tribal_barangay.php?<?php echo $qsClose; ?>#tbTableContainer">View</a>
                                            <?php else: ?>
                                                <a class="btn btn-sm btn-outline-primary"
                                                    href="tribal_barangay.php?<?php echo $qsOpen; ?>#tbTableContainer">View</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php if ($isOpen): ?>
                                        <tr>
                                            <td colspan="5" class="p-0">
                                                <div class="ad-detail">
                                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                                        <h6 class="mb-0 fw-bold">Tribal Barangay Detailed Information</h6>
                                                        <a class="btn btn-sm btn-outline-secondary"
                                                            href="tribal_barangay.php?<?php echo $qsClose; ?>#tbTableContainer">Close</a>
                                                    </div>
                                                    <div class="ad-kv">
                                                        <div>
                                                            <div class="k">Ancestral Domain</div>
                                                            <div class="v"><?php echo htmlspecialchars($viewRow['ad_name']); ?></div>
                                                        </div>
                                                        <div>
                                                            <div class="k">Province</div>
                                                            <div class="v">
                                                                <?php echo htmlspecialchars($viewRow['province_name'] ?: '—'); ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">City / Municipality</div>
                                                            <div class="v"><?php echo htmlspecialchars($viewRow['lgu_name'] ?: '—'); ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">Barangay Name</div>
                                                            <div class="v">
                                                                <?php echo htmlspecialchars($viewRow['barangay_name'] ?: '—'); ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">Resolution Number</div>
                                                            <div class="v">
                                                                <?php echo htmlspecialchars($viewRow['resolution_number'] ?: '—'); ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">Date Recognized</div>
                                                            <div class="v">
                                                                <?php echo $viewRow['date_recognized'] ? date('M d, Y', strtotime($viewRow['date_recognized'])) : '—'; ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">Status</div>
                                                            <div class="v"><span
                                                                    class="ad-chip text-uppercase"><?php echo htmlspecialchars($viewRow['status']); ?></span>
                                                            </div>
                                                        </div>
                                                        <div class="w-100 mt-2">
                                                            <div class="k">Characterization</div>
                                                            <div class="v">
                                                                <?php echo nl2br(htmlspecialchars($viewRow['characterization'] ?: '—')); ?>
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
    <div class="modal fade" id="tbModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Tribal Barangay Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="create_tb">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label fw-bold">Ancestral Domain <span
                                        class="text-danger">*</span></label>
                                <select class="form-select" name="ad_id" required>
                                    <option value="">Select AD Name</option>
                                    <?php foreach ($adOptions as $ad): ?>
                                        <option value="<?php echo $ad['id']; ?>"><?php echo htmlspecialchars($ad['ad_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Province <span class="text-danger">*</span></label>
                                <select class="form-select" id="tbProvince" required>
                                    <option value="">Select Province</option>
                                    <?php foreach ($provinces as $p): ?>
                                        <option value="<?php echo (int) $p['id']; ?>">
                                            <?php echo htmlspecialchars($p['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <?php if (!empty($independentCities)): ?>
                                        <optgroup label="Independent City (HUC)">
                                            <?php foreach ($independentCities as $c): ?>
                                                <option value="<?php echo 'huc:' . (int) $c['id']; ?>">
                                                    <?php echo htmlspecialchars($c['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">City / Municipality <span
                                        class="text-danger">*</span></label>
                                <select class="form-select" id="tbLgu" required disabled>
                                    <option value="">Select City / Municipality</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-bold">Barangay <span class="text-danger">*</span></label>
                                <select class="form-select" id="tbBarangay" name="barangay_id" required disabled>
                                    <option value="">Select Barangay</option>
                                </select>
                                <input type="hidden" id="tbBarangayText" name="barangay_text" value="">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Resolution Number</label>
                                <input type="text" class="form-control" name="resolution_number"
                                    placeholder="Enter Resolution Number">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Date Recognized</label>
                                <input type="date" class="form-control" name="date_recognized">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-bold">Characterization</label>
                                <textarea class="form-control" name="characterization" rows="4"
                                    placeholder="Enter characterization details..."></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                                <select class="form-select" name="status" required>
                                    <option value="active" selected>Active</option>
                                    <option value="archived">Archived</option>
                                </select>
                            </div>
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

<script>
    (function () {
        const provinceEl = document.getElementById('tbProvince');
        const lguEl = document.getElementById('tbLgu');
        const barangayEl = document.getElementById('tbBarangay');
        const barangayTextEl = document.getElementById('tbBarangayText');

        if (!provinceEl || !lguEl || !barangayEl) return;

        async function fetchJson(url) {
            try {
                const res = await fetch(url, { credentials: 'same-origin' });
                if (!res.ok) return null;
                return await res.json();
            } catch (e) {
                return null;
            }
        }

        async function loadBarangays(lguId) {
            barangayEl.disabled = true;
            barangayEl.innerHTML = '<option value="">Loading...</option>';
            if (!lguId) {
                barangayEl.innerHTML = '<option value="">Select Barangay</option>';
                return;
            }
            const data = await fetchJson(`location_api.php?action=barangays&lgu_id=${encodeURIComponent(lguId)}`);
            const list = data && Array.isArray(data.barangays) ? data.barangays : [];
            barangayEl.disabled = false;
            barangayEl.innerHTML = '<option value="">Select Barangay</option>';
            if (!list.length) {
                const opt = document.createElement('option');
                opt.value = '';
                opt.textContent = 'No barangay data';
                barangayEl.appendChild(opt);
                barangayEl.disabled = true;
                return;
            }
            list.forEach((b) => {
                const opt = document.createElement('option');
                opt.value = String(b.id);
                opt.textContent = b.name;
                barangayEl.appendChild(opt);
            });
        }

        provinceEl.addEventListener('change', async () => {
            lguEl.disabled = true;
            lguEl.innerHTML = '<option value="">Loading...</option>';
            barangayEl.disabled = true;
            barangayEl.innerHTML = '<option value="">Select Barangay</option>';

            const rawVal = provinceEl.value || '';
            if (!rawVal) {
                lguEl.innerHTML = '<option value="">Select City / Municipality</option>';
                return;
            }

            if (rawVal.startsWith('huc:')) {
                const cityId = rawVal.split(':')[1] || '';
                const label = provinceEl.options[provinceEl.selectedIndex]?.textContent || 'Independent City';
                lguEl.innerHTML = `<option value="${cityId}">${label}</option>`;
                lguEl.value = cityId;
                lguEl.disabled = false;
                await loadBarangays(cityId);
                return;
            }

            const data = await fetchJson(`location_api.php?action=lgus&province_id=${encodeURIComponent(rawVal)}`);
            const lgus = (data && data.lgus) || [];
            lguEl.disabled = false;
            lguEl.innerHTML = '<option value="">Select City / Municipality</option>';
            lgus.forEach((r) => {
                const opt = document.createElement('option');
                opt.value = String(r.id);
                opt.textContent = r.name;
                lguEl.appendChild(opt);
            });
        });

        lguEl.addEventListener('change', async () => {
            await loadBarangays(lguEl.value);
        });

        barangayEl.addEventListener('change', () => {
            if (barangayTextEl) {
                barangayTextEl.value = barangayEl.options[barangayEl.selectedIndex]?.textContent || '';
            }
        });
    })();
</script>

<?php require_once 'includes/footer.php'; ?>