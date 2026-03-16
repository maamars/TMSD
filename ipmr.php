<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'IPMR - Rights to Self-Governance and Empowerment';
require_once 'includes/header.php';

$conn = getDBConnection();
$canManage = in_array($_SESSION['user_role'], ['super_admin', 'admin'], true);

$message = '';
$messageType = '';

// Filters
$q = sanitizeInput($_GET['q'] ?? '');
$province_id = isset($_GET['province_id']) ? intval($_GET['province_id']) : 0;
$lgu_id = isset($_GET['lgu_id']) ? intval($_GET['lgu_id']) : 0;
$barangay_id = isset($_GET['barangay_id']) ? intval($_GET['barangay_id']) : 0;
$limit = isset($_GET['limit']) ? max(10, min(100, intval($_GET['limit']))) : 10;

// Region IX geographic data (Restricted)
$regionCode = 'R09';
$regionId = 0;
$fixedRegion = 'Region IX – Zamboanga Peninsula';
$res = $conn->prepare("SELECT id, name FROM ph_regions WHERE code=? LIMIT 1");
$res->execute([$regionCode]);
if ($row = $res->fetch()) {
    $regionId = (int) $row['id'];
    $fixedRegion = $row['name'];
}

$provinces = [];
$independentCities = [];
if ($regionId > 0) {
    $res = $conn->prepare("SELECT id, name FROM ph_provinces WHERE region_id = ? ORDER BY name");
    $res->execute([$regionId]);
    $provinces = $res->fetchAll();

    $res = $conn->prepare("SELECT id, name FROM ph_lgus WHERE region_id = ? AND province_id IS NULL AND lgu_type='independent_city' ORDER BY name");
    $res->execute([$regionId]);
    $independentCities = $res->fetchAll();
}

// Create/Update IPMR Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_ipmr' || $action === 'update_ipmr') {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $full_name = sanitizeInput($_POST['full_name'] ?? '');
        $level = sanitizeInput($_POST['level'] ?? 'Barangay');
        $prov_id = isset($_POST['province_id']) ? intval($_POST['province_id']) : null;
        $l_id = isset($_POST['lgu_id']) ? intval($_POST['lgu_id']) : null;
        $b_id = isset($_POST['barangay_id']) ? intval($_POST['barangay_id']) : null;
        $status = sanitizeInput($_POST['status'] ?? 'Seated');
        $term_start = !empty($_POST['term_start']) ? $_POST['term_start'] : null;
        $term_end = !empty($_POST['term_end']) ? $_POST['term_end'] : null;
        $has_phil_endowment = isset($_POST['has_phil_endowment']) ? 1 : 0;
        $has_social_settlement = isset($_POST['has_social_settlement']) ? 1 : 0;
        $has_philhealth = isset($_POST['has_philhealth']) ? 1 : 0;
        $has_pension = isset($_POST['has_pension']) ? 1 : 0;

        if ($full_name === '') {
            $message = 'Full Name is required.';
            $messageType = 'danger';
        } else {
            if ($action === 'create_ipmr') {
                $stmt = $conn->prepare("INSERT INTO ipmr_records (full_name, level, region_id, province_id, lgu_id, barangay_id, status, term_start, term_end, has_phil_endowment, has_social_settlement, has_philhealth, has_pension, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $created_by = $_SESSION['user_id'];
                $params = [$full_name, $level, $regionId, $prov_id, $l_id, $b_id, $status, $term_start, $term_end, $has_phil_endowment, $has_social_settlement, $has_philhealth, $has_pension, $created_by];
            } else {
                $stmt = $conn->prepare("UPDATE ipmr_records SET full_name=?, level=?, province_id=?, lgu_id=?, barangay_id=?, status=?, term_start=?, term_end=?, has_phil_endowment=?, has_social_settlement=?, has_philhealth=?, has_pension=? WHERE id=?");
                $params = [$full_name, $level, $prov_id, $l_id, $b_id, $status, $term_start, $term_end, $has_phil_endowment, $has_social_settlement, $has_philhealth, $has_pension, $id];
            }
            if ($stmt->execute($params)) {
                $logId = ($action === 'create_ipmr') ? $conn->lastInsertId() : $id;
                logActivity($conn, ($action === 'create_ipmr' ? 'create' : 'update'), 'ipmr_records', $logId, ($action === 'create_ipmr' ? "Created IPMR: $full_name" : "Updated IPMR: $full_name"));
                $message = 'IPMR record saved successfully.';
                $messageType = 'success';
            } else {
                $message = 'Error saving record.';
                $messageType = 'danger';
            }
        }
    }
}

// Summary Statistics for the Table
$levels = ['Provincial', 'City', 'Municipality', 'Barangay'];
$stats = [];
foreach ($levels as $l) {
    $stats[$l] = [
        'total' => 0,
        'seated' => 0,
        'unfilled' => 0,
        'not_seated' => 0,
        'expiring' => 0,
        'ended' => 0,
        'phil_end' => 0,
        'soc_set' => 0,
        'philhealth' => 0,
        'pension' => 0
    ];
}

$summaryRes = $conn->prepare("
    SELECT level, status,
           COUNT(*) as count,
           SUM(has_phil_endowment) as phil_end,
           SUM(has_social_settlement) as soc_set,
           SUM(has_philhealth) as philhealth,
           SUM(has_pension) as pension
    FROM ipmr_records
    WHERE region_id = ?
    GROUP BY level, status
");
$summaryRes->execute([$regionId]);
$summary_rows = $summaryRes->fetchAll();

foreach ($summary_rows as $r) {
    $l = $r['level'];
    $s = strtolower(str_replace(' ', '_', $r['status']));
    $c = (int) $r['count'];

    if (isset($stats[$l])) {
        $stats[$l]['total'] += $c;
        if (isset($stats[$l][$s]))
            $stats[$l][$s] += $c;
        $stats[$l]['phil_end'] += (int) $r['phil_end'];
        $stats[$l]['soc_set'] += (int) $r['soc_set'];
        $stats[$l]['philhealth'] += (int) $r['philhealth'];
        $stats[$l]['pension'] += (int) $r['pension'];
    }
}

// Function to fetch limited records for lists
function getIpmrList($conn, $level, $regionId, $provId, $lguId, $brgyId, $q, $limit)
{
    $where = "i.level = ? AND i.region_id = ?";
    $params = [$level, $regionId];

    if ($provId > 0) {
        $where .= " AND i.province_id = ?";
        $params[] = $provId;
    }
    if ($lguId > 0) {
        $where .= " AND i.lgu_id = ?";
        $params[] = $lguId;
    }
    if ($brgyId > 0) {
        $where .= " AND i.barangay_id = ?";
        $params[] = $brgyId;
    }
    if ($q !== '') {
        $where .= " AND i.full_name LIKE ?";
        $params[] = "%$q%";
    }

    $sql = "SELECT i.*, p.name as province_name, l.name as lgu_name, b.name as barangay_name 
            FROM ipmr_records i
            LEFT JOIN ph_provinces p ON i.province_id = p.id
            LEFT JOIN ph_lgus l ON i.lgu_id = l.id
            LEFT JOIN ph_barangays b ON i.barangay_id = b.id
            WHERE $where ORDER BY i.full_name LIMIT " . (int) $limit;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">IPMR</h2>
        <?php if ($canManage): ?>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#ipmrModal" onclick="resetIpmrForm()">
                <i class="bi bi-plus-circle"></i> Add New IPMR
            </button>
        <?php endif; ?>
    </div>

    <!-- Search and Filters -->
    <div class="card mb-4 shadow-sm border-0">
        <div class="card-body bg-light rounded shadow-sm">
            <form method="GET" class="row g-3">
                <div class="col-12 col-md-5">
                    <div class="input-group flex-nowrap">
                        <input type="text" name="q" class="form-control" value="<?php echo htmlspecialchars($q); ?>"
                            placeholder="Search IPMR (name, position, LGU, etc.)...">
                        <button class="btn btn-primary px-4" type="submit">Search</button>
                    </div>
                </div>
                <div class="col-12 col-md-7 d-none d-md-block"></div>

                <div class="col-12 col-md-2">
                    <label class="form-label small fw-bold text-uppercase text-muted">Region</label>
                    <input class="form-control form-control-sm" value="<?php echo htmlspecialchars($fixedRegion); ?>"
                        readonly>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label small fw-bold text-uppercase text-muted">Province</label>
                    <select class="form-select form-select-sm" name="province_id" id="filterProvince">
                        <option value="">Select Province</option>
                        <?php foreach ($provinces as $p): ?>
                            <option value="<?php echo $p['id']; ?>" <?php echo $province_id == $p['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p['name']); ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if (!empty($independentCities)): ?>
                            <optgroup label="Independent City (HUC)">
                                <?php foreach ($independentCities as $c): ?>
                                    <option value="huc:<?php echo $c['id']; ?>" <?php echo ($province_id == 0 && $lgu_id == $c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label small fw-bold text-uppercase text-muted">Municipality</label>
                    <select class="form-select form-select-sm" name="lgu_id" id="filterLgu" <?php echo ($province_id > 0 || $lgu_id > 0) ? '' : 'disabled'; ?>>
                        <option value="">Select Municipality</option>
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label small fw-bold text-uppercase text-muted">Barangay</label>
                    <select class="form-select form-select-sm" name="barangay_id" id="filterBarangay" <?php echo $lgu_id > 0 ? '' : 'disabled'; ?>>
                        <option value="">Select Barangay</option>
                    </select>
                </div>
                <div class="col-12 col-md-4 mt-3 mt-md-0 d-flex align-items-end gap-2">
                    <button class="btn btn-primary btn-sm px-3" type="submit">Filter</button>
                    <a href="ipmr.php" class="btn btn-outline-secondary btn-sm px-3">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Table -->
    <div class="card mb-4 border-0 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-bordered align-middle text-center mb-0" style="min-width: 1000px;">
                <thead>
                    <tr>
                        <th rowspan="2" class="align-middle">Type</th>
                        <th rowspan="2" class="align-middle">Level</th>
                        <th rowspan="2" class="align-middle">Total</th>
                        <th rowspan="2" class="align-middle">Unfilled</th>
                        <th rowspan="2" class="align-middle">Not Seated</th>
                        <th rowspan="2" class="align-middle">Seated</th>
                        <th rowspan="2" class="align-middle">Expiring</th>
                        <th rowspan="2" class="align-middle">Ended</th>
                        <th colspan="4">Benefits Received</th>
                    </tr>
                    <tr>
                        <th style="font-size: 0.75rem;">Full Endowment</th>
                        <th style="font-size: 0.75rem;">Social Settlement</th>
                        <th style="font-size: 0.75rem;">Philhealth</th>
                        <th style="font-size: 0.75rem;">Pension</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $types = [
                        'AD/AL Based/Population Threshold' => ['Provincial', 'City', 'Municipality', 'Barangay'],
                        'ICCs/IPs NOT Inhabiting...' => ['Provincial', 'City', 'Municipality', 'Barangay']
                    ];
                    foreach ($types as $type => $lvs):
                        $rowCount = count($lvs);
                        ?>
                        <?php foreach ($lvs as $index => $lv):
                            $s = $stats[$lv];
                            ?>
                            <tr>
                                <?php if ($index === 0): ?>
                                    <td rowspan="<?php echo $rowCount; ?>" class="fw-bold bg-light"><?php echo $type; ?><br><small
                                            class="text-muted"><?php echo $type === 'AD/AL Based/Population Threshold' ? 711 : 0; ?></small>
                                    </td>
                                <?php endif; ?>
                                <td class="bg-light"><?php echo $lv; ?></td>
                                <td class="fw-bold"><?php echo $s['total']; ?></td>
                                <td class="text-danger"><?php echo $s['unfilled']; ?></td>
                                <td><?php echo $s['not_seated']; ?></td>
                                <td class="text-primary fw-bold"><?php echo $s['seated']; ?></td>
                                <td class="text-warning"><?php echo $s['expiring']; ?></td>
                                <td class="text-danger"><?php echo $s['ended']; ?></td>
                                <td><?php echo $s['phil_end']; ?></td>
                                <td><?php echo $s['soc_set']; ?></td>
                                <td><?php echo $s['philhealth']; ?></td>
                                <td><?php echo $s['pension']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Representation Lists -->
    <div class="ad-listbar bg-dark text-white p-2 mb-0 rounded-top">
        Level of Representation / LGUs Represented
    </div>

    <div class="accordion accordion-flush shadow-sm" id="representationAccordion">
        <?php foreach ($levels as $lv):
            $list = getIpmrList($conn, $lv, $regionId, $province_id, $lgu_id, $barangay_id, $q, 100);
            $count = count($list);
            $id = strtolower($lv);
            ?>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed fw-bold py-2 bg-light" type="button" data-bs-toggle="collapse"
                        data-bs-target="#collapse<?php echo $id; ?>">
                        <?php echo $lv; ?>
                        <span class="badge bg-secondary ms-2"><?php echo $count; ?></span>
                    </button>
                </h2>
                <div id="collapse<?php echo $id; ?>" class="accordion-collapse collapse"
                    data-bs-parent="#representationAccordion">
                    <div class="accordion-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Location / Name</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-end pe-3">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($count > 0): ?>
                                        <?php foreach ($list as $row): ?>
                                            <tr>
                                                <td class="ps-3">
                                                    <div class="fw-bold"><?php
                                                    $loc = $fixedRegion;
                                                    if ($row['province_name'])
                                                        $loc .= " • " . $row['province_name'];
                                                    if ($row['lgu_name'])
                                                        $loc .= " • " . $row['lgu_name'];
                                                    if ($row['barangay_name'])
                                                        $loc .= " • " . $row['barangay_name'];
                                                    echo htmlspecialchars($loc);
                                                    ?></div>
                                                    <div class="text-primary"><?php echo htmlspecialchars($row['full_name']); ?>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <?php
                                                    $badgeClass = 'bg-secondary';
                                                    if ($row['status'] === 'Seated')
                                                        $badgeClass = 'bg-success';
                                                    elseif ($row['status'] === 'Expiring')
                                                        $badgeClass = 'bg-warning text-dark';
                                                    elseif ($row['status'] === 'Ended')
                                                        $badgeClass = 'bg-danger';
                                                    ?>
                                                    <span
                                                        class="badge <?php echo $badgeClass; ?>"><?php echo $row['status']; ?></span>
                                                </td>
                                                <td class="text-end pe-3">
                                                    <button class="btn btn-sm btn-outline-primary"
                                                        onclick='editIpmr(<?php echo json_encode($row); ?>)'>Edit</button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="3" class="text-center py-4 text-muted">No <?php echo $lv; ?>
                                                representation records found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- IPMR Modal -->
<div class="modal fade" id="ipmrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="ipmrModalTitle">Add New IPMR</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="ipmrForm">
                <input type="hidden" name="action" id="ipmrAction" value="create_ipmr">
                <input type="hidden" name="id" id="ipmrId" value="">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" placeholder="Enter full name..."
                                required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Level <span class="text-danger">*</span></label>
                            <select name="level" id="ipmrLevel" class="form-select" required>
                                <option value="Provincial">Provincial</option>
                                <option value="City">City</option>
                                <option value="Municipality">Municipality</option>
                                <option value="Barangay">Barangay</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">Province</label>
                            <select class="form-select" name="province_id" id="modalProvince">
                                <option value="">Select Province</option>
                                <?php foreach ($provinces as $p): ?>
                                    <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">City / Municipality</label>
                            <select class="form-select" name="lgu_id" id="modalLgu" disabled>
                                <option value="">Select City / Municipality</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Barangay</label>
                            <select class="form-select" name="barangay_id" id="modalBarangay" disabled>
                                <option value="">Select Barangay</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">Status</label>
                            <select name="status" class="form-select">
                                <option value="Seated">Seated</option>
                                <option value="Unfilled">Unfilled</option>
                                <option value="Not Seated">Not Seated</option>
                                <option value="Expiring">Expiring</option>
                                <option value="Ended">Ended</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Term Start</label>
                            <input type="date" name="term_start" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Term End</label>
                            <input type="date" name="term_end" class="form-control">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold mb-2">Benefits Received</label>
                            <div class="d-flex flex-wrap gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="has_phil_endowment" id="ben1">
                                    <label class="form-check-label" for="ben1">Full Endowment</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="has_social_settlement"
                                        id="ben2">
                                    <label class="form-check-label" for="ben2">Social Settlement</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="has_philhealth" id="ben3">
                                    <label class="form-check-label" for="ben3">PhilHealth</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="has_pension" id="ben4">
                                    <label class="form-check-label" for="ben4">Pension</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-5">Save Information</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        // Shared location fetcher
        async function fetchJson(url) {
            try {
                const res = await fetch(url, { credentials: 'same-origin' });
                return res.ok ? await res.json() : null;
            } catch (e) { return null; }
        }

        async function setupLocation(provEl, lguEl, brgyEl) {
            provEl.addEventListener('change', async () => {
                lguEl.disabled = true;
                lguEl.innerHTML = '<option value="">Loading...</option>';
                brgyEl.disabled = true;
                brgyEl.innerHTML = '<option value="">Select Barangay</option>';

                if (!provEl.value) {
                    lguEl.innerHTML = '<option value="">Select City / Municipality</option>';
                    return;
                }

                if (provEl.value.startsWith('huc:')) {
                    const id = provEl.value.split(':')[1];
                    const label = provEl.options[provEl.selectedIndex].text;
                    lguEl.innerHTML = `<option value="${id}">${label}</option>`;
                    lguEl.value = id;
                    lguEl.disabled = false;
                    await loadBrgy(brgyEl, id);
                    return;
                }

                const data = await fetchJson(`location_api.php?action=lgus&province_id=${provEl.value}`);
                lguEl.disabled = false;
                lguEl.innerHTML = '<option value="">Select City / Municipality</option>';
                if (data && data.lgus) {
                    data.lgus.forEach(l => {
                        const opt = document.createElement('option');
                        opt.value = l.id; opt.text = l.name;
                        lguEl.appendChild(opt);
                    });
                }
            });

            lguEl.addEventListener('change', () => loadBrgy(brgyEl, lguEl.value));
        }

        async function loadBrgy(brgyEl, lguId) {
            brgyEl.disabled = true;
            brgyEl.innerHTML = '<option value="">Loading...</option>';
            if (!lguId) { brgyEl.innerHTML = '<option value="">Select Barangay</option>'; return; }
            const data = await fetchJson(`location_api.php?action=barangays&lgu_id=${lguId}`);
            brgyEl.disabled = false;
            brgyEl.innerHTML = '<option value="">Select Barangay</option>';
            if (data && data.barangays) {
                data.barangays.forEach(b => {
                    const opt = document.createElement('option');
                    opt.value = b.id; opt.text = b.name;
                    brgyEl.appendChild(opt);
                });
            }
        }

        // Init Filter
        setupLocation(document.getElementById('filterProvince'), document.getElementById('filterLgu'), document.getElementById('filterBarangay'));
        // Init Modal
        setupLocation(document.getElementById('modalProvince'), document.getElementById('modalLgu'), document.getElementById('modalBarangay'));

        // Modal helpers
        window.resetIpmrForm = function () {
            document.getElementById('ipmrForm').reset();
            document.getElementById('ipmrAction').value = 'create_ipmr';
            document.getElementById('ipmrId').value = '';
            document.getElementById('ipmrModalTitle').innerText = 'Add New IPMR';
            document.getElementById('modalLgu').disabled = true;
            document.getElementById('modalBarangay').disabled = true;
        };

        window.editIpmr = async function (data) {
            resetIpmrForm();
            const f = document.getElementById('ipmrForm');
            document.getElementById('ipmrAction').value = 'update_ipmr';
            document.getElementById('ipmrId').value = data.id;
            document.getElementById('ipmrModalTitle').innerText = 'Edit IPMR Record';

            f.full_name.value = data.full_name;
            f.level.value = data.level;
            f.status.value = data.status;
            f.term_start.value = data.term_start;
            f.term_end.value = data.term_end;
            f.has_phil_endowment.checked = Number(data.has_phil_endowment) === 1;
            f.has_social_settlement.checked = Number(data.has_social_settlement) === 1;
            f.has_philhealth.checked = Number(data.has_philhealth) === 1;
            f.has_pension.checked = Number(data.has_pension) === 1;

            if (data.province_id) {
                f.province_id.value = data.province_id;
                f.province_id.dispatchEvent(new Event('change'));
            } else if (data.lgu_id) {
                // If there's an LGU but no province, it might be an HUC
                const hucOpt = Array.from(f.province_id.options).find(o => o.value === 'huc:' + data.lgu_id);
                if (hucOpt) {
                    f.province_id.value = hucOpt.value;
                    f.province_id.dispatchEvent(new Event('change'));
                }
            }

            // Wait a bit for LGU/Brgy async loads
            setTimeout(() => {
                if (data.lgu_id) {
                    f.lgu_id.value = data.lgu_id;
                    f.lgu_id.dispatchEvent(new Event('change'));
                }
                setTimeout(() => {
                    if (data.barangay_id) f.barangay_id.value = data.barangay_id;
                }, 500);
            }, 500);

            const modal = new bootstrap.Modal(document.getElementById('ipmrModal'));
            modal.show();
        };
    })();
</script>

<?php require_once 'includes/footer.php'; ?>