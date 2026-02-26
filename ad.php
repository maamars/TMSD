<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'Ancestral Domains (AD)';
require_once 'includes/header.php';

$conn = getDBConnection();
$canManageAD = in_array($_SESSION['user_role'], ['super_admin', 'admin'], true);

$message = '';
$messageType = '';

// Location module: Region IX (from ph_* tables)
$ipOwners = [];
try {
    $ipOwners = require __DIR__ . '/data/region_ix_ip_owners.php';
    if (!is_array($ipOwners))
        $ipOwners = [];
} catch (Throwable $e) {
    $ipOwners = [];
}

$fixedRegion = 'Region IX – Zamboanga Peninsula';
$regionId = 0;
$regionRes = $conn->query("SELECT id, name FROM ph_regions WHERE code='R09' LIMIT 1");
if ($regionRes && $regionRes->num_rows > 0) {
    $r = $regionRes->fetch_assoc();
    $regionId = (int) $r['id'];
    $fixedRegion = $r['name'];
}

/**
 * Coverage helper: resolve submitted IDs to strings (province/municipality/barangay) and normalize district rules.
 */
function resolveCoverageRow($conn, int $regionId, string $fixedRegion, int $lguId, string $district, int $barangayId, string $barangayText, string $sitio, string $address): array
{
    $province = '';
    $municipality = '';
    $district = trim($district);

    // Resolve LGU
    $lguRow = null;
    if ($lguId > 0) {
        $stmt = $conn->prepare("SELECT id, name, lgu_type, province_id FROM ph_lgus WHERE id = ? AND region_id = ? LIMIT 1");
        $stmt->bind_param("ii", $lguId, $regionId);
        $stmt->execute();
        $res = $stmt->get_result();
        $lguRow = $res->fetch_assoc();
        $stmt->close();
    }

    if ($lguRow) {
        $municipality = (string) $lguRow['name'];
        if ($lguRow['lgu_type'] !== 'independent_city') {
            $provId = (int) $lguRow['province_id'];
            $stmt = $conn->prepare("SELECT name FROM ph_provinces WHERE id = ? AND region_id = ? LIMIT 1");
            $stmt->bind_param("ii", $provId, $regionId);
            $stmt->execute();
            $res = $stmt->get_result();
            $provRow = $res->fetch_assoc();
            $stmt->close();
            $province = $provRow['name'] ?? '';
            $district = 'N/A';
        } else {
            // Independent city: allow only valid districts, else default to first
            $districts = [];
            $stmt = $conn->prepare("SELECT name FROM ph_lgu_districts WHERE lgu_id = ? ORDER BY sort_order, name");
            $stmt->bind_param("i", $lguId);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($drow = $res->fetch_assoc())
                $districts[] = $drow['name'];
            $stmt->close();
            if (!in_array($district, $districts, true))
                $district = $districts[0] ?? 'N/A';
        }
    }

    // Barangay
    $barangay = trim($barangayText);
    if ($barangayId > 0 && $lguId > 0) {
        $stmt = $conn->prepare("SELECT name FROM ph_barangays WHERE id = ? AND lgu_id = ? LIMIT 1");
        $stmt->bind_param("ii", $barangayId, $lguId);
        $stmt->execute();
        $res = $stmt->get_result();
        $brow = $res->fetch_assoc();
        $stmt->close();
        if ($brow && isset($brow['name']))
            $barangay = $brow['name'];
    }

    return [
        'region' => $fixedRegion,
        'province' => $province,
        'municipality' => $municipality,
        'district' => $district !== '' ? $district : 'N/A',
        'barangay' => $barangay,
        'sitio' => trim($sitio),
        'address' => trim($address),
    ];
}

function saveCoverages($conn, int $adId, int $regionId, string $fixedRegion, array $primaryRow, array $post): void
{
    // Replace coverages entirely
    $stmt = $conn->prepare("DELETE FROM ancestral_domain_coverages WHERE ad_id = ?");
    $stmt->bind_param("i", $adId);
    $stmt->execute();
    $stmt->close();

    $ins = $conn->prepare("
        INSERT INTO ancestral_domain_coverages
        (ad_id, seq, region, province, municipality, district, barangay, sitio, address)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $seq = 1;
    $ins->bind_param(
        "iisssssss",
        $adId,
        $seq,
        $primaryRow['region'],
        $primaryRow['province'],
        $primaryRow['municipality'],
        $primaryRow['district'],
        $primaryRow['barangay'],
        $primaryRow['sitio'],
        $primaryRow['address']
    );
    $ins->execute();

    $covProvinceSelect = $post['cov_province_select'] ?? [];
    $covLguId = $post['cov_lgu_id'] ?? [];
    $covDistrict = $post['cov_district'] ?? [];
    $covBarangayId = $post['cov_barangay_id'] ?? [];
    $covBarangayText = $post['cov_barangay_text'] ?? [];
    $covSitio = $post['cov_sitio'] ?? [];
    $covAddress = $post['cov_address'] ?? [];

    $seen = [];
    $seenKey = strtolower(trim($primaryRow['province'] . '|' . $primaryRow['municipality'] . '|' . $primaryRow['barangay']));
    $seen[$seenKey] = true;

    for ($i = 0; $i < count($covLguId); $i++) {
        $lguId = intval($covLguId[$i] ?? 0);
        if ($lguId <= 0)
            continue;
        $row = resolveCoverageRow(
            $conn,
            $regionId,
            $fixedRegion,
            $lguId,
            sanitizeInput($covDistrict[$i] ?? ''),
            intval($covBarangayId[$i] ?? 0),
            sanitizeInput($covBarangayText[$i] ?? ''),
            sanitizeInput($covSitio[$i] ?? ''),
            sanitizeInput($covAddress[$i] ?? '')
        );

        $k = strtolower(trim($row['province'] . '|' . $row['municipality'] . '|' . $row['barangay']));
        if ($k === '||')
            continue;
        if (isset($seen[$k]))
            continue;
        $seen[$k] = true;

        $seq++;
        $ins->bind_param(
            "iisssssss",
            $adId,
            $seq,
            $row['region'],
            $row['province'],
            $row['municipality'],
            $row['district'],
            $row['barangay'],
            $row['sitio'],
            $row['address']
        );
        $ins->execute();
    }
    $ins->close();
}

$provinces = [];
$independentCities = [];
if ($regionId > 0) {
    $stmt = $conn->prepare("SELECT id, name, capital FROM ph_provinces WHERE region_id = ? ORDER BY name");
    $stmt->bind_param("i", $regionId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc())
        $provinces[] = $row;
    $stmt->close();

    // Defensive de-dup: independent cities can be duplicated if DB was seeded before NULL-unique fix.
    $stmt = $conn->prepare("
        SELECT MIN(id) AS id, name, MAX(classification) AS classification
        FROM ph_lgus
        WHERE region_id = ? AND lgu_type='independent_city'
        GROUP BY name
        ORDER BY name
    ");
    $stmt->bind_param("i", $regionId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc())
        $independentCities[] = $row;
    $stmt->close();
}

// Create (wizard submit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManageAD) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_ad') {
        $ad_name = sanitizeInput($_POST['ad_name'] ?? '');
        $cadt_number = sanitizeInput($_POST['cadt_number'] ?? '');
        $petition_number = sanitizeInput($_POST['petition_number'] ?? '');
        $lra_number = sanitizeInput($_POST['lra_number'] ?? '');
        $survey_number = sanitizeInput($_POST['survey_number'] ?? '');
        $application_status = sanitizeInput($_POST['application_status'] ?? '');
        if ($application_status === '__NONE__')
            $application_status = '';
        $ad_owner = sanitizeInput($_POST['ad_owner'] ?? '');
        // Enforce Region IX (fixed)
        $region = $fixedRegion;
        $province = '';
        $municipality = '';
        $district = sanitizeInput($_POST['district'] ?? '');

        $province_id = isset($_POST['province_id']) ? intval($_POST['province_id']) : 0;
        $lgu_id = isset($_POST['lgu_id']) ? intval($_POST['lgu_id']) : 0;
        $independent_city_id = isset($_POST['independent_city_id']) ? intval($_POST['independent_city_id']) : 0;
        if ($independent_city_id > 0) {
            $province_id = 0;
            $lgu_id = $independent_city_id;
        }

        // Resolve Province/LGU names from DB (store strings in ancestral_domains table)
        if ($lgu_id > 0) {
            $stmt = $conn->prepare("SELECT id, name, lgu_type, province_id FROM ph_lgus WHERE id = ? AND region_id = ? LIMIT 1");
            $stmt->bind_param("ii", $lgu_id, $regionId);
            $stmt->execute();
            $res = $stmt->get_result();
            $lguRow = $res->fetch_assoc();
            $stmt->close();

            if ($lguRow) {
                $municipality = $lguRow['name'];

                if ($lguRow['lgu_type'] !== 'independent_city') {
                    $provId = (int) $lguRow['province_id'];
                    $stmt = $conn->prepare("SELECT name FROM ph_provinces WHERE id = ? AND region_id = ? LIMIT 1");
                    $stmt->bind_param("ii", $provId, $regionId);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $provRow = $res->fetch_assoc();
                    $stmt->close();
                    $province = $provRow['name'] ?? '';
                    $district = 'N/A';
                } else {
                    // Independent city: allow district if valid
                    $districts = [];
                    $stmt = $conn->prepare("SELECT name FROM ph_lgu_districts WHERE lgu_id = ? ORDER BY sort_order, name");
                    $stmt->bind_param("i", $lgu_id);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    while ($drow = $res->fetch_assoc())
                        $districts[] = $drow['name'];
                    $stmt->close();
                    if (!in_array($district, $districts, true)) {
                        $district = $districts[0] ?? 'N/A';
                    }
                }
            }
        }

        // Barangay dropdown (preferred) or fallback text if barangays are not loaded yet
        $barangay_id = isset($_POST['barangay_id']) ? intval($_POST['barangay_id']) : 0;
        $barangay_text = sanitizeInput($_POST['barangay_text'] ?? '');
        $barangay = $barangay_text;
        if ($barangay_id > 0) {
            $stmt = $conn->prepare("SELECT name FROM ph_barangays WHERE id = ? AND lgu_id = ? LIMIT 1");
            $stmt->bind_param("ii", $barangay_id, $lgu_id);
            $stmt->execute();
            $res = $stmt->get_result();
            $brow = $res->fetch_assoc();
            $stmt->close();
            if ($brow && isset($brow['name']))
                $barangay = $brow['name'];
        }
        $sitio = sanitizeInput($_POST['sitio'] ?? '');
        $address = sanitizeInput($_POST['address'] ?? '');
        $overlapping = isset($_POST['overlapping']) ? 1 : 0;
        $ncip_instrument = sanitizeInput($_POST['ncip_instrument'] ?? '');

        // If LGU/province not resolved, keep District safe
        if ($province !== '' && $district === '')
            $district = 'N/A';

        // Step 2 fields (optional for now)
        $land_area_ha = $_POST['land_area_ha'] !== '' ? floatval($_POST['land_area_ha']) : null;
        $population = $_POST['population'] !== '' ? intval($_POST['population']) : null;

        if ($ad_name === '') {
            $message = 'Ancestral Domain Name is required.';
            $messageType = 'danger';
        } else {
            $stmt = $conn->prepare("
                INSERT INTO ancestral_domains
                (ad_name, cadt_number, petition_number, lra_number, survey_number, application_status, ad_owner, region, province, municipality, district, barangay, sitio, address, overlapping, ncip_instrument, land_area_ha, population, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $created_by = $_SESSION['user_id'];
            // bind_param doesn't accept null decimals nicely; cast to strings and let MySQL coerce
            $land_area_ha_str = ($land_area_ha === null) ? null : (string) $land_area_ha;
            $population_str = ($population === null) ? null : (string) $population;
            $stmt->bind_param(
                "ssssssssssssssisssi",
                $ad_name,
                $cadt_number,
                $petition_number,
                $lra_number,
                $survey_number,
                $application_status,
                $ad_owner,
                $region,
                $province,
                $municipality,
                $district,
                $barangay,
                $sitio,
                $address,
                $overlapping,
                $ncip_instrument,
                $land_area_ha_str,
                $population_str,
                $created_by
            );

            if ($stmt->execute()) {
                $new_id = $conn->insert_id;
                // Save covered areas: primary location + additional rows
                $primaryRow = [
                    'region' => $region,
                    'province' => $province,
                    'municipality' => $municipality,
                    'district' => $district,
                    'barangay' => $barangay,
                    'sitio' => $sitio,
                    'address' => $address,
                ];
                saveCoverages($conn, (int) $new_id, $regionId, $fixedRegion, $primaryRow, $_POST);

                logActivity($conn, 'create', 'ancestral_domains', $new_id, "Created AD: $ad_name");
                $message = 'Ancestral Domain created successfully.';
                $messageType = 'success';
            } else {
                $message = 'Error creating AD: ' . $conn->error;
                $messageType = 'danger';
            }
            $stmt->close();
        }
    }
    if ($action === 'update_ad') {
        $ad_id = isset($_POST['ad_id']) ? intval($_POST['ad_id']) : 0;
        if ($ad_id <= 0) {
            $message = 'Invalid record selected for update.';
            $messageType = 'danger';
        } else {
            // Ensure record exists
            $stmt = $conn->prepare("SELECT id, ad_name FROM ancestral_domains WHERE id = ? LIMIT 1");
            $stmt->bind_param("i", $ad_id);
            $stmt->execute();
            $res = $stmt->get_result();
            $existing = $res->fetch_assoc();
            $stmt->close();

            if (!$existing) {
                $message = 'Record not found.';
                $messageType = 'danger';
            } else {
                $ad_name = sanitizeInput($_POST['ad_name'] ?? '');
                $cadt_number = sanitizeInput($_POST['cadt_number'] ?? '');
                $petition_number = sanitizeInput($_POST['petition_number'] ?? '');
                $lra_number = sanitizeInput($_POST['lra_number'] ?? '');
                $survey_number = sanitizeInput($_POST['survey_number'] ?? '');
                $application_status = sanitizeInput($_POST['application_status'] ?? '');
                if ($application_status === '__NONE__')
                    $application_status = '';
                $ad_owner = sanitizeInput($_POST['ad_owner'] ?? '');
                // Enforce Region IX (fixed)
                $region = $fixedRegion;
                $province = '';
                $municipality = '';
                $district = sanitizeInput($_POST['district'] ?? '');

                $province_id = isset($_POST['province_id']) ? intval($_POST['province_id']) : 0;
                $lgu_id = isset($_POST['lgu_id']) ? intval($_POST['lgu_id']) : 0;
                $independent_city_id = isset($_POST['independent_city_id']) ? intval($_POST['independent_city_id']) : 0;
                if ($independent_city_id > 0) {
                    $province_id = 0;
                    $lgu_id = $independent_city_id;
                }

                // Resolve Province/LGU names from DB (store strings in ancestral_domains table)
                if ($lgu_id > 0) {
                    $stmt = $conn->prepare("SELECT id, name, lgu_type, province_id FROM ph_lgus WHERE id = ? AND region_id = ? LIMIT 1");
                    $stmt->bind_param("ii", $lgu_id, $regionId);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $lguRow = $res->fetch_assoc();
                    $stmt->close();

                    if ($lguRow) {
                        $municipality = $lguRow['name'];

                        if ($lguRow['lgu_type'] !== 'independent_city') {
                            $provId = (int) $lguRow['province_id'];
                            $stmt = $conn->prepare("SELECT name FROM ph_provinces WHERE id = ? AND region_id = ? LIMIT 1");
                            $stmt->bind_param("ii", $provId, $regionId);
                            $stmt->execute();
                            $res = $stmt->get_result();
                            $provRow = $res->fetch_assoc();
                            $stmt->close();
                            $province = $provRow['name'] ?? '';
                            $district = 'N/A';
                        } else {
                            // Independent city: allow district if valid
                            $districts = [];
                            $stmt = $conn->prepare("SELECT name FROM ph_lgu_districts WHERE lgu_id = ? ORDER BY sort_order, name");
                            $stmt->bind_param("i", $lgu_id);
                            $stmt->execute();
                            $res = $stmt->get_result();
                            while ($drow = $res->fetch_assoc())
                                $districts[] = $drow['name'];
                            $stmt->close();
                            if (!in_array($district, $districts, true)) {
                                $district = $districts[0] ?? 'N/A';
                            }
                        }
                    }
                }

                // Barangay dropdown (preferred) or fallback text if barangays are not loaded yet
                $barangay_id = isset($_POST['barangay_id']) ? intval($_POST['barangay_id']) : 0;
                $barangay_text = sanitizeInput($_POST['barangay_text'] ?? '');
                $barangay = $barangay_text;
                if ($barangay_id > 0) {
                    $stmt = $conn->prepare("SELECT name FROM ph_barangays WHERE id = ? AND lgu_id = ? LIMIT 1");
                    $stmt->bind_param("ii", $barangay_id, $lgu_id);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $brow = $res->fetch_assoc();
                    $stmt->close();
                    if ($brow && isset($brow['name']))
                        $barangay = $brow['name'];
                }

                $sitio = sanitizeInput($_POST['sitio'] ?? '');
                $address = sanitizeInput($_POST['address'] ?? '');
                $overlapping = isset($_POST['overlapping']) ? 1 : 0;
                $ncip_instrument = sanitizeInput($_POST['ncip_instrument'] ?? '');

                // If LGU/province not resolved, keep District safe
                if ($province !== '' && $district === '')
                    $district = 'N/A';

                $land_area_ha = $_POST['land_area_ha'] !== '' ? floatval($_POST['land_area_ha']) : null;
                $population = $_POST['population'] !== '' ? intval($_POST['population']) : null;
                $land_area_ha_str = ($land_area_ha === null) ? null : (string) $land_area_ha;
                $population_str = ($population === null) ? null : (string) $population;

                if ($ad_name === '') {
                    $message = 'Ancestral Domain Name is required.';
                    $messageType = 'danger';
                } else {
                    $stmt = $conn->prepare("
                        UPDATE ancestral_domains SET
                            ad_name = ?,
                            cadt_number = ?,
                            petition_number = ?,
                            lra_number = ?,
                            survey_number = ?,
                            application_status = ?,
                            ad_owner = ?,
                            region = ?,
                            province = ?,
                            municipality = ?,
                            district = ?,
                            barangay = ?,
                            sitio = ?,
                            address = ?,
                            overlapping = ?,
                            ncip_instrument = ?,
                            land_area_ha = ?,
                            population = ?
                        WHERE id = ?
                    ");
                    $stmt->bind_param(
                        "ssssssssssssssisssi",
                        $ad_name,
                        $cadt_number,
                        $petition_number,
                        $lra_number,
                        $survey_number,
                        $application_status,
                        $ad_owner,
                        $region,
                        $province,
                        $municipality,
                        $district,
                        $barangay,
                        $sitio,
                        $address,
                        $overlapping,
                        $ncip_instrument,
                        $land_area_ha_str,
                        $population_str,
                        $ad_id
                    );

                    if ($stmt->execute()) {
                        logActivity($conn, 'update', 'ancestral_domains', $ad_id, "Updated AD: $ad_name");
                        // Save covered areas (primary + additional)
                        $primaryRow = [
                            'region' => $region,
                            'province' => $province,
                            'municipality' => $municipality,
                            'district' => $district,
                            'barangay' => $barangay,
                            'sitio' => $sitio,
                            'address' => $address,
                        ];
                        saveCoverages($conn, (int) $ad_id, $regionId, $fixedRegion, $primaryRow, $_POST);

                        $message = 'Ancestral Domain updated successfully.';
                        $messageType = 'success';
                    } else {
                        $message = 'Error updating AD: ' . $conn->error;
                        $messageType = 'danger';
                    }
                    $stmt->close();
                }
            }
        }
    }
}

// Filters (simple)
$q = sanitizeInput($_GET['q'] ?? '');
$limit = isset($_GET['limit']) ? max(10, min(100, intval($_GET['limit']))) : 10;
$app = sanitizeInput($_GET['app'] ?? ''); // application status filter for mini-dashboard
$viewId = isset($_GET['view']) ? intval($_GET['view']) : 0;
$viewDomain = null;
$viewDomainEdit = null;
$viewCoverages = [];

// Summary cards
$totalDomains = 0;
$totalLandArea = 0.0;
$totalRightsholders = 0; // placeholder/proxy
$appCounts = [
    'for_processing' => 0,
    'on_process' => 0,
    'no_status' => 0,
    'approved' => 0,
    'approved_registered' => 0,
    'approved_unregistered' => 0,
];

$res = $conn->query("SELECT COUNT(*) AS total, COALESCE(SUM(land_area_ha),0) AS land_area FROM ancestral_domains WHERE status='active'");
if ($res) {
    $row = $res->fetch_assoc();
    $totalDomains = (int) $row['total'];
    $totalLandArea = (float) $row['land_area'];
}
// proxy: count active users as rightsholders (until real dataset exists)
$res = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='user' AND status='active'");
if ($res) {
    $totalRightsholders = (int) $res->fetch_assoc()['total'];
}

// Application status counts (functional mini-dashboard)
$res = $conn->query("
    SELECT
        SUM(CASE WHEN application_status IS NULL OR TRIM(application_status) = '' OR LOWER(TRIM(application_status)) = 'no status' THEN 1 ELSE 0 END) AS no_status,
        SUM(CASE WHEN LOWER(application_status) LIKE '%for processing%' THEN 1 ELSE 0 END) AS for_processing,
        SUM(CASE WHEN LOWER(application_status) LIKE '%on process%' THEN 1 ELSE 0 END) AS on_process,
        SUM(CASE WHEN LOWER(application_status) LIKE '%approved%' THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN LOWER(application_status) LIKE '%approved%' AND (cadt_number IS NOT NULL AND TRIM(cadt_number) <> '') THEN 1 ELSE 0 END) AS approved_registered,
        SUM(CASE WHEN LOWER(application_status) LIKE '%approved%' AND (cadt_number IS NULL OR TRIM(cadt_number) = '') THEN 1 ELSE 0 END) AS approved_unregistered
    FROM ancestral_domains
    WHERE status='active'
");
if ($res) {
    $row = $res->fetch_assoc();
    $appCounts['no_status'] = (int) ($row['no_status'] ?? 0);
    $appCounts['for_processing'] = (int) ($row['for_processing'] ?? 0);
    $appCounts['on_process'] = (int) ($row['on_process'] ?? 0);
    $appCounts['approved'] = (int) ($row['approved'] ?? 0);
    $appCounts['approved_registered'] = (int) ($row['approved_registered'] ?? 0);
    $appCounts['approved_unregistered'] = (int) ($row['approved_unregistered'] ?? 0);
}

// List
$appWhere = '';
if ($app === 'for_processing') {
    $appWhere = " AND LOWER(application_status) LIKE '%for processing%'";
} elseif ($app === 'on_process') {
    $appWhere = " AND LOWER(application_status) LIKE '%on process%'";
} elseif ($app === 'no_status') {
    $appWhere = " AND (application_status IS NULL OR TRIM(application_status)='' OR LOWER(TRIM(application_status))='no status')";
} elseif ($app === 'approved') {
    $appWhere = " AND LOWER(application_status) LIKE '%approved%'";
} else {
    $app = '';
}

if ($q !== '') {
    $stmt = $conn->prepare("
        SELECT * FROM ancestral_domains
        WHERE status='active' {$appWhere} AND (ad_name LIKE CONCAT('%', ?, '%') OR ad_owner LIKE CONCAT('%', ?, '%'))
        ORDER BY created_at DESC
        LIMIT ?
    ");
    $stmt->bind_param("ssi", $q, $q, $limit);
    $stmt->execute();
    $domains = $stmt->get_result();
    $stmt->close();
} else {
    $stmt = $conn->prepare("SELECT * FROM ancestral_domains WHERE status='active' {$appWhere} ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $domains = $stmt->get_result();
    $stmt->close();
}

// View details (fetch selected AD)
if ($viewId > 0) {
    $stmt = $conn->prepare("SELECT * FROM ancestral_domains WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $viewId);
    $stmt->execute();
    $res = $stmt->get_result();
    $viewDomain = $res->fetch_assoc();
    $stmt->close();

    // Load coverages for display and edit
    $stmt = $conn->prepare("SELECT * FROM ancestral_domain_coverages WHERE ad_id = ? ORDER BY seq ASC");
    $stmt->bind_param("i", $viewId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc())
        $viewCoverages[] = $row;
    $stmt->close();

    // Build edit payload (map stored strings to DB IDs so we can prefill the wizard)
    if ($viewDomain && $regionId > 0) {
        $provinceId = 0;
        $lguId = 0;
        $independentCityId = 0;
        $barangayId = 0;

        $provName = trim((string) ($viewDomain['province'] ?? ''));
        $munName = trim((string) ($viewDomain['municipality'] ?? ''));

        if ($provName !== '') {
            $stmt = $conn->prepare("SELECT id FROM ph_provinces WHERE region_id = ? AND name = ? LIMIT 1");
            $stmt->bind_param("is", $regionId, $provName);
            $stmt->execute();
            $rr = $stmt->get_result();
            $provinceId = (int) (($rr->fetch_assoc()['id'] ?? 0));
            $stmt->close();

            if ($provinceId > 0 && $munName !== '') {
                $stmt = $conn->prepare("SELECT id FROM ph_lgus WHERE region_id = ? AND province_id = ? AND name = ? LIMIT 1");
                $stmt->bind_param("iis", $regionId, $provinceId, $munName);
                $stmt->execute();
                $rr = $stmt->get_result();
                $lguId = (int) (($rr->fetch_assoc()['id'] ?? 0));
                $stmt->close();
            }
        } else if ($munName !== '') {
            $stmt = $conn->prepare("SELECT id FROM ph_lgus WHERE region_id = ? AND province_id IS NULL AND lgu_type='independent_city' AND name = ? LIMIT 1");
            $stmt->bind_param("is", $regionId, $munName);
            $stmt->execute();
            $rr = $stmt->get_result();
            $independentCityId = (int) (($rr->fetch_assoc()['id'] ?? 0));
            $stmt->close();
            $lguId = $independentCityId;
        }

        $barangayName = trim((string) ($viewDomain['barangay'] ?? ''));
        if ($lguId > 0 && $barangayName !== '') {
            $stmt = $conn->prepare("SELECT id FROM ph_barangays WHERE lgu_id = ? AND name = ? LIMIT 1");
            $stmt->bind_param("is", $lguId, $barangayName);
            $stmt->execute();
            $rr = $stmt->get_result();
            $barangayId = (int) (($rr->fetch_assoc()['id'] ?? 0));
            $stmt->close();
        }

        $viewDomainEdit = [
            'id' => (int) $viewDomain['id'],
            'ad_name' => (string) ($viewDomain['ad_name'] ?? ''),
            'ad_owner' => (string) ($viewDomain['ad_owner'] ?? ''),
            'province_select' => $independentCityId > 0 ? ('huc:' . $independentCityId) : ($provinceId > 0 ? (string) $provinceId : ''),
            'independent_city_id' => $independentCityId,
            'lgu_id' => $lguId,
            'district' => (string) ($viewDomain['district'] ?? ''),
            'barangay_id' => $barangayId,
            'barangay_text' => (string) ($viewDomain['barangay'] ?? ''),
            'sitio' => (string) ($viewDomain['sitio'] ?? ''),
            'address' => (string) ($viewDomain['address'] ?? ''),
            'overlapping' => (int) ($viewDomain['overlapping'] ?? 0),
            'ncip_instrument' => (string) ($viewDomain['ncip_instrument'] ?? ''),
            'cadt_number' => (string) ($viewDomain['cadt_number'] ?? ''),
            'petition_number' => (string) ($viewDomain['petition_number'] ?? ''),
            'lra_number' => (string) ($viewDomain['lra_number'] ?? ''),
            'survey_number' => (string) ($viewDomain['survey_number'] ?? ''),
            'land_area_ha' => $viewDomain['land_area_ha'],
            'population' => $viewDomain['population'],
            'application_status' => (string) ($viewDomain['application_status'] ?? ''),
        ];

        // Prefill additional covered areas (seq >= 2)
        $extra = [];
        foreach ($viewCoverages as $c) {
            $seq = (int) ($c['seq'] ?? 0);
            if ($seq <= 1)
                continue;
            $provinceId2 = 0;
            $lguId2 = 0;
            $indCityId2 = 0;
            $barangayId2 = 0;

            $provName2 = trim((string) ($c['province'] ?? ''));
            $munName2 = trim((string) ($c['municipality'] ?? ''));
            if ($provName2 !== '') {
                $stmt = $conn->prepare("SELECT id FROM ph_provinces WHERE region_id = ? AND name = ? LIMIT 1");
                $stmt->bind_param("is", $regionId, $provName2);
                $stmt->execute();
                $rr = $stmt->get_result();
                $provinceId2 = (int) (($rr->fetch_assoc()['id'] ?? 0));
                $stmt->close();

                if ($provinceId2 > 0 && $munName2 !== '') {
                    $stmt = $conn->prepare("SELECT id FROM ph_lgus WHERE region_id = ? AND province_id = ? AND name = ? LIMIT 1");
                    $stmt->bind_param("iis", $regionId, $provinceId2, $munName2);
                    $stmt->execute();
                    $rr = $stmt->get_result();
                    $lguId2 = (int) (($rr->fetch_assoc()['id'] ?? 0));
                    $stmt->close();
                }
            } else if ($munName2 !== '') {
                $stmt = $conn->prepare("SELECT id FROM ph_lgus WHERE region_id = ? AND province_id IS NULL AND lgu_type='independent_city' AND name = ? LIMIT 1");
                $stmt->bind_param("is", $regionId, $munName2);
                $stmt->execute();
                $rr = $stmt->get_result();
                $indCityId2 = (int) (($rr->fetch_assoc()['id'] ?? 0));
                $stmt->close();
                $lguId2 = $indCityId2;
            }

            $barangayName2 = trim((string) ($c['barangay'] ?? ''));
            if ($lguId2 > 0 && $barangayName2 !== '') {
                $stmt = $conn->prepare("SELECT id FROM ph_barangays WHERE lgu_id = ? AND name = ? LIMIT 1");
                $stmt->bind_param("is", $lguId2, $barangayName2);
                $stmt->execute();
                $rr = $stmt->get_result();
                $barangayId2 = (int) (($rr->fetch_assoc()['id'] ?? 0));
                $stmt->close();
            }

            $extra[] = [
                'province_select' => $indCityId2 > 0 ? ('huc:' . $indCityId2) : ($provinceId2 > 0 ? (string) $provinceId2 : ''),
                'lgu_id' => $lguId2,
                'district' => (string) ($c['district'] ?? ''),
                'barangay_id' => $barangayId2,
                'barangay_text' => (string) ($c['barangay'] ?? ''),
                'sitio' => (string) ($c['sitio'] ?? ''),
                'address' => (string) ($c['address'] ?? ''),
            ];
        }
        $viewDomainEdit['coverages'] = $extra;
    }
}

// Keep connection open for the rest of the page render.
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h2 class="mb-1">List of Ancestral Domains</h2>
            <div class="text-muted">Ancestral Domains Dashboard</div>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Search / limit -->
    <div class="card mb-3">
        <div class="card-body">
            <form class="row g-2 align-items-end" method="GET">
                <div class="col-md-5">
                    <label class="form-label">Search AD name…</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="adSearchInput" name="q"
                            value="<?php echo htmlspecialchars($q); ?>" placeholder="Search AD name…">
                        <button class="btn btn-primary" type="submit" aria-label="Search">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                    <?php if ($app !== ''): ?>
                        <input type="hidden" name="app" value="<?php echo htmlspecialchars($app); ?>">
                    <?php endif; ?>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Show</label>
                    <select class="form-select" name="limit">
                        <?php foreach ([10, 25, 50, 100] as $n): ?>
                            <option value="<?php echo $n; ?>" <?php echo $limit === $n ? 'selected' : ''; ?>><?php echo $n; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5 text-end">
                    <?php if ($canManageAD): ?>
                        <button class="btn btn-success" id="adAddBtn" data-bs-toggle="modal" data-bs-target="#adWizardModal"
                            type="button">
                            <i class="bi bi-plus-circle"></i> Add New
                        </button>
                        <div class="btn-group ms-2">
                            <button type="button" class="btn btn-outline-primary" onclick="openImportModal('ad')"
                                title="Import"><i class="bi bi-upload"></i></button>
                            <button type="button" class="btn btn-outline-success"
                                onclick="exportTableToExcel('adTable', 'Ancestral_Domains')" title="Export"><i
                                    class="bi bi-file-earmark-excel"></i></button>
                            <button type="button" class="btn btn-outline-secondary" onclick="window.print()"
                                title="Print"><i class="bi bi-printer"></i></button>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Mini dashboard cards -->
    <div class="row g-3 mb-4">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="rounded-circle bg-primary-light p-2 me-3"
                            style="width: 45px; height: 45px; display: flex; align-items: center; justify-content: center;">
                            <i class="bi bi-house-door text-white fs-4"></i>
                        </div>
                        <h6 class="card-title mb-0 fw-bold">Total Domains</h6>
                    </div>
                    <div class="display-6 fw-bold text-primary mb-2"><?php echo $totalDomains; ?></div>
                    <div class="d-flex flex-column gap-1">
                        <small class="text-muted"><i class="bi bi-map me-1"></i> Area:
                            <strong><?php echo number_format($totalLandArea, 0); ?></strong> ha</small>
                        <small class="text-muted"><i class="bi bi-people me-1"></i> Rightsholders:
                            <strong><?php echo number_format($totalRightsholders); ?></strong></small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="rounded-circle bg-accent p-2 me-3"
                            style="width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; background-color: var(--accent-color);">
                            <i class="bi bi-file-earmark-text text-white fs-4"></i>
                        </div>
                        <h6 class="card-title mb-0 fw-bold">Processing Status</h6>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <?php
                        $baseParams = ['q' => $q, 'limit' => $limit];
                        $cls = fn($k) => ($app === $k) ? 'bg-primary' : 'bg-light text-dark border';
                        ?>
                        <a class="badge <?php echo $cls('for_processing'); ?> p-2 px-3 text-decoration-none rounded-pill"
                            href="ad.php?<?php echo http_build_query(array_merge($baseParams, ['app' => 'for_processing'])); ?>#adList">
                            For Processing (<?php echo number_format($appCounts['for_processing']); ?>)
                        </a>
                        <a class="badge <?php echo $cls('on_process'); ?> p-2 px-3 text-decoration-none rounded-pill"
                            href="ad.php?<?php echo http_build_query(array_merge($baseParams, ['app' => 'on_process'])); ?>#adList">
                            On Process (<?php echo number_format($appCounts['on_process']); ?>)
                        </a>
                        <a class="badge <?php echo $cls('no_status'); ?> p-2 px-3 text-decoration-none rounded-pill"
                            href="ad.php?<?php echo http_build_query(array_merge($baseParams, ['app' => 'no_status'])); ?>#adList">
                            No Status (<?php echo number_format($appCounts['no_status']); ?>)
                        </a>
                    </div>
                    <?php if ($app !== ''): ?>
                        <div class="mt-3">
                            <a class="btn btn-sm btn-link text-decoration-none p-0"
                                href="ad.php?<?php echo http_build_query($baseParams); ?>#adList">
                                <i class="bi bi-x-circle me-1"></i> Clear Filter
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="rounded-circle bg-success p-2 me-3"
                            style="width: 45px; height: 45px; display: flex; align-items: center; justify-content: center;">
                            <i class="bi bi-check-circle-fill text-white fs-4"></i>
                        </div>
                        <h6 class="card-title mb-0 fw-bold">Approved Domains</h6>
                    </div>
                    <div class="display-6 fw-bold text-success mb-2">
                        <?php echo number_format($appCounts['approved']); ?>
                    </div>
                    <div class="d-flex gap-2 flex-wrap mt-2">
                        <span class="badge bg-light text-dark border p-2 px-3 rounded-pill">Unregistered:
                            <?php echo number_format($appCounts['approved_unregistered']); ?></span>
                        <span class="badge bg-light text-dark border p-2 px-3 rounded-pill">Registered:
                            <?php echo number_format($appCounts['approved_registered']); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table me-2"></i>Ancestral Domain Records</span>
        <small class="fw-normal opacity-75">Population / Land Area</small>
    </div>
    <div class="card-body" id="adList">
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="adTable">
                <thead>
                    <tr>
                        <th>Ancestral Domain</th>
                        <th>Population</th>
                        <th>Land Area (ha)</th>
                        <th>Date Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="adTableBody">
                    <?php if ($domains && $domains->num_rows > 0): ?>
                        <?php while ($d = $domains->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($d['ad_name']); ?></div>
                                    <div class="text-muted" style="font-size:0.95rem;">
                                        <?php echo htmlspecialchars(trim(($d['municipality'] ?? '') . ' ' . ($d['province'] ?? '') . ' ' . ($d['region'] ?? ''))); ?>
                                    </div>
                                </td>
                                <td><?php echo $d['population'] !== null ? number_format((int) $d['population']) : '—'; ?>
                                </td>
                                <td><?php echo $d['land_area_ha'] !== null ? number_format((float) $d['land_area_ha'], 2) : '—'; ?>
                                </td>
                                <td><?php echo date('M d, Y h:i A', strtotime($d['created_at'])); ?></td>
                                <td class="text-end">
                                    <?php
                                    $isOpen = ($viewDomain && (int) $viewDomain['id'] === (int) $d['id']);
                                    $qsOpen = http_build_query([
                                        'q' => $q,
                                        'limit' => $limit,
                                        'app' => $app,
                                        'view' => $d['id']
                                    ]);
                                    $qsClose = http_build_query([
                                        'q' => $q,
                                        'limit' => $limit,
                                        'app' => $app,
                                    ]);
                                    ?>
                                    <?php if ($isOpen): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="ad.php?<?php echo $qsClose; ?>#adList">
                                            View
                                        </a>
                                    <?php else: ?>
                                        <a class="btn btn-sm btn-outline-primary" href="ad.php?<?php echo $qsOpen; ?>#adList">
                                            View
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <?php if ($viewDomain && (int) $viewDomain['id'] === (int) $d['id']): ?>
                                <tr>
                                    <td colspan="5" class="p-0">
                                        <div class="ad-detail">
                                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                                <div>
                                                    <div class="fw-bold" style="font-size: 15px;">
                                                        <?php echo htmlspecialchars($viewDomain['ad_name']); ?>
                                                    </div>
                                                    <div class="ad-row-meta mt-1">
                                                        <span class="meta-item"><i class="bi bi-people"></i>
                                                            <?php echo $viewDomain['population'] !== null ? number_format((int) $viewDomain['population']) : '—'; ?></span>
                                                        <span class="meta-item"><i class="bi bi-map"></i>
                                                            <?php echo $viewDomain['land_area_ha'] !== null ? number_format((float) $viewDomain['land_area_ha'], 2) . ' ha' : '—'; ?></span>
                                                        <span class="meta-item"><i class="bi bi-calendar3"></i>
                                                            <?php echo date('M d, Y h:i A', strtotime($viewDomain['created_at'])); ?></span>
                                                    </div>
                                                </div>
                                                <div class="d-flex gap-2">
                                                    <a class="btn btn-sm btn-outline-secondary"
                                                        href="ad.php?<?php echo http_build_query(['q' => $q, 'limit' => $limit, 'app' => $app]); ?>#adList">Close</a>
                                                    <?php if ($canManageAD): ?>
                                                        <button class="btn btn-sm btn-success" type="button" id="adEditBtn"
                                                            data-bs-toggle="modal" data-bs-target="#adWizardModal">Edit</button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <div class="row g-3">
                                                <div class="col-lg-8">
                                                    <h6 class="mb-2">Basic Information</h6>
                                                    <div class="ad-kv">
                                                        <div>
                                                            <div class="k">CADT Number</div>
                                                            <div class="v">
                                                                <?php echo $viewDomain['cadt_number'] ? htmlspecialchars($viewDomain['cadt_number']) : 'None'; ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">Petition Number</div>
                                                            <div class="v">
                                                                <?php echo $viewDomain['petition_number'] ? htmlspecialchars($viewDomain['petition_number']) : 'None'; ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">LRA Number</div>
                                                            <div class="v">
                                                                <?php echo $viewDomain['lra_number'] ? htmlspecialchars($viewDomain['lra_number']) : 'None'; ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">Survey Number</div>
                                                            <div class="v">
                                                                <?php echo $viewDomain['survey_number'] ? htmlspecialchars($viewDomain['survey_number']) : 'None'; ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">NCIP Instrument</div>
                                                            <div class="v">
                                                                <?php echo $viewDomain['ncip_instrument'] ? htmlspecialchars($viewDomain['ncip_instrument']) : 'NONE'; ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">AD Owner</div>
                                                            <div class="v">
                                                                <?php echo $viewDomain['ad_owner'] ? htmlspecialchars($viewDomain['ad_owner']) : '—'; ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">Status</div>
                                                            <div class="v">
                                                                <?php echo $viewDomain['application_status'] ? htmlspecialchars($viewDomain['application_status']) : '—'; ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">Overlapping AD</div>
                                                            <div class="v">
                                                                <?php echo ((int) $viewDomain['overlapping'] === 1) ? 'With Overlapping AD' : 'Without Overlapping AD'; ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="k">Internal Status</div>
                                                            <div class="v"><span
                                                                    class="ad-chip"><?php echo htmlspecialchars($viewDomain['status']); ?></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-4">
                                                    <h6 class="mb-2">Covered Areas</h6>
                                                    <div class="ad-chip mb-2"><i class="bi bi-geo-alt"></i>
                                                        <?php echo $viewDomain['region'] ? htmlspecialchars($viewDomain['region']) : '—'; ?>
                                                    </div>
                                                    <?php
                                                    $coverList = $viewCoverages;
                                                    if (!$coverList || count($coverList) === 0) {
                                                        $coverList = [
                                                            [
                                                                'province' => $viewDomain['province'] ?? '',
                                                                'municipality' => $viewDomain['municipality'] ?? '',
                                                                'district' => $viewDomain['district'] ?? '',
                                                                'barangay' => $viewDomain['barangay'] ?? '',
                                                            ]
                                                        ];
                                                    }

                                                    $uniqueProvinces = [];
                                                    foreach ($coverList as $c) {
                                                        $pn = trim((string) ($c['province'] ?? ''));
                                                        if ($pn === '')
                                                            $pn = '(Independent City)';
                                                        $uniqueProvinces[$pn] = true;
                                                    }
                                                    $coverTotal = count($coverList);
                                                    $shown = 0;
                                                    ?>
                                                    <div class="text-muted mb-2" style="font-size:0.95rem;">
                                                        Covered provinces:
                                                        <strong><?php echo count($uniqueProvinces); ?></strong> • Covered areas:
                                                        <strong><?php echo $coverTotal; ?></strong>
                                                    </div>
                                                    <div class="d-flex gap-2 flex-wrap">
                                                        <?php foreach ($coverList as $c): ?>
                                                            <?php
                                                            $pn = trim((string) ($c['province'] ?? ''));
                                                            $mn = trim((string) ($c['municipality'] ?? ''));
                                                            $bn = trim((string) ($c['barangay'] ?? ''));
                                                            $dn = trim((string) ($c['district'] ?? ''));

                                                            $label = '';
                                                            if ($pn !== '')
                                                                $label .= $pn;
                                                            if ($mn !== '')
                                                                $label .= ($label !== '' ? ' — ' : '') . $mn;
                                                            if ($pn === '' && $mn !== '' && $dn !== '' && strtoupper($dn) !== 'N/A')
                                                                $label .= ' (' . $dn . ')';
                                                            if ($bn !== '')
                                                                $label .= ' • ' . $bn;
                                                            if ($label === '')
                                                                continue;
                                                            $shown++;
                                                            if ($shown > 8)
                                                                break;
                                                            ?>
                                                            <span class="ad-chip"><?php echo htmlspecialchars($label); ?></span>
                                                        <?php endforeach; ?>
                                                        <?php if ($coverTotal > 8): ?>
                                                            <span class="ad-chip">+<?php echo ($coverTotal - 8); ?> more</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="text-muted" style="font-size: 0.95rem;">
                                                        Total Hectares:
                                                        <strong><?php echo $viewDomain['land_area_ha'] !== null ? number_format((float) $viewDomain['land_area_ha'], 2) : '—'; ?></strong>
                                                        ha
                                                    </div>
                                                    <div class="text-muted" style="font-size: 0.95rem;">
                                                        Total Population:
                                                        <strong><?php echo $viewDomain['population'] !== null ? number_format((int) $viewDomain['population']) : '—'; ?></strong>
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
                            <td colspan="5" class="text-center text-muted">No ancestral domains found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (isset($domains) && $domains && $domains->num_rows > 0): ?>
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="text-muted">
                    Showing <strong><?php echo min($limit, $domains->num_rows); ?></strong> to
                    <strong><?php echo $domains->num_rows; ?></strong> of
                    <strong><?php echo $domains->num_rows; ?></strong> entries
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
</div>

<script>
    // Live search (debounced) without full reload
    (function () {
        const input = document.getElementById('adSearchInput');
        const tbody = document.getElementById('adTableBody');
        const limitEl = document.querySelector('select[name="limit"]');
        if (!input || !tbody) return;

        let t = null;
        let controller = null;

        function buildParams(qVal) {
            const params = new URLSearchParams(window.location.search);
            // always keep current limit/app
            if (limitEl && limitEl.value) params.set('limit', limitEl.value);
            // q
            const v = (qVal || '').trim();
            if (v) params.set('q', v);
            else params.delete('q');
            // close any opened view when searching
            params.delete('view');
            return params;
        }

        async function run(qVal) {
            const params = buildParams(qVal);
            // fetch endpoint
            if (controller) controller.abort();
            controller = new AbortController();
            const url = 'ad_search.php?' + params.toString();
            try {
                const res = await fetch(url, { signal: controller.signal, credentials: 'same-origin' });
                if (!res.ok) return;
                const data = await res.json();
                if (data && typeof data.html === 'string') {
                    tbody.innerHTML = data.html;
                }
                // update URL in-place (no reload, no jump)
                const urlParams = buildParams(qVal);
                const newUrl = 'ad.php' + (urlParams.toString() ? '?' + urlParams.toString() : '');
                window.history.replaceState({}, '', newUrl);
            } catch (e) {
                // ignore abort/network errors
            }
        }

        input.addEventListener('input', () => {
            if (t) clearTimeout(t);
            t = setTimeout(() => run(input.value), 280);
        });

        if (limitEl) {
            limitEl.addEventListener('change', () => run(input.value));
        }
    })();
</script>

<?php if ($canManageAD): ?>
    <!-- AD Wizard Modal (2 steps) -->
    <div class="modal fade" id="adWizardModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0">AD/AL</h5>
                        <small class="text-muted">Step <span id="adStepText">1</span> of 2</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="adWizardForm">
                    <input type="hidden" name="action" id="adWizardAction" value="create_ad">
                    <input type="hidden" name="ad_id" id="adWizardId" value="">
                    <div class="modal-body">
                        <!-- Step indicator bar -->
                        <div class="progress mb-3" style="height: 6px;">
                            <div class="progress-bar" id="adStepBar" role="progressbar"
                                style="width: 50%; background: var(--primary-color);"></div>
                        </div>

                        <!-- Step 1 -->
                        <div id="adStep1">
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Ancestral Domain Name</label>
                                        <input class="form-control" name="ad_name" placeholder="Ancestral Domain Name"
                                            required>
                                    </div>
                                    <div class="mb-0">
                                        <label class="form-label fw-semibold">Ancestral Domain Owner</label>
                                        <select class="form-select" id="adOwnerSelect" name="ad_owner_pick">
                                            <option value="">Select AD Owner(s)</option>
                                            <?php foreach ($ipOwners as $o): ?>
                                                <option value="<?php echo htmlspecialchars($o); ?>">
                                                    <?php echo htmlspecialchars($o); ?>
                                                </option>
                                            <?php endforeach; ?>
                                            <option value="__OTHER__">Other (Specify)</option>
                                        </select>
                                        <input type="hidden" name="ad_owner" id="adOwnerValue" value="">
                                        <input class="form-control mt-2 d-none" id="adOwnerCustom" name="ad_owner_custom"
                                            placeholder="Type ICC/IP Owner (comma-separated if multiple)">
                                        <small class="text-muted d-block mt-1">If multiple owners, type them comma-separated
                                            under “Other (Specify)”.</small>
                                    </div>
                                </div>
                            </div>

                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="fw-semibold mb-2">Location</div>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Region</label>
                                            <input class="form-control"
                                                value="<?php echo htmlspecialchars($fixedRegion); ?>" readonly>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Province</label>
                                            <select class="form-select" name="province_id" id="adProvince" required>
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
                                            <input type="hidden" name="independent_city_id" id="adIndependentCityId"
                                                value="">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">City / Municipality</label>
                                            <select class="form-select" name="lgu_id" id="adLgu" required disabled>
                                                <option value="">Select City / Municipality</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">District</label>
                                            <select class="form-select" name="district" id="adDistrict" disabled>
                                                <option value="N/A">N/A</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Barangay</label>
                                            <select class="form-select" id="adBarangay" name="barangay_id" disabled>
                                                <option value="">Select Barangay</option>
                                            </select>
                                            <small class="text-muted d-block mt-1">If barangays are not yet loaded, type it
                                                below.</small>
                                            <input class="form-control mt-2" id="adBarangayText" name="barangay_text"
                                                placeholder="Type barangay (fallback)">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Sitio</label>
                                            <input class="form-control" name="sitio" placeholder="Input Sitio">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Building, Street, Compound</label>
                                            <input class="form-control" name="address" placeholder="Input Address">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div class="fw-semibold">Covered Areas (Additional Provinces / Municipalities)</div>
                                        <button type="button" class="btn btn-sm btn-outline-success" id="adAddCoverageBtn">
                                            <i class="bi bi-plus-circle"></i> Add Covered Area
                                        </button>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size:0.95rem;">
                                        Use this if the same Ancestral Domain covers multiple provinces/municipalities.
                                        Primary Location above is saved automatically.
                                    </div>

                                    <div class="mt-3" id="adCoverageList"></div>

                                    <template id="adCoverageRowTpl">
                                        <div class="border rounded-3 p-3 mb-3 bg-white cov-row">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <div class="fw-semibold">Covered Area</div>
                                                <button type="button" class="btn btn-sm btn-outline-danger cov-remove">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <label class="form-label">Province</label>
                                                    <select class="form-select cov-province" name="cov_province_select[]">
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
                                                <div class="col-md-4">
                                                    <label class="form-label">City / Municipality</label>
                                                    <select class="form-select cov-lgu" name="cov_lgu_id[]">
                                                        <option value="">Select City / Municipality</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">District</label>
                                                    <select class="form-select cov-district" name="cov_district[]">
                                                        <option value="N/A">N/A</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Barangay</label>
                                                    <select class="form-select cov-barangay" name="cov_barangay_id[]">
                                                        <option value="">Select Barangay</option>
                                                    </select>
                                                    <small class="text-muted d-block mt-1">If barangays are not yet loaded,
                                                        type it below.</small>
                                                    <input class="form-control mt-2 cov-barangay-text"
                                                        name="cov_barangay_text[]" placeholder="Type barangay (fallback)">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Sitio</label>
                                                    <input class="form-control cov-sitio" name="cov_sitio[]"
                                                        placeholder="Input Sitio">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Building, Street, Compound</label>
                                                    <input class="form-control cov-address" name="cov_address[]"
                                                        placeholder="Input Address">
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-2 mb-2">
                                <input class="form-check-input" type="checkbox" id="overlapping" name="overlapping">
                                <label class="form-check-label" for="overlapping">With Overlapping other AD</label>
                            </div>

                            <div class="mb-0">
                                <label class="form-label fw-semibold">NCIP Instrument Issuance</label>
                                <select class="form-select" name="ncip_instrument">
                                    <option value="">Select NCIP Instrument</option>
                                    <option>CADT</option>
                                    <option>CALT</option>
                                    <option>Other</option>
                                </select>
                            </div>
                        </div>

                        <!-- Step 2 -->
                        <div id="adStep2" class="d-none">
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="fw-semibold mb-2">Additional Information</div>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">CADT Number</label>
                                            <input type="text" class="form-control" name="cadt_number" placeholder="None">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Petition Number</label>
                                            <input type="text" class="form-control" name="petition_number"
                                                placeholder="None">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">LRA Number</label>
                                            <input type="text" class="form-control" name="lra_number" placeholder="None">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Survey Number</label>
                                            <input type="text" class="form-control" name="survey_number" placeholder="None">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Land Area (ha)</label>
                                            <input type="number" step="0.01" class="form-control" name="land_area_ha"
                                                placeholder="e.g., 511515.19">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Population</label>
                                            <input type="number" class="form-control" name="population"
                                                placeholder="e.g., 226261">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Application Status</label>
                                            <select class="form-select" name="application_status" id="adApplicationStatus">
                                                <option value="__NONE__">No Status</option>
                                                <option value="For Processing">For Processing</option>
                                                <option value="On Process">On Process</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="text-muted mt-2" style="font-size:0.95rem;">
                                        Step 2 is optional now — you can expand with attachments & application status later.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-outline-secondary d-none" id="adBackBtn">Back</button>
                        <button type="button" class="btn btn-success" id="adNextBtn">Next</button>
                        <button type="submit" class="btn btn-success d-none" id="adSubmitBtn">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if ($viewDomainEdit): ?>
        <script>
            window.__AD_EDIT__ = <?php echo json_encode($viewDomainEdit, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        </script>
    <?php endif; ?>

    <script>
        (function () {
            const step1 = document.getElementById('adStep1');
            const step2 = document.getElementById('adStep2');
            const stepText = document.getElementById('adStepText');
            const stepBar = document.getElementById('adStepBar');
            const nextBtn = document.getElementById('adNextBtn');
            const backBtn = document.getElementById('adBackBtn');
            const submitBtn = document.getElementById('adSubmitBtn');
            const formEl = document.getElementById('adWizardForm');

            if (!step1 || !step2 || !nextBtn || !backBtn || !submitBtn) return;

            let step = 1;
            function render() {
                stepText.textContent = String(step);
                stepBar.style.width = step === 1 ? '50%' : '100%';
                step1.classList.toggle('d-none', step !== 1);
                step2.classList.toggle('d-none', step !== 2);
                backBtn.classList.toggle('d-none', step !== 2);
                nextBtn.classList.toggle('d-none', step !== 1);
                submitBtn.classList.toggle('d-none', step !== 2);
            }

            nextBtn.addEventListener('click', function () {
                // Step 1 validation: don't proceed unless current step required fields are filled.
                if (formEl) {
                    formEl.classList.add('was-validated');

                    const provinceEl = document.getElementById('adProvince');
                    const lguEl = document.getElementById('adLgu');
                    const districtEl = document.getElementById('adDistrict');

                    if (lguEl) lguEl.setCustomValidity('');
                    if (districtEl) districtEl.setCustomValidity('');

                    const provVal = provinceEl ? (provinceEl.value || '') : '';
                    const isHuc = provVal.startsWith('huc:');

                    // Province is required by HTML, but LGU needs a custom check too.
                    if (lguEl) {
                        if (!isHuc && provVal !== '' && !lguEl.value) {
                            lguEl.setCustomValidity('Please select City / Municipality.');
                        }
                    }

                    // District only required when enabled (HUC mode)
                    if (districtEl && !districtEl.disabled && !districtEl.value) {
                        districtEl.setCustomValidity('Please select District.');
                    }

                    if (!formEl.checkValidity()) {
                        formEl.reportValidity();
                        return;
                    }
                }
                step = 2;
                render();
            });
            backBtn.addEventListener('click', function () {
                step = 1;
                render();
            });

            // reset when modal opens
            const modalEl = document.getElementById('adWizardModal');
            if (modalEl) {
                modalEl.addEventListener('show.bs.modal', function () {
                    step = 1;
                    if (formEl) formEl.classList.remove('was-validated');
                    render();
                });
            }
        })();
    </script>
    <script>
        // Dependent dropdowns (correct PH hierarchy):
        // Province → LGU (City/Municipality)
        // HUC is selected inside Province dropdown as a special option ("huc:<id>") and handled separately.
        (function () {
            const provinceEl = document.getElementById('adProvince');
            const lguEl = document.getElementById('adLgu');
            const districtEl = document.getElementById('adDistrict');
            const independentCityIdEl = document.getElementById('adIndependentCityId');
            const barangayEl = document.getElementById('adBarangay');
            const barangayTextEl = document.getElementById('adBarangayText');
            if (!provinceEl || !lguEl || !districtEl) return;

            async function fetchJson(url) {
                try {
                    const res = await fetch(url, { credentials: 'same-origin' });
                    if (!res.ok) return null;
                    return await res.json();
                } catch (e) {
                    return null;
                }
            }

            function resetDistrict() {
                districtEl.disabled = true;
                districtEl.innerHTML = '<option value="N/A">N/A</option>';
            }

            function setDistricts(list) {
                if (Array.isArray(list) && list.length) {
                    districtEl.disabled = false;
                    districtEl.innerHTML = '';
                    list.forEach((d) => {
                        const opt = document.createElement('option');
                        opt.value = d;
                        opt.textContent = d;
                        districtEl.appendChild(opt);
                    });
                } else {
                    resetDistrict();
                }
            }

            function resetBarangays() {
                if (!barangayEl) return;
                barangayEl.disabled = true;
                barangayEl.innerHTML = '<option value="">Select Barangay</option>';
                if (barangayTextEl) barangayTextEl.value = '';
            }

            function setLguOptions(rows) {
                lguEl.innerHTML = '<option value="">Select City / Municipality</option>';
                if (Array.isArray(rows)) {
                    rows.forEach((r) => {
                        const opt = document.createElement('option');
                        opt.value = String(r.id);
                        opt.textContent = r.name;
                        lguEl.appendChild(opt);
                    });
                }
                lguEl.disabled = false;
            }

            async function loadBarangays(lguId) {
                if (!barangayEl) return;
                resetBarangays();
                if (!lguId) return;
                const data = await fetchJson(`location_api.php?action=barangays&lgu_id=${encodeURIComponent(lguId)}`);
                const list = data && Array.isArray(data.barangays) ? data.barangays : [];
                barangayEl.disabled = false;
                barangayEl.innerHTML = '<option value="">Select Barangay</option>';
                if (!list.length) {
                    const opt = document.createElement('option');
                    opt.value = '';
                    opt.textContent = 'No barangay data loaded';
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

            function setLguSingle(id, label) {
                lguEl.innerHTML = '';
                const opt = document.createElement('option');
                opt.value = String(id);
                opt.textContent = label;
                lguEl.appendChild(opt);
                lguEl.value = String(id);
                lguEl.disabled = false;
            }

            provinceEl.addEventListener('change', async () => {
                resetDistrict();
                resetBarangays();

                const rawVal = provinceEl.value || '';

                // HUC inside province dropdown: value like "huc:123"
                if (rawVal.startsWith('huc:')) {
                    const cityId = rawVal.split(':')[1] || '';
                    if (independentCityIdEl) independentCityIdEl.value = cityId;

                    // Set LGU directly to the chosen HUC (no province)
                    const label = provinceEl.options[provinceEl.selectedIndex]?.textContent || 'Independent City';
                    setLguSingle(cityId, label);

                    // Districts + barangays
                    const d = await fetchJson(`location_api.php?action=districts&lgu_id=${encodeURIComponent(cityId)}`);
                    setDistricts((d && d.districts) || []);
                    await loadBarangays(cityId);
                    return;
                }

                // Normal province selection
                if (independentCityIdEl) independentCityIdEl.value = '';

                const provId = rawVal;
                lguEl.disabled = true;
                lguEl.innerHTML = '<option value="">Loading...</option>';
                if (!provId) {
                    lguEl.innerHTML = '<option value="">Select City / Municipality</option>';
                    return;
                }
                const data = await fetchJson(`location_api.php?action=lgus&province_id=${encodeURIComponent(provId)}`);
                setLguOptions((data && data.lgus) || []);
            });

            lguEl.addEventListener('change', async () => {
                // districts only apply to independent city selection
                if (!(provinceEl.value || '').startsWith('huc:')) resetDistrict();
                await loadBarangays(lguEl.value);
            });
        })();
    </script>

    <script>
        // Covered Areas (additional provinces/municipalities) - dynamic rows
        (function () {
            const listEl = document.getElementById('adCoverageList');
            const tpl = document.getElementById('adCoverageRowTpl');
            const addBtn = document.getElementById('adAddCoverageBtn');
            if (!listEl || !tpl || !addBtn) return;

            async function fetchJson(url) {
                try {
                    const res = await fetch(url, { credentials: 'same-origin' });
                    if (!res.ok) return null;
                    return await res.json();
                } catch (e) {
                    return null;
                }
            }

            function resetDistrict(districtEl) {
                districtEl.innerHTML = '<option value="N/A">N/A</option>';
                districtEl.value = 'N/A';
            }

            function setDistricts(districtEl, list) {
                if (Array.isArray(list) && list.length) {
                    districtEl.innerHTML = '';
                    list.forEach((d) => {
                        const opt = document.createElement('option');
                        opt.value = d;
                        opt.textContent = d;
                        districtEl.appendChild(opt);
                    });
                } else {
                    resetDistrict(districtEl);
                }
            }

            function setLguOptions(lguEl, rows) {
                lguEl.innerHTML = '<option value="">Select City / Municipality</option>';
                if (Array.isArray(rows)) {
                    rows.forEach((r) => {
                        const opt = document.createElement('option');
                        opt.value = String(r.id);
                        opt.textContent = r.name;
                        lguEl.appendChild(opt);
                    });
                }
            }

            async function loadBarangays(barangayEl, lguId) {
                barangayEl.innerHTML = '<option value="">Select Barangay</option>';
                if (!lguId) return;
                const data = await fetchJson(`location_api.php?action=barangays&lgu_id=${encodeURIComponent(lguId)}`);
                const list = data && Array.isArray(data.barangays) ? data.barangays : [];
                if (!list.length) return;
                list.forEach((b) => {
                    const opt = document.createElement('option');
                    opt.value = String(b.id);
                    opt.textContent = b.name;
                    barangayEl.appendChild(opt);
                });
            }

            function setLguSingle(lguEl, id, label) {
                lguEl.innerHTML = '';
                const opt = document.createElement('option');
                opt.value = String(id);
                opt.textContent = label;
                lguEl.appendChild(opt);
                lguEl.value = String(id);
            }

            function initRow(rowEl) {
                const provinceEl = rowEl.querySelector('.cov-province');
                const lguEl = rowEl.querySelector('.cov-lgu');
                const districtEl = rowEl.querySelector('.cov-district');
                const barangayEl = rowEl.querySelector('.cov-barangay');
                const removeBtn = rowEl.querySelector('.cov-remove');

                if (!provinceEl || !lguEl || !districtEl || !barangayEl || !removeBtn) return;

                removeBtn.addEventListener('click', () => rowEl.remove());

                provinceEl.addEventListener('change', async () => {
                    resetDistrict(districtEl);
                    barangayEl.innerHTML = '<option value="">Select Barangay</option>';
                    lguEl.innerHTML = '<option value="">Loading...</option>';

                    const raw = provinceEl.value || '';
                    if (!raw) {
                        lguEl.innerHTML = '<option value="">Select City / Municipality</option>';
                        return;
                    }

                    if (raw.startsWith('huc:')) {
                        const cityId = raw.split(':')[1] || '';
                        const label = provinceEl.options[provinceEl.selectedIndex]?.textContent || 'Independent City';
                        setLguSingle(lguEl, cityId, label);
                        const d = await fetchJson(`location_api.php?action=districts&lgu_id=${encodeURIComponent(cityId)}`);
                        setDistricts(districtEl, (d && d.districts) || []);
                        await loadBarangays(barangayEl, cityId);
                        return;
                    }

                    const data = await fetchJson(`location_api.php?action=lgus&province_id=${encodeURIComponent(raw)}`);
                    setLguOptions(lguEl, (data && data.lgus) || []);
                });

                lguEl.addEventListener('change', async () => {
                    // reset district when not HUC
                    if (!(provinceEl.value || '').startsWith('huc:')) {
                        resetDistrict(districtEl);
                    }
                    await loadBarangays(barangayEl, lguEl.value);
                });
            }

            function addRow(prefill) {
                const node = tpl.content.cloneNode(true);
                const wrapper = document.createElement('div');
                wrapper.appendChild(node);
                const rowEl = wrapper.firstElementChild;
                listEl.appendChild(rowEl);
                initRow(rowEl);

                if (prefill) {
                    const provinceEl = rowEl.querySelector('.cov-province');
                    const lguEl = rowEl.querySelector('.cov-lgu');
                    const districtEl = rowEl.querySelector('.cov-district');
                    const barangayEl = rowEl.querySelector('.cov-barangay');
                    const barangayTextEl = rowEl.querySelector('.cov-barangay-text');
                    const sitioEl = rowEl.querySelector('.cov-sitio');
                    const addrEl = rowEl.querySelector('.cov-address');

                    if (provinceEl && prefill.province_select) {
                        provinceEl.value = prefill.province_select;
                        provinceEl.dispatchEvent(new Event('change'));
                    }

                    // Wait a bit for async load then set values
                    setTimeout(async () => {
                        if (lguEl && prefill.lgu_id) {
                            lguEl.value = String(prefill.lgu_id);
                            lguEl.dispatchEvent(new Event('change'));
                        }
                        setTimeout(() => {
                            if (districtEl && prefill.district) districtEl.value = prefill.district;
                            if (barangayEl && prefill.barangay_id) barangayEl.value = String(prefill.barangay_id);
                            if (barangayTextEl) barangayTextEl.value = prefill.barangay_text || '';
                            if (sitioEl) sitioEl.value = prefill.sitio || '';
                            if (addrEl) addrEl.value = prefill.address || '';
                        }, 400);
                    }, 350);
                }
            }

            addBtn.addEventListener('click', () => addRow(null));

            // Expose controller for create/edit script
            window.__AD_COV__ = {
                clear: () => { listEl.innerHTML = ''; },
                load: (arr) => {
                    listEl.innerHTML = '';
                    (Array.isArray(arr) ? arr : []).forEach((c) => addRow(c));
                },
            };
        })();
    </script>

    <script>
        // Create vs Edit mode + prefill
        (function () {
            const modalEl = document.getElementById('adWizardModal');
            const formEl = document.getElementById('adWizardForm');
            const actionEl = document.getElementById('adWizardAction');
            const idEl = document.getElementById('adWizardId');
            const submitBtn = document.getElementById('adSubmitBtn');
            const editBtn = document.getElementById('adEditBtn');
            const createBtn = document.getElementById('adAddBtn');

            if (!modalEl || !formEl || !actionEl || !idEl || !submitBtn) return;

            const f = (name) => formEl.querySelector(`[name="${name}"]`);

            function syncOwnerUIFromValue(value) {
                const selectEl = document.getElementById('adOwnerSelect');
                const hiddenEl = document.getElementById('adOwnerValue');
                const customEl = document.getElementById('adOwnerCustom');
                if (!selectEl || !hiddenEl || !customEl) return;

                const v = (value || '').trim();
                hiddenEl.value = v;

                // Try match existing option
                const opts = Array.from(selectEl.options).map(o => o.value);
                if (v && opts.includes(v)) {
                    selectEl.value = v;
                    customEl.classList.add('d-none');
                    customEl.value = '';
                    return;
                }

                if (v) {
                    selectEl.value = '__OTHER__';
                    customEl.classList.remove('d-none');
                    customEl.value = v;
                } else {
                    selectEl.value = '';
                    customEl.classList.add('d-none');
                    customEl.value = '';
                }
            }

            function wireOwnerUI() {
                const selectEl = document.getElementById('adOwnerSelect');
                const hiddenEl = document.getElementById('adOwnerValue');
                const customEl = document.getElementById('adOwnerCustom');
                if (!selectEl || !hiddenEl || !customEl) return;

                selectEl.addEventListener('change', () => {
                    if (selectEl.value === '__OTHER__') {
                        customEl.classList.remove('d-none');
                        customEl.focus();
                        hiddenEl.value = (customEl.value || '').trim();
                    } else {
                        customEl.classList.add('d-none');
                        customEl.value = '';
                        hiddenEl.value = (selectEl.value || '').trim();
                    }
                });

                customEl.addEventListener('input', () => {
                    if (selectEl.value === '__OTHER__') {
                        hiddenEl.value = (customEl.value || '').trim();
                    }
                });

                // Initialize default state on load
                syncOwnerUIFromValue(hiddenEl.value || '');
            }

            function setCreateMode() {
                actionEl.value = 'create_ad';
                idEl.value = '';
                submitBtn.textContent = 'Save';
                // clear form
                formEl.reset();
                // make dependent selects return to initial state
                const provinceEl = document.getElementById('adProvince');
                const lguEl = document.getElementById('adLgu');
                const districtEl = document.getElementById('adDistrict');
                const barangayEl = document.getElementById('adBarangay');
                const independentCityIdEl = document.getElementById('adIndependentCityId');
                if (provinceEl) provinceEl.value = '';
                if (independentCityIdEl) independentCityIdEl.value = '';
                if (lguEl) {
                    lguEl.disabled = true;
                    lguEl.innerHTML = '<option value="">Select City / Municipality</option>';
                }
                if (districtEl) {
                    districtEl.disabled = true;
                    districtEl.innerHTML = '<option value="N/A">N/A</option>';
                }
                if (barangayEl) {
                    barangayEl.disabled = true;
                    barangayEl.innerHTML = '<option value="">Select Barangay</option>';
                }
                const barangayText = document.getElementById('adBarangayText');
                if (barangayText) barangayText.value = '';

                // Reset owner UI
                const ownerHidden = document.getElementById('adOwnerValue');
                if (ownerHidden) ownerHidden.value = '';
                syncOwnerUIFromValue('');

                // Clear additional covered areas
                if (window.__AD_COV__ && typeof window.__AD_COV__.clear === 'function') {
                    window.__AD_COV__.clear();
                }
            }

            function waitFor(predicate, timeoutMs = 4000, intervalMs = 60) {
                const start = Date.now();
                return new Promise((resolve) => {
                    const tick = () => {
                        if (predicate()) return resolve(true);
                        if (Date.now() - start > timeoutMs) return resolve(false);
                        setTimeout(tick, intervalMs);
                    };
                    tick();
                });
            }

            async function setEditMode(data) {
                if (!data || !data.id) return;
                actionEl.value = 'update_ad';
                idEl.value = String(data.id);
                submitBtn.textContent = 'Update';

                // Load additional covered areas
                if (window.__AD_COV__ && typeof window.__AD_COV__.load === 'function') {
                    window.__AD_COV__.load(data.coverages || []);
                }

                // Step 1
                if (f('ad_name')) f('ad_name').value = data.ad_name || '';
                // Owner (dropdown + other)
                syncOwnerUIFromValue(data.ad_owner || '');
                if (f('sitio')) f('sitio').value = data.sitio || '';
                if (f('address')) f('address').value = data.address || '';
                if (f('ncip_instrument')) f('ncip_instrument').value = data.ncip_instrument || '';
                if (f('overlapping')) f('overlapping').checked = Number(data.overlapping) === 1;

                // Step 2
                if (f('cadt_number')) f('cadt_number').value = data.cadt_number || '';
                if (f('petition_number')) f('petition_number').value = data.petition_number || '';
                if (f('lra_number')) f('lra_number').value = data.lra_number || '';
                if (f('survey_number')) f('survey_number').value = data.survey_number || '';
                if (f('land_area_ha')) f('land_area_ha').value = data.land_area_ha ?? '';
                if (f('population')) f('population').value = data.population ?? '';
                if (f('application_status')) f('application_status').value = (data.application_status && String(data.application_status).trim() !== '') ? data.application_status : '__NONE__';

                // Location + dependent loads
                const provinceEl = document.getElementById('adProvince');
                const lguEl = document.getElementById('adLgu');
                const districtEl = document.getElementById('adDistrict');
                const barangayEl = document.getElementById('adBarangay');
                const barangayTextEl = document.getElementById('adBarangayText');
                const independentCityIdEl = document.getElementById('adIndependentCityId');

                if (provinceEl) {
                    provinceEl.value = data.province_select || '';
                    provinceEl.dispatchEvent(new Event('change'));
                }

                // Wait for LGU options (province mode) OR immediate for HUC
                await waitFor(() => lguEl && !lguEl.disabled, 5000);
                if (lguEl && data.lgu_id) {
                    lguEl.value = String(data.lgu_id);
                    lguEl.dispatchEvent(new Event('change'));
                }

                // HUC district selection
                if ((data.province_select || '').startsWith('huc:')) {
                    if (independentCityIdEl) independentCityIdEl.value = String(data.independent_city_id || '');
                    await waitFor(() => districtEl && !districtEl.disabled && districtEl.options.length > 0, 5000);
                    if (districtEl && data.district) districtEl.value = data.district;
                }

                // Barangay select
                await waitFor(() => barangayEl && (!barangayEl.disabled || barangayEl.options.length > 1), 6000);
                if (barangayEl && data.barangay_id) {
                    barangayEl.value = String(data.barangay_id);
                }
                if (barangayTextEl) barangayTextEl.value = data.barangay_text || '';
            }

            // When opening modal from "Add New Domain", use create mode
            if (createBtn) {
                createBtn.addEventListener('click', () => setCreateMode());
            }

            // When opening modal from edit button, prefill
            if (editBtn) {
                editBtn.addEventListener('click', async () => {
                    // Keep whatever the user previously typed? No, overwrite with record values.
                    formEl.reset();
                    await setEditMode(window.__AD_EDIT__ || null);
                });
            }

            // Ensure owner UI is wired even if modal is opened without clicking Add/Edit (fallback)
            wireOwnerUI();
        })();
    </script>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>