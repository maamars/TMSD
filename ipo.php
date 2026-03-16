<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'IPO';
require_once 'includes/header.php';

$conn = getDBConnection();
$canManage = in_array($_SESSION['user_role'], ['super_admin', 'admin'], true);

$message = '';
$messageType = '';

// Location module: Region IX
$fixedRegion = 'Region IX – Zamboanga Peninsula';
$regionId = 0;
$regionRes = $conn->prepare("SELECT id, name FROM ph_regions WHERE code='R09' LIMIT 1");
$regionRes->execute();
if ($r = $regionRes->fetch()) {
    $regionId = (int) $r['id'];
    $fixedRegion = $r['name'];
}

// Filters
$q = sanitizeInput($_GET['q'] ?? '');
$limit = isset($_GET['limit']) ? max(10, min(100, intval($_GET['limit']))) : 10;
$viewId = isset($_GET['view']) ? intval($_GET['view']) : 0;
$viewRow = null;

// Create IPO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_ipo') {
        $ipo_name = trim($_POST['ipo_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $ipo_type = trim($_POST['ipo_type'] ?? '');
        $ad_id = isset($_POST['ad_id']) && $_POST['ad_id'] !== '' ? intval($_POST['ad_id']) : null;
        $registration_no = trim($_POST['registration_no'] ?? '');
        $registration_body = trim($_POST['registration_body'] ?? '');
        $date_of_registration = !empty($_POST['date_of_registration']) ? $_POST['date_of_registration'] : null;
        $date_of_expiration = !empty($_POST['date_of_expiration']) ? $_POST['date_of_expiration'] : null;

        // Location fields
        $province_id = isset($_POST['province_id']) ? intval($_POST['province_id']) : 0;
        $lgu_id = isset($_POST['lgu_id']) ? intval($_POST['lgu_id']) : 0;
        $independent_city_id = isset($_POST['independent_city_id']) ? intval($_POST['independent_city_id']) : 0;
        if ($independent_city_id > 0) {
            $province_id = 0;
            $lgu_id = $independent_city_id;
        }

        $region = $fixedRegion;
        $province = '';
        $municipality = '';
        $district = sanitizeInput($_POST['district'] ?? '');

        // Resolve Province/LGU names
        if ($lgu_id > 0) {
            $stmt = $conn->prepare("SELECT id, name, lgu_type, province_id FROM ph_lgus WHERE id = ? AND region_id = ? LIMIT 1");
            $stmt->execute([$lgu_id, $regionId]);
            $lguRow = $stmt->fetch();

            if ($lguRow) {
                $municipality = $lguRow['name'];
                if ($lguRow['lgu_type'] !== 'independent_city') {
                    $provId = (int) $lguRow['province_id'];
                    $stmt = $conn->prepare("SELECT name FROM ph_provinces WHERE id = ? AND region_id = ? LIMIT 1");
                    $stmt->execute([$provId, $regionId]);
                    $provRow = $stmt->fetch();
                    $province = $provRow['name'] ?? '';
                    $district = 'N/A';
                } else {
                    $districts = [];
                    $stmt = $conn->prepare("SELECT name FROM ph_lgu_districts WHERE lgu_id = ? ORDER BY sort_order, name");
                    $stmt->execute([$lgu_id]);
                    $district_rows = $stmt->fetchAll();
                    foreach ($district_rows as $drow)
                        $districts[] = $drow['name'];
                    if (!in_array($district, $districts, true)) {
                        $district = $districts[0] ?? 'N/A';
                    }
                }
            }
        }

        // Barangay
        $barangay_id = isset($_POST['barangay_id']) ? intval($_POST['barangay_id']) : 0;
        $barangay_text = sanitizeInput($_POST['barangay_text'] ?? '');
        $barangay = $barangay_text;
        if ($barangay_id > 0) {
            $stmt = $conn->prepare("SELECT name FROM ph_barangays WHERE id = ? AND lgu_id = ? LIMIT 1");
            $stmt->execute([$barangay_id, $lgu_id]);
            $brow = $stmt->fetch();
            if ($brow && isset($brow['name']))
                $barangay = $brow['name'];
        }

        // ADMO fields
        $admo_address = trim($_POST['admo_address'] ?? '');
        $admo_contact_person = trim($_POST['admo_contact_person'] ?? '');
        $contact_number = trim($_POST['contact_number'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $warm_bodies = isset($_POST['warm_bodies']) && $_POST['warm_bodies'] !== '' ? intval($_POST['warm_bodies']) : null;

        if (empty($ipo_name)) {
            $message = 'Please enter IPO Name.';
            $messageType = 'danger';
        } elseif (empty($ipo_type)) {
            $message = 'Please select IPO Type.';
            $messageType = 'danger';
        } else {
            $created_by = $_SESSION['user_id'];
            $ad_id_val = $ad_id !== null ? $ad_id : 0;
            $warm_bodies_val = $warm_bodies !== null ? $warm_bodies : 0;

            $stmt = $conn->prepare("
                INSERT INTO ipo_records
                (ipo_name, description, ipo_type, ad_id, registration_no, registration_body, date_of_registration, date_of_expiration,
                 region, province, municipality, district, barangay, admo_address, admo_contact_person, contact_number, email, warm_bodies, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            if (
                $stmt->execute([
                    $ipo_name,
                    $description,
                    $ipo_type,
                    $ad_id_val,
                    $registration_no,
                    $registration_body,
                    $date_of_registration,
                    $date_of_expiration,
                    $region,
                    $province,
                    $municipality,
                    $district,
                    $barangay,
                    $admo_address,
                    $admo_contact_person,
                    $contact_number,
                    $email,
                    $warm_bodies_val,
                    $created_by
                ])
            ) {
                $newId = $conn->lastInsertId();
                // Update NULL values if they were set to 0
                if ($ad_id === null || $warm_bodies === null) {
                    $updates = [];
                    if ($ad_id === null)
                        $updates[] = "ad_id = NULL";
                    if ($warm_bodies === null)
                        $updates[] = "warm_bodies = NULL";
                    if (!empty($updates)) {
                        $conn->query("UPDATE ipo_records SET " . implode(", ", $updates) . " WHERE id = " . intval($newId));
                    }
                }
                logActivity($conn, 'create', 'ipo_records', $newId, 'Created IPO: ' . $ipo_name);
                $message = 'IPO record created successfully.';
                $messageType = 'success';
            } else {
                $message = 'Error creating IPO.';
                $messageType = 'danger';
            }
        }
    }

    // Update IPO
    if ($action === 'update_ipo') {
        $ipo_id = isset($_POST['ipo_id']) ? intval($_POST['ipo_id']) : 0;
        if ($ipo_id <= 0) {
            $message = 'Invalid record selected for update.';
            $messageType = 'danger';
        } else {
            // Ensure record exists
            $stmt = $conn->prepare("SELECT id, ipo_name FROM ipo_records WHERE id = ? AND status='active' LIMIT 1");
            $stmt->execute([$ipo_id]);
            $existing = $stmt->fetch();

            if (!$existing) {
                $message = 'Record not found.';
                $messageType = 'danger';
            } else {
                $ipo_name = trim($_POST['ipo_name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $ipo_type = trim($_POST['ipo_type'] ?? '');
                $ad_id = isset($_POST['ad_id']) && $_POST['ad_id'] !== '' ? intval($_POST['ad_id']) : null;
                $registration_no = trim($_POST['registration_no'] ?? '');
                $registration_body = trim($_POST['registration_body'] ?? '');
                $date_of_registration = !empty($_POST['date_of_registration']) ? $_POST['date_of_registration'] : null;
                $date_of_expiration = !empty($_POST['date_of_expiration']) ? $_POST['date_of_expiration'] : null;

                // Location fields
                $province_id = isset($_POST['province_id']) ? intval($_POST['province_id']) : 0;
                $lgu_id = isset($_POST['lgu_id']) ? intval($_POST['lgu_id']) : 0;
                $independent_city_id = isset($_POST['independent_city_id']) ? intval($_POST['independent_city_id']) : 0;
                if ($independent_city_id > 0) {
                    $province_id = 0;
                    $lgu_id = $independent_city_id;
                }

                $region = $fixedRegion;
                $province = '';
                $municipality = '';
                $district = sanitizeInput($_POST['district'] ?? '');

                // Resolve Province/LGU names
                if ($lgu_id > 0) {
                    $stmt = $conn->prepare("SELECT id, name, lgu_type, province_id FROM ph_lgus WHERE id = ? AND region_id = ? LIMIT 1");
                    $stmt->execute([$lgu_id, $regionId]);
                    $lguRow = $stmt->fetch();

                    if ($lguRow) {
                        $municipality = $lguRow['name'];
                        if ($lguRow['lgu_type'] !== 'independent_city') {
                            $provId = (int) $lguRow['province_id'];
                            $stmt = $conn->prepare("SELECT name FROM ph_provinces WHERE id = ? AND region_id = ? LIMIT 1");
                            $stmt->execute([$provId, $regionId]);
                            $provRow = $stmt->fetch();
                            $province = $provRow['name'] ?? '';
                            $district = 'N/A';
                        } else {
                            $districts = [];
                            $stmt = $conn->prepare("SELECT name FROM ph_lgu_districts WHERE lgu_id = ? ORDER BY sort_order, name");
                            $stmt->execute([$lgu_id]);
                            $district_rows = $stmt->fetchAll();
                            foreach ($district_rows as $drow)
                                $districts[] = $drow['name'];
                            if (!in_array($district, $districts, true)) {
                                $district = $districts[0] ?? 'N/A';
                            }
                        }
                    }
                }

                // Barangay
                $barangay_id = isset($_POST['barangay_id']) ? intval($_POST['barangay_id']) : 0;
                $barangay_text = sanitizeInput($_POST['barangay_text'] ?? '');
                $barangay = $barangay_text;
                if ($barangay_id > 0) {
                    $stmt = $conn->prepare("SELECT name FROM ph_barangays WHERE id = ? AND lgu_id = ? LIMIT 1");
                    $stmt->execute([$barangay_id, $lgu_id]);
                    $brow = $stmt->fetch();
                    if ($brow && isset($brow['name']))
                        $barangay = $brow['name'];
                }

                // ADMO fields
                $admo_address = trim($_POST['admo_address'] ?? '');
                $admo_contact_person = trim($_POST['admo_contact_person'] ?? '');
                $contact_number = trim($_POST['contact_number'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $warm_bodies = isset($_POST['warm_bodies']) && $_POST['warm_bodies'] !== '' ? intval($_POST['warm_bodies']) : null;

                if (empty($ipo_name)) {
                    $message = 'Please enter IPO Name.';
                    $messageType = 'danger';
                } elseif (empty($ipo_type)) {
                    $message = 'Please select IPO Type.';
                    $messageType = 'danger';
                } else {
                    $ad_id_val = $ad_id !== null ? $ad_id : 0;
                    $warm_bodies_val = $warm_bodies !== null ? $warm_bodies : 0;

                    $stmt = $conn->prepare("
                        UPDATE ipo_records SET
                        ipo_name = ?, description = ?, ipo_type = ?, ad_id = ?, registration_no = ?, registration_body = ?,
                        date_of_registration = ?, date_of_expiration = ?, region = ?, province = ?, municipality = ?,
                        district = ?, barangay = ?, admo_address = ?, admo_contact_person = ?, contact_number = ?,
                        email = ?, warm_bodies = ?
                        WHERE id = ?
                    ");

                    if (
                        $stmt->execute([
                            $ipo_name,
                            $description,
                            $ipo_type,
                            $ad_id_val,
                            $registration_no,
                            $registration_body,
                            $date_of_registration,
                            $date_of_expiration,
                            $region,
                            $province,
                            $municipality,
                            $district,
                            $barangay,
                            $admo_address,
                            $admo_contact_person,
                            $contact_number,
                            $email,
                            $warm_bodies_val,
                            $ipo_id
                        ])
                    ) {
                        // Update NULL values if needed
                        if ($ad_id === null || $warm_bodies === null) {
                            $updates = [];
                            if ($ad_id === null)
                                $updates[] = "ad_id = NULL";
                            if ($warm_bodies === null)
                                $updates[] = "warm_bodies = NULL";
                            if (!empty($updates)) {
                                $conn->query("UPDATE ipo_records SET " . implode(", ", $updates) . " WHERE id = " . intval($ipo_id));
                            }
                        }
                        logActivity($conn, 'update', 'ipo_records', $ipo_id, 'Updated IPO: ' . $ipo_name);
                        $message = 'IPO record updated successfully.';
                        $messageType = 'success';
                        // Refresh view
                        header("Location: ipo.php?" . http_build_query(['view' => $ipo_id, 'q' => $q, 'limit' => $limit]) . "#adList");
                        exit;
                    } else {
                        $message = 'Error updating IPO.';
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

// Status metrics
$metrics = [
    'registered' => 0,
    'not_registered' => 0,
    'expiring' => 0,
    'expired' => 0,
    'officers_expiring' => 0,
    'officers_expired' => 0,
];

$today = date('Y-m-d');
$expiringDate = date('Y-m-d', strtotime('+30 days'));

$res = $conn->query("
    SELECT 
        CASE 
            WHEN registration_no IS NOT NULL AND registration_no != '' THEN 'registered'
            ELSE 'not_registered'
        END as reg_status,
        date_of_expiration
    FROM ipo_records 
    WHERE status='active'
");
$metrics_rows = $res->fetchAll();
foreach ($metrics_rows as $r) {
    if ($r['reg_status'] === 'registered') {
        $metrics['registered']++;
    } else {
        $metrics['not_registered']++;
    }

    if ($r['date_of_expiration']) {
        if ($r['date_of_expiration'] < $today) {
            $metrics['expired']++;
        } elseif ($r['date_of_expiration'] <= $expiringDate) {
            $metrics['expiring']++;
        }
    }
}

// List query
$whereClause = "i.status='active'";
$params = [];
$types = '';

if ($q !== '') {
    $whereClause .= " AND (i.ipo_name LIKE ? OR d.ad_name LIKE ? OR i.registration_no LIKE ?)";
    $searchTerm = '%' . $q . '%';
    $params = [$searchTerm, $searchTerm, $searchTerm];
    $types = 'sss';
}

$sql = "
    SELECT i.id, i.ipo_name, i.registration_no, i.date_of_registration, i.date_of_expiration, i.created_at,
           d.ad_name
    FROM ipo_records i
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

$ipoList = $stmt->fetchAll();

// Get view row if viewing details
$viewAdName = null;
if ($viewId > 0) {
    $stmt = $conn->prepare("SELECT * FROM ipo_records WHERE id = ? AND status='active' LIMIT 1");
    $stmt->execute([$viewId]);
    $viewRow = $stmt->fetch();

    // Get AD name for view and resolve location IDs for edit mode
    $viewAdName = null;
    $viewProvinceId = null;
    $viewLguId = null;
    $viewBarangayId = null;

    if ($viewRow && isset($viewRow['ad_id']) && $viewRow['ad_id']) {
        $stmt = $conn->prepare("SELECT ad_name FROM ancestral_domains WHERE id = ? LIMIT 1");
        $stmt->execute([$viewRow['ad_id']]);
        if ($res_ad = $stmt->fetch()) {
            $viewAdName = $res_ad['ad_name'];
        }
    }

    // Resolve location IDs from stored names for edit mode
    if ($viewRow && $viewRow['province'] && $viewRow['municipality']) {
        // Find province ID
        $stmt = $conn->prepare("SELECT id FROM ph_provinces WHERE region_id = ? AND name = ? LIMIT 1");
        $stmt->execute([$regionId, $viewRow['province']]);
        if ($res_pIdx = $stmt->fetch()) {
            $viewProvinceId = $res_pIdx['id'];
        }

        // Find LGU ID
        if ($viewProvinceId) {
            $stmt = $conn->prepare("SELECT id FROM ph_lgus WHERE region_id = ? AND province_id = ? AND name = ? LIMIT 1");
            $stmt->execute([$regionId, $viewProvinceId, $viewRow['municipality']]);
            if ($res_lIdx = $stmt->fetch()) {
                $viewLguId = $res_lIdx['id'];
            }
        }

        // Find barangay ID
        if ($viewLguId && $viewRow['barangay']) {
            $stmt = $conn->prepare("SELECT id FROM ph_barangays WHERE lgu_id = ? AND name = ? LIMIT 1");
            $stmt->execute([$viewLguId, $viewRow['barangay']]);
            if ($res_bIdx = $stmt->fetch()) {
                $viewBarangayId = $res_bIdx['id'];
            }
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
                <i class="bi bi-person-badge me-2"></i> IPO Records
            </h2>
            <div style="font-size: 13px; color: var(--text-light); font-weight: 500;">Indigenous Peoples Organizations
                management</div>
        </div>
        <div class="d-flex gap-2">
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ipoModal">
                    <i class="bi bi-plus-circle me-2"></i> Add IPO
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
                    <label class="form-label fw-semibold">Search IPO</label>
                    <div class="input-group flex-nowrap">
                        <input class="form-control" name="q" value="<?php echo htmlspecialchars($q); ?>"
                            placeholder="Search IPO Name, AD Name, Registration No.">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
                        <a class="btn btn-outline-secondary"
                            href="ipo.php?<?php echo http_build_query(['limit' => $limit]); ?>">Clear</a>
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

    <!-- Status Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="status-card">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon-box bg-primary bg-opacity-10 me-3">
                        <i class="bi bi-clipboard-check text-primary"></i>
                    </div>
                    <div class="metric-label">IPO Registration Status</div>
                </div>
                <div class="row g-3">
                    <div class="col-3">
                        <div class="metric-label" style="font-size: 9px;">Registered</div>
                        <div class="metric-value" style="font-size: 18px;"><?php echo $metrics['registered']; ?></div>
                    </div>
                    <div class="col-3">
                        <div class="metric-label" style="font-size: 9px;">Not Reg.</div>
                        <div class="metric-value" style="font-size: 18px;"><?php echo $metrics['not_registered']; ?>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="metric-label" style="font-size: 9px;">Expiring</div>
                        <div class="metric-value text-warning" style="font-size: 18px;">
                            <?php echo $metrics['expiring']; ?>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="metric-label" style="font-size: 9px;">Expired</div>
                        <div class="metric-value text-danger" style="font-size: 18px;">
                            <?php echo $metrics['expired']; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="status-card">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon-box bg-accent bg-opacity-10 me-3">
                        <i class="bi bi-people text-accent"></i>
                    </div>
                    <div class="metric-label">IPO Officers Term Alerts</div>
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <div class="metric-label" style="font-size: 9px;">Expiring</div>
                        <div class="metric-value text-warning" style="font-size: 18px;">
                            <?php echo $metrics['officers_expiring']; ?>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="metric-label" style="font-size: 9px;">Expired</div>
                        <div class="metric-value text-danger" style="font-size: 18px;">
                            <?php echo $metrics['officers_expired']; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- IPO List Table -->
    <div class="card" id="adList">
        <div class="card-header border-bottom">
            IPO Name / AD Name
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>IPO Name</th>
                            <th>AD Name</th>
                            <th>Registration No.</th>
                            <th>Date of Registration</th>
                            <th>Date of Expiration</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($ipoList && count($ipoList) > 0): ?>
                            <?php foreach ($ipoList as $row): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($row['ipo_name']); ?></div>
                                        <?php if ($row['ad_name']): ?>
                                            <div class="text-muted" style="font-size:0.95rem;">
                                                <?php echo htmlspecialchars($row['ad_name']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['ad_name'] ?? '—'); ?></td>
                                    <td><?php echo htmlspecialchars($row['registration_no'] ?? '—'); ?></td>
                                    <td><?php echo $row['date_of_registration'] ? date('M d, Y', strtotime($row['date_of_registration'])) : '—'; ?>
                                    </td>
                                    <td><?php echo $row['date_of_expiration'] ? date('M d, Y', strtotime($row['date_of_expiration'])) : '—'; ?>
                                    </td>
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
                                            <a class="btn btn-sm btn-outline-primary" href="ipo.php?<?php echo $qsClose; ?>#adList">
                                                View
                                            </a>
                                        <?php else: ?>
                                            <a class="btn btn-sm btn-outline-primary" href="ipo.php?<?php echo $qsOpen; ?>#adList">
                                                View
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <?php if ($viewRow && (int) $viewRow['id'] === (int) $row['id']): ?>
                                    <tr>
                                        <td colspan="6" class="p-0">
                                            <div class="ad-detail">
                                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                                    <div>
                                                        <div class="fw-bold" style="font-size: 15px;">
                                                            <?php echo htmlspecialchars($viewRow['ipo_name']); ?>
                                                        </div>
                                                        <div class="ad-row-meta mt-1">
                                                            <span class="meta-item"><i class="bi bi-building"></i>
                                                                <?php echo htmlspecialchars($viewRow['ipo_type']); ?></span>
                                                            <?php if ($viewAdName): ?>
                                                                <span class="meta-item"><i class="bi bi-house-door"></i>
                                                                    <?php echo htmlspecialchars($viewAdName); ?></span>
                                                            <?php endif; ?>
                                                            <?php if ($viewRow['registration_no']): ?>
                                                                <span class="meta-item"><i class="bi bi-file-text"></i> Reg. No:
                                                                    <?php echo htmlspecialchars($viewRow['registration_no']); ?></span>
                                                            <?php endif; ?>
                                                            <span class="meta-item"><i class="bi bi-calendar3"></i>
                                                                <?php echo date('M d, Y h:i A', strtotime($viewRow['created_at'])); ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="d-flex gap-2">
                                                        <a class="btn btn-sm btn-outline-secondary"
                                                            href="ipo.php?<?php echo http_build_query(['q' => $q, 'limit' => $limit]); ?>#adList">Close</a>
                                                        <?php if ($canManage): ?>
                                                            <button class="btn btn-sm btn-success" type="button" id="ipoEditBtn"
                                                                data-bs-toggle="modal" data-bs-target="#ipoModal">Edit</button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <div class="row g-3">
                                                    <div class="col-lg-8">
                                                        <h6 class="mb-2">Basic Information</h6>
                                                        <div class="ad-kv">
                                                            <div>
                                                                <div class="k">IPO Name</div>
                                                                <div class="v"><?php echo htmlspecialchars($viewRow['ipo_name']); ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">Description</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['description'] ? htmlspecialchars($viewRow['description']) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">IPO Type</div>
                                                                <div class="v"><?php echo htmlspecialchars($viewRow['ipo_type']); ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">AD Name</div>
                                                                <div class="v">
                                                                    <?php echo $viewAdName ? htmlspecialchars($viewAdName) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">Registration No.</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['registration_no'] ? htmlspecialchars($viewRow['registration_no']) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">Registration Body</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['registration_body'] ? htmlspecialchars($viewRow['registration_body']) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">Date of Registration</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['date_of_registration'] ? date('M d, Y', strtotime($viewRow['date_of_registration'])) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">Date of Expiration</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['date_of_expiration'] ? date('M d, Y', strtotime($viewRow['date_of_expiration'])) : '—'; ?>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <h6 class="mb-2 mt-4">Location</h6>
                                                        <div class="ad-kv">
                                                            <div>
                                                                <div class="k">Region</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['region'] ? htmlspecialchars($viewRow['region']) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">Province</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['province'] ? htmlspecialchars($viewRow['province']) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">Municipality</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['municipality'] ? htmlspecialchars($viewRow['municipality']) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">District</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['district'] && $viewRow['district'] !== 'N/A' ? htmlspecialchars($viewRow['district']) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">Barangay</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['barangay'] ? htmlspecialchars($viewRow['barangay']) : '—'; ?>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <h6 class="mb-2 mt-4">ADMO Details</h6>
                                                        <div class="ad-kv">
                                                            <div>
                                                                <div class="k">ADMO Address</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['admo_address'] ? htmlspecialchars($viewRow['admo_address']) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">Contact Person</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['admo_contact_person'] ? htmlspecialchars($viewRow['admo_contact_person']) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">Contact Number</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['contact_number'] ? htmlspecialchars($viewRow['contact_number']) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">Email</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['email'] ? htmlspecialchars($viewRow['email']) : '—'; ?>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <div class="k">Warm Bodies</div>
                                                                <div class="v">
                                                                    <?php echo $viewRow['warm_bodies'] !== null ? number_format($viewRow['warm_bodies']) : '—'; ?>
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
                                                            <div>
                                                                <div class="k">Status</div>
                                                                <div class="v"><span
                                                                        class="ad-chip"><?php echo htmlspecialchars($viewRow['status']); ?></span>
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
                                <td colspan="6" class="text-center text-muted">No IPO records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if ($canManage): ?>
    <!-- Add New IPO Modal -->
    <div class="modal fade" id="ipoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title mb-0" id="ipoModalTitle">Add New IPO</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="ipoForm" class="needs-validation" novalidate>
                    <input type="hidden" name="action" id="ipoAction" value="create_ipo">
                    <input type="hidden" name="ipo_id" id="ipoId" value="">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label">IPO NAME <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="ipo_name" placeholder="Enter IPO Name"
                                    required>
                                <div class="invalid-feedback">Please enter IPO Name.</div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">DESCRIPTION</label>
                                <textarea class="form-control" name="description" rows="3"
                                    placeholder="Enter Description"></textarea>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">IPO TYPE <span class="text-danger">*</span></label>
                                <select class="form-select" name="ipo_type" required>
                                    <option value="">Select IPO Type</option>
                                    <option value="Indigenous Peoples Organization">Indigenous Peoples Organization</option>
                                    <option value="Indigenous Political Structure">Indigenous Political Structure</option>
                                    <option value="Other">Other</option>
                                </select>
                                <div class="invalid-feedback">Please select IPO Type.</div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">AD NAME</label>
                                <select class="form-select" name="ad_id">
                                    <option value="">Select AD Name (Optional)</option>
                                    <?php foreach ($adOptions as $ad): ?>
                                        <option value="<?php echo (int) $ad['id']; ?>">
                                            <?php echo htmlspecialchars($ad['ad_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">REGISTRATION NO.</label>
                                <input type="text" class="form-control" name="registration_no"
                                    placeholder="Enter Registration No.">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">REGISTRATION BODY</label>
                                <select class="form-select" name="registration_body">
                                    <option value="">Select Registration Body</option>
                                    <option value="NCIP">NCIP</option>
                                    <option value="SEC">SEC</option>
                                    <option value="DOLE">DOLE</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">DATE OF REGISTRATION</label>
                                <input type="date" class="form-control" name="date_of_registration">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">DATE OF EXPIRATION</label>
                                <input type="date" class="form-control" name="date_of_expiration">
                            </div>

                            <div class="col-12">
                                <hr>
                            </div>
                            <div class="col-12">
                                <h6 class="mb-3">Location</h6>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Region</label>
                                <input type="text" class="form-control"
                                    value="<?php echo htmlspecialchars($fixedRegion); ?>" readonly>
                                <input type="hidden" name="region_id" value="<?php echo $regionId; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Province</label>
                                <select class="form-select" id="ipoProvinceSelect" name="province_id">
                                    <option value="">Select Province</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Municipality</label>
                                <select class="form-select" id="ipoLguSelect" name="lgu_id">
                                    <option value="">Select Municipality</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Barangay</label>
                                <select class="form-select" id="ipoBarangaySelect" name="barangay_id">
                                    <option value="">Select Barangay</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <hr>
                            </div>
                            <div class="col-12">
                                <h6 class="mb-3">ADMO Details</h6>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label">ADMO ADDRESS</label>
                                <input type="text" class="form-control" name="admo_address"
                                    placeholder="Enter ADMO Address">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">ADMO NAME OF CONTACT PERSON</label>
                                <input type="text" class="form-control" name="admo_contact_person"
                                    placeholder="Enter Contact Person's Name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">CONTACT NUMBER</label>
                                <input type="text" class="form-control" name="contact_number"
                                    placeholder="Enter Contact Number Details">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">EMAIL</label>
                                <input type="email" class="form-control" name="email" placeholder="Enter Email Address">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">HOW MANY WARM BODIES REPORTING TO ADMO?</label>
                                <input type="number" class="form-control" name="warm_bodies" min="0"
                                    placeholder="Enter Number of Warm Bodies">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success" id="ipoSubmitBtn">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    // IPO Edit functionality
    (function () {
        const modal = document.getElementById('ipoModal');
        const form = document.getElementById('ipoForm');
        const actionEl = document.getElementById('ipoAction');
        const idEl = document.getElementById('ipoId');
        const submitBtn = document.getElementById('ipoSubmitBtn');
        const editBtn = document.getElementById('ipoEditBtn');
        const addBtn = document.querySelector('[data-bs-target="#ipoModal"]');

        if (!modal || !form || !actionEl || !idEl || !submitBtn) return;

        const f = (name) => form.querySelector(`[name="${name}"]`);

        function setCreateMode() {
            actionEl.value = 'create_ipo';
            idEl.value = '';
            submitBtn.textContent = 'Submit';
            const modalTitle = document.getElementById('ipoModalTitle');
            if (modalTitle) modalTitle.textContent = 'Add New IPO';
            form.reset();

            // Reset location dropdowns
            const provinceSelect = document.getElementById('ipoProvinceSelect');
            const lguSelect = document.getElementById('ipoLguSelect');
            const barangaySelect = document.getElementById('ipoBarangaySelect');

            if (provinceSelect) provinceSelect.value = '';
            if (lguSelect) {
                lguSelect.innerHTML = '<option value="">Select Municipality</option>';
            }
            if (barangaySelect) {
                barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
            }
        }

        async function setEditMode() {
            const viewData = <?php echo $viewRow ? json_encode($viewRow) : 'null'; ?>;
            if (!viewData || !viewData.id) return;

            actionEl.value = 'update_ipo';
            idEl.value = String(viewData.id);
            submitBtn.textContent = 'Update';
            const modalTitle = document.getElementById('ipoModalTitle');
            if (modalTitle) modalTitle.textContent = 'Edit IPO';

            // Fill form fields
            if (f('ipo_name')) f('ipo_name').value = viewData.ipo_name || '';
            if (f('description')) f('description').value = viewData.description || '';
            if (f('ipo_type')) f('ipo_type').value = viewData.ipo_type || '';
            if (f('ad_id')) f('ad_id').value = viewData.ad_id || '';
            if (f('registration_no')) f('registration_no').value = viewData.registration_no || '';
            if (f('registration_body')) f('registration_body').value = viewData.registration_body || '';
            if (f('date_of_registration')) f('date_of_registration').value = viewData.date_of_registration || '';
            if (f('date_of_expiration')) f('date_of_expiration').value = viewData.date_of_expiration || '';
            if (f('admo_address')) f('admo_address').value = viewData.admo_address || '';
            if (f('admo_contact_person')) f('admo_contact_person').value = viewData.admo_contact_person || '';
            if (f('contact_number')) f('contact_number').value = viewData.contact_number || '';
            if (f('email')) f('email').value = viewData.email || '';
            if (f('warm_bodies')) f('warm_bodies').value = viewData.warm_bodies || '';

            // Load location data using resolved IDs
            const regionId = <?php echo $regionId; ?>;
            const provinceSelect = document.getElementById('ipoProvinceSelect');
            const lguSelect = document.getElementById('ipoLguSelect');
            const barangaySelect = document.getElementById('ipoBarangaySelect');

            const viewProvinceId = <?php echo $viewProvinceId ? $viewProvinceId : 'null'; ?>;
            const viewLguId = <?php echo $viewLguId ? $viewLguId : 'null'; ?>;
            const viewBarangayId = <?php echo $viewBarangayId ? $viewBarangayId : 'null'; ?>;

            if (viewProvinceId && viewLguId) {
                // Load provinces first
                const provData = await fetch(`location_api.php?action=provinces&region_id=${regionId}`).then(r => r.json());
                if (provData && provData.provinces) {
                    provinceSelect.innerHTML = '<option value="">Select Province</option>';
                    provData.provinces.forEach(p => {
                        const opt = document.createElement('option');
                        opt.value = p.id;
                        opt.textContent = p.name;
                        if (p.id == viewProvinceId) opt.selected = true;
                        provinceSelect.appendChild(opt);
                    });

                    // Trigger province change to load LGUs
                    if (provinceSelect.value) {
                        provinceSelect.dispatchEvent(new Event('change'));

                        // Wait a bit for LGUs to load, then select municipality
                        setTimeout(async () => {
                            const lguData = await fetch(`location_api.php?action=lgus&province_id=${provinceSelect.value}`).then(r => r.json());
                            if (lguData && lguData.lgus) {
                                lguSelect.innerHTML = '<option value="">Select Municipality</option>';
                                lguData.lgus.forEach(l => {
                                    const opt = document.createElement('option');
                                    opt.value = l.id;
                                    opt.textContent = l.name;
                                    if (l.id == viewLguId) opt.selected = true;
                                    lguSelect.appendChild(opt);
                                });

                                // Trigger LGU change to load barangays
                                if (lguSelect.value) {
                                    lguSelect.dispatchEvent(new Event('change'));

                                    // Wait for barangays to load
                                    setTimeout(async () => {
                                        const brgyData = await fetch(`location_api.php?action=barangays&lgu_id=${lguSelect.value}`).then(r => r.json());
                                        if (brgyData && brgyData.barangays) {
                                            barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
                                            brgyData.barangays.forEach(b => {
                                                const opt = document.createElement('option');
                                                opt.value = b.id;
                                                opt.textContent = b.name;
                                                if (b.id == viewBarangayId) opt.selected = true;
                                                barangaySelect.appendChild(opt);
                                            });
                                        }
                                    }, 300);
                                }
                            }
                        }, 300);
                    }
                }
            }
        }

        // When opening modal from "Add New IPO", use create mode
        if (addBtn) {
            addBtn.addEventListener('click', () => setCreateMode());
        }

        // When opening modal from edit button, prefill
        if (editBtn) {
            editBtn.addEventListener('click', async () => {
                form.reset();
                await setEditMode();
            });
        }

        // Reset on modal close
        modal.addEventListener('hidden.bs.modal', function () {
            setCreateMode();
        });
    })();
</script>

<script>
    // Location cascading dropdowns (matching AD form)
    (function () {
        const regionId = <?php echo $regionId; ?>;
        const provinceSelect = document.getElementById('ipoProvinceSelect');
        const lguSelect = document.getElementById('ipoLguSelect');
        const barangaySelect = document.getElementById('ipoBarangaySelect');

        if (!provinceSelect || !lguSelect || !barangaySelect) return;

        async function fetchJson(url) {
            try {
                const res = await fetch(url, { credentials: 'same-origin' });
                if (!res.ok) return null;
                return await res.json();
            } catch (e) {
                console.error('Fetch error:', e);
                return null;
            }
        }

        function setLguOptions(rows) {
            lguSelect.innerHTML = '<option value="">Select Municipality</option>';
            if (Array.isArray(rows) && rows.length > 0) {
                rows.forEach(r => {
                    const opt = document.createElement('option');
                    opt.value = String(r.id);
                    opt.textContent = r.name;
                    lguSelect.appendChild(opt);
                });
            }
        }

        function setBarangayOptions(rows) {
            barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
            if (Array.isArray(rows) && rows.length > 0) {
                rows.forEach(b => {
                    const opt = document.createElement('option');
                    opt.value = String(b.id);
                    opt.textContent = b.name;
                    barangaySelect.appendChild(opt);
                });
            } else {
                const opt = document.createElement('option');
                opt.value = '';
                opt.textContent = 'No barangay data loaded';
                barangaySelect.appendChild(opt);
            }
        }

        // Load provinces on page load
        (async function () {
            const data = await fetchJson(`location_api.php?action=provinces&region_id=${regionId}`);
            if (data && data.provinces) {
                provinceSelect.innerHTML = '<option value="">Select Province</option>';
                data.provinces.forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = String(p.id);
                    opt.textContent = p.name;
                    provinceSelect.appendChild(opt);
                });
            }
        })();

        // Province change -> load LGUs
        provinceSelect.addEventListener('change', async function () {
            const provId = this.value;
            lguSelect.innerHTML = '<option value="">Select Municipality</option>';
            barangaySelect.innerHTML = '<option value="">Select Barangay</option>';

            if (!provId) return;

            const data = await fetchJson(`location_api.php?action=lgus&province_id=${encodeURIComponent(provId)}`);
            setLguOptions((data && data.lgus) || []);
        });

        // LGU change -> load barangays
        lguSelect.addEventListener('change', async function () {
            const lguId = this.value;
            barangaySelect.innerHTML = '<option value="">Select Barangay</option>';

            if (!lguId) return;

            const data = await fetchJson(`location_api.php?action=barangays&lgu_id=${encodeURIComponent(lguId)}`);
            setBarangayOptions((data && data.barangays) || []);
        });
    })();

    // Form validation
    (function () {
        const form = document.getElementById('ipoForm');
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