<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'Dashboard';
require_once 'includes/header.php';

$conn = getDBConnection();

// Dashboard filters (functional)
$selectedRegionCode = sanitizeInput($_GET['region'] ?? ''); // e.g. R09
$selectedAdId = isset($_GET['ad_id']) ? intval($_GET['ad_id']) : 0;

$regions = [];
$regionNameFilter = '';
$res = $conn->query("SELECT code, name FROM ph_regions ORDER BY name");
$regions = $res->fetchAll();
if (count($regions) === 0) {
    $regions[] = ['code' => 'R09', 'name' => 'Region IX – Zamboanga Peninsula'];
}
if ($selectedRegionCode !== '') {
    foreach ($regions as $r) {
        if (($r['code'] ?? '') === $selectedRegionCode) {
            $regionNameFilter = (string) ($r['name'] ?? '');
            break;
        }
    }
}

// AD list for dropdown (filtered by region if selected)
$adList = [];
if ($regionNameFilter !== '') {
    $stmt = $conn->prepare("SELECT id, ad_name, region FROM ancestral_domains WHERE status='active' AND region = ? ORDER BY ad_name");
    $stmt->execute([$regionNameFilter]);
    $adList = $stmt->fetchAll();
} else {
    $res = $conn->query("SELECT id, ad_name, region FROM ancestral_domains WHERE status='active' ORDER BY ad_name");
    $adList = $res->fetchAll();
}

// If AD selected, ensure it exists and (optionally) lock region filter to its region for consistency
if ($selectedAdId > 0) {
    $stmt = $conn->prepare("SELECT id, region FROM ancestral_domains WHERE id = ? AND status='active' LIMIT 1");
    $stmt->execute([$selectedAdId]);
    $adRow = $stmt->fetch();
    if (!$adRow) {
        $selectedAdId = 0;
    } else if ($regionNameFilter === '') {
        // If region not selected, set it based on selected AD's region (best UX)
        $regionNameFilter = (string) ($adRow['region'] ?? '');
        foreach ($regions as $r) {
            if (($r['name'] ?? '') === $regionNameFilter) {
                $selectedRegionCode = (string) $r['code'];
                break;
            }
        }
    }
}

// Get statistics
$stats = [];

// Total users (only for super_admin and admin)
if (in_array($_SESSION['user_role'], ['super_admin', 'admin'])) {
    $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE status = 'active'");
    $stats['users'] = $result->fetch()['total'];
}

// Counts by category for dashboard tiles
$categoryCounts = [];
$result = $conn->query("
    SELECT COALESCE(NULLIF(TRIM(category), ''), 'Uncategorized') AS category, COUNT(*) AS total
    FROM records
    WHERE status != 'deleted'
    GROUP BY COALESCE(NULLIF(TRIM(category), ''), 'Uncategorized')
");
while ($row = $result->fetch()) {
    $categoryCounts[$row['category']] = (int) $row['total'];
}

// Helper: safe count fetch
$countOf = function (string $cat) use ($categoryCounts) {
    return $categoryCounts[$cat] ?? 0;
};

// Total records
$stats['records'] = array_sum($categoryCounts);

// User-derived metrics (placeholders for future real AD datasets)
$result = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'user' AND status = 'active'");
$stats['ip_groups'] = (int) $result->fetch()['total']; // proxy metric
$stats['ad_rightsholders'] = $stats['ip_groups']; // proxy metric

// AD metrics (from ancestral_domains; filtered by dashboard selects)
$adTotal = 0;
$adLandArea = 0.0;
$adPopulation = 0;

if ($selectedAdId > 0) {
    $stmt = $conn->prepare("
        SELECT
            COUNT(*) AS total,
            COALESCE(SUM(land_area_ha), 0) AS land_area,
            COALESCE(SUM(population), 0) AS population
        FROM ancestral_domains
        WHERE status='active' AND id = ?
    ");
    $stmt->execute([$selectedAdId]);
    $row = $stmt->fetch();
    $adTotal = (int) ($row['total'] ?? 0);
    $adLandArea = (float) ($row['land_area'] ?? 0);
    $adPopulation = (int) ($row['population'] ?? 0);
} else if ($regionNameFilter !== '') {
    $stmt = $conn->prepare("
        SELECT
            COUNT(*) AS total,
            COALESCE(SUM(land_area_ha), 0) AS land_area,
            COALESCE(SUM(population), 0) AS population
        FROM ancestral_domains
        WHERE status='active' AND region = ?
    ");
    $stmt->execute([$regionNameFilter]);
    $row = $stmt->fetch();
    $adTotal = (int) ($row['total'] ?? 0);
    $adLandArea = (float) ($row['land_area'] ?? 0);
    $adPopulation = (int) ($row['population'] ?? 0);
} else {
    $res = $conn->query("
        SELECT
            COUNT(*) AS total,
            COALESCE(SUM(land_area_ha), 0) AS land_area,
            COALESCE(SUM(population), 0) AS population
        FROM ancestral_domains
        WHERE status='active'
    ");
    $row = $res->fetch();
    $adTotal = (int) ($row['total'] ?? 0);
    $adLandArea = (float) ($row['land_area'] ?? 0);
    $adPopulation = (int) ($row['population'] ?? 0);
}


// Calculate statistics for charts
$chartStats = [
    'ad_rightsholders' => [
        'inside' => 0,
        'outside' => 0,
        'total' => 0
    ],
    'sex_distribution' => [
        'male' => 0,
        'female' => 0,
        'total' => 0
    ],
    'population_breakdown' => [
        'rightsholder_inside' => 0,
        'ip_migrant' => 0,
        'non_ip' => 0,
        'total' => 0
    ],
    'ncip_instrument' => [
        'cadt' => 0,
        'cradc' => 0,
        'none' => 0,
        'total' => 0
    ]
];

// AD RightsHolders: Inside vs Outside (using population as proxy)
// For now, we'll use placeholder data structure - you can connect to real data later
$res = $conn->query("
    SELECT 
        COALESCE(SUM(population), 0) as total_pop,
        COUNT(*) as total_ad
    FROM ancestral_domains 
    WHERE status='active'
");
if ($res) {
    $row = $res->fetch();
    $totalPop = (int) ($row['total_pop'] ?? 0);
    // Placeholder: 98% inside, 2% outside
    $chartStats['ad_rightsholders']['inside'] = (int) ($totalPop * 0.98);
    $chartStats['ad_rightsholders']['outside'] = (int) ($totalPop * 0.02);
    $chartStats['ad_rightsholders']['total'] = $chartStats['ad_rightsholders']['inside'] + $chartStats['ad_rightsholders']['outside'];
}

// Sex Distribution: Male vs Female (placeholder - 51% male, 49% female)
$totalSex = (int) ($chartStats['ad_rightsholders']['total'] * 0.52); // ~1.3M from 2.5M
$chartStats['sex_distribution']['male'] = (int) ($totalSex * 0.51);
$chartStats['sex_distribution']['female'] = (int) ($totalSex * 0.49);
$chartStats['sex_distribution']['total'] = $chartStats['sex_distribution']['male'] + $chartStats['sex_distribution']['female'];

// Population Breakdown: Rightsholder (Inside), IP Migrant, Non-IP
$chartStats['population_breakdown']['rightsholder_inside'] = $chartStats['ad_rightsholders']['inside'];
$chartStats['population_breakdown']['ip_migrant'] = (int) ($totalPop * 0.007); // ~1%
$chartStats['population_breakdown']['non_ip'] = (int) ($totalPop * 0.024); // ~2%
$chartStats['population_breakdown']['total'] = $chartStats['population_breakdown']['rightsholder_inside'] +
    $chartStats['population_breakdown']['ip_migrant'] +
    $chartStats['population_breakdown']['non_ip'];

// NCIP Instrument: CADT, CRADC, NONE (from ancestral_domains)
$res = $conn->query("
    SELECT 
        SUM(CASE WHEN cadt_number IS NOT NULL AND cadt_number != '' THEN 1 ELSE 0 END) as cadt,
        SUM(CASE WHEN petition_number IS NOT NULL AND petition_number != '' THEN 1 ELSE 0 END) as cradc,
        COUNT(*) as total
    FROM ancestral_domains 
    WHERE status='active'
");
if ($res) {
    $row = $res->fetch();
    $chartStats['ncip_instrument']['cadt'] = (int) ($row['cadt'] ?? 0);
    $chartStats['ncip_instrument']['cradc'] = (int) ($row['cradc'] ?? 0);
    $chartStats['ncip_instrument']['total'] = (int) ($row['total'] ?? 0);
    $chartStats['ncip_instrument']['none'] = $chartStats['ncip_instrument']['total'] -
        $chartStats['ncip_instrument']['cadt'] -
        $chartStats['ncip_instrument']['cradc'];
}

// Age Distribution (placeholder - connect to real demographic data later)
$chartStats['age_distribution'] = [
    '0_14' => 26,
    '15_30' => 30,
    '31_69' => 34,
    '60_plus' => 10
];

// FPIC Statistics
$fpicTotal = 0;
$fpicInvestment = 0.0;
$fpicBenefits = 0.0;
$res = $conn->query("
    SELECT 
        COUNT(*) as total,
        COALESCE(SUM(investment), 0) as total_investment
    FROM fpic_records 
    WHERE status='active'
");
if ($res) {
    $row = $res->fetch();
    $fpicTotal = (int) ($row['total'] ?? 0);
    $fpicInvestment = (float) ($row['total_investment'] ?? 0);
    // Benefits placeholder (can be calculated from actual benefits data later)
    $fpicBenefits = $fpicInvestment * 0.272; // ~27.2% of investment as benefits
}

// FPIC Project Type Distribution
$fpicTypes = [
    'government' => 0,
    'jdp' => 0,
    'large_scale' => 0,
    'small_scale' => 0
];
$res = $conn->query("
    SELECT project_type, COUNT(*) as cnt
    FROM fpic_records 
    WHERE status='active' AND project_type IS NOT NULL AND project_type != ''
    GROUP BY project_type
");
if ($res) {
    while ($row = $res->fetch()) {
        $type = strtolower(trim($row['project_type']));
        $cnt = (int) ($row['cnt'] ?? 0);
        if (strpos($type, 'government') !== false || strpos($type, 'gov') !== false) {
            $fpicTypes['government'] += $cnt;
        } else if (strpos($type, 'jdp') !== false) {
            $fpicTypes['jdp'] += $cnt;
        } else if (strpos($type, 'large') !== false || strpos($type, 'large scale') !== false) {
            $fpicTypes['large_scale'] += $cnt;
        } else if (strpos($type, 'small') !== false || strpos($type, 'small scale') !== false) {
            $fpicTypes['small_scale'] += $cnt;
        }
    }
}
// If no data, use placeholder values
if (array_sum($fpicTypes) === 0) {
    $fpicTypes['government'] = (int) ($fpicTotal * 0.74);
    $fpicTypes['jdp'] = (int) ($fpicTotal * 0.01);
    $fpicTypes['large_scale'] = (int) ($fpicTotal * 0.13);
    $fpicTypes['small_scale'] = $fpicTotal - $fpicTypes['government'] - $fpicTypes['jdp'] - $fpicTypes['large_scale'];
}

// FPIC Project Class Distribution (placeholder - connect to real class data later)
$fpicClasses = [
    'farm_market_roads' => 798,
    'agro_tourism' => 1,
    'sand_gravel' => 0,
    'forest_management' => 10,
    'others' => max(0, $fpicTotal - 809)
];
$fpicClassTotal = array_sum($fpicClasses);
if ($fpicClassTotal === 0) {
    $fpicClasses = [
        'farm_market_roads' => (int) ($fpicTotal * 0.70),
        'agro_tourism' => (int) ($fpicTotal * 0.01),
        'sand_gravel' => 0,
        'forest_management' => (int) ($fpicTotal * 0.01),
        'others' => max(0, $fpicTotal - (int) ($fpicTotal * 0.72))
    ];
}

$conn = null;
?>

<div class="container-fluid">
    <!-- Glass Hero Header -->
    <div class="dash-hero"
        style="border-radius: 24px; margin-bottom: var(--section-spacing); padding: 35px 35px; background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%); position: relative; overflow: hidden; box-shadow: 0 15px 35px rgba(0,0,0,0.08);">
        <!-- Abstract background elements -->
        <div
            style="position: absolute; top: -100px; right: -100px; width: 300px; height: 300px; background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%); border-radius: 50%;">
        </div>
        <div
            style="position: absolute; bottom: -50px; left: 10%; width: 200px; height: 200px; background: radial-gradient(circle, rgba(255,255,255,0.05) 0%, transparent 70%); border-radius: 50%;">
        </div>

        <div class="row align-items-center position-relative" style="z-index: 2;">
            <div class="col-lg-8">
                <?php
                $hour = date('H');
                $greeting = ($hour < 12) ? 'Good Morning' : (($hour < 18) ? 'Good Afternoon' : 'Good Evening');
                $emoji = ($hour < 12) ? '☀️' : (($hour < 18) ? '🌤️' : '🌙');
                ?>
                <div class="welcome"
                    style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.15em; color: rgba(255,255,255,0.7); margin-bottom: 8px;">
                    <?php echo $greeting; ?>, <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                    <?php echo $emoji; ?>
                </div>
                <h1
                    style="font-size: 26px; font-weight: 700; color: white; margin-bottom: 8px; letter-spacing: -0.01em;">
                    NCIP Integrated Dashboard
                </h1>
                <p
                    style="font-size: 13px; color: rgba(255,255,255,0.85); max-width: 580px; line-height: 1.5; margin: 0;">
                    Comprehensive overview of Rights to Ancestral Domain and Self Governance. Monitoring regional
                    progress and domain statistics in real-time.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
                <div class="quick-actions" style="display: flex; gap: 10px; justify-content: flex-end;">
                    <a href="ad.php" class="btn btn-light"
                        style="background: white; color: var(--primary-color); border: none; padding: 10px 20px; border-radius: 12px; font-weight: 700; font-size: 12px; box-shadow: 0 6px 12px rgba(0,0,0,0.1);">
                        <i class="bi bi-plus-circle me-2"></i> Add Domain
                    </a>
                    <a href="records.php" class="btn btn-outline-light"
                        style="border: 1px solid rgba(255,255,255,0.4); background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); color: white; padding: 10px 20px; border-radius: 12px; font-weight: 700; font-size: 12px;">
                        <i class="bi bi-file-earmark-plus me-2"></i> New Record
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Glass Section Tabs -->
    <div style="display: flex; justify-content: center; margin-bottom: var(--section-spacing);">
        <div class="dash-tabs">
            <button type="button" class="dash-tab active" data-dash-tab="rad">🗺️ Rights to Ancestral Domain</button>
            <button type="button" class="dash-tab" data-dash-tab="rsg">⚖️ Rights to Self Governance</button>
        </div>
    </div>

    <!-- Filters row (functional) -->
    <div class="dash-filters">
        <div class="d-flex align-items-center mb-3">
            <i class="bi bi-filter-circle me-2 text-primary"></i>
            <h6 class="mb-0 fw-bold">Filter Results</h6>
        </div>
        <form class="row g-3" method="GET">
            <div class="col-12 col-md-6">
                <div class="input-group flex-nowrap">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i
                            class="bi bi-geo-alt"></i></span>
                    <select class="form-select border-start-0 ps-0 text-truncate" name="region"
                        onchange="this.form.submit()">
                        <option value="" <?php echo $selectedRegionCode === '' ? 'selected' : ''; ?>>All Regions</option>
                        <?php foreach ($regions as $r): ?>
                            <option value="<?php echo htmlspecialchars($r['code']); ?>" <?php echo $selectedRegionCode === ($r['code'] ?? '') ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($r['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="input-group flex-nowrap">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i
                            class="bi bi-bank"></i></span>
                    <select class="form-select border-start-0 ps-0 text-truncate" name="ad_id"
                        onchange="this.form.submit()">
                        <option value="0" <?php echo $selectedAdId === 0 ? 'selected' : ''; ?>>All Ancestral Domains
                        </option>
                        <?php foreach ($adList as $ad): ?>
                            <option value="<?php echo (int) $ad['id']; ?>" <?php echo $selectedAdId === (int) $ad['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($ad['ad_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </form>
    </div>

    <!-- KPI Tiles (RAD) -->
    <div class="row g-4" style="margin-bottom: var(--section-spacing);" id="dashPanelRad">
        <div class="col-md-3 col-sm-6">
            <div class="kpi-tile">
                <div class="kpi-label">IP Groups</div>
                <div class="kpi-value"><?php echo number_format($stats['ip_groups']); ?></div>
                <i class="bi bi-people-fill kpi-icon"></i>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="kpi-tile">
                <div class="kpi-label">Ancestral Domains</div>
                <div class="kpi-value"><?php echo number_format($adTotal); ?></div>
                <i class="bi bi-geo-fill kpi-icon"></i>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="kpi-tile alt">
                <div class="kpi-label">Land Area (ha)</div>
                <div class="kpi-value"><?php echo number_format($adLandArea, 0); ?></div>
                <i class="bi bi-map-fill kpi-icon"></i>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="kpi-tile alt">
                <div class="kpi-label">Total Population</div>
                <div class="kpi-value"><?php echo $adPopulation ? number_format($adPopulation) : '—'; ?></div>
                <i class="bi bi-person-badge-fill kpi-icon"></i>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="kpi-tile">
                <div class="kpi-label">ADSDPP Records</div>
                <div class="kpi-value"><?php echo $countOf('ADSDPP'); ?></div>
                <i class="bi bi-folder-fill kpi-icon"></i>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="kpi-tile">
                <div class="kpi-label">EPR Records</div>
                <div class="kpi-value"><?php echo $countOf('EPR'); ?></div>
                <i class="bi bi-file-earmark-check-fill kpi-icon"></i>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="kpi-tile">
                <div class="kpi-label">CRMDP Records</div>
                <div class="kpi-value"><?php echo $countOf('CRMDP'); ?></div>
                <i class="bi bi-shield-check kpi-icon"></i>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="kpi-tile">
                <div class="kpi-label">AD Rights Holders</div>
                <div class="kpi-value"><?php echo number_format($stats['ad_rightsholders']); ?></div>
                <i class="bi bi-person-check-fill kpi-icon"></i>
            </div>
        </div>
    </div>

    <!-- Statistics Charts -->
    <div class="row g-4" style="margin-bottom: var(--section-spacing);">
        <!-- AD RightsHolders -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-bold mb-3"><i class="bi bi-person-badge me-2 text-primary"></i>AD RightsHolders</h5>
                    <div class="d-flex align-items-center justify-content-center">
                        <div class="position-relative" style="width: 200px; height: 200px;">
                            <canvas id="chartAdRightsHolders"></canvas>
                            <div class="position-absolute top-50 start-50 translate-middle text-center">
                                <i class="bi bi-person" style="font-size: 24px;"></i>
                                <div class="fw-bold mt-1">AD Rightsholder</div>
                                <div class="fw-bold">
                                    <?php echo number_format($chartStats['ad_rightsholders']['total'] / 1000000, 1); ?>M
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #4caf50;">
                                </div>
                                <span>Inside: <?php echo number_format($chartStats['ad_rightsholders']['inside']); ?>
                                    (<?php echo round(($chartStats['ad_rightsholders']['inside'] / max($chartStats['ad_rightsholders']['total'], 1)) * 100); ?>%)</span>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #9e9e9e;">
                                </div>
                                <span>Outside: <?php echo number_format($chartStats['ad_rightsholders']['outside']); ?>
                                    (<?php echo round(($chartStats['ad_rightsholders']['outside'] / max($chartStats['ad_rightsholders']['total'], 1)) * 100); ?>%)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sex Distribution -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-bold mb-3"><i class="bi bi-gender-ambiguous me-2 text-primary"></i>Sex Distribution
                    </h5>
                    <div class="d-flex align-items-center justify-content-around">
                        <div class="text-center">
                            <div class="mb-2">
                                <i class="bi bi-gender-male" style="font-size: 48px; color: #2196f3;"></i>
                            </div>
                            <div class="fw-bold fs-4">51%</div>
                            <div class="text-muted">
                                <?php echo number_format($chartStats['sex_distribution']['male']); ?> Male
                            </div>
                        </div>
                        <div class="text-center">
                            <div class="mb-2">
                                <i class="bi bi-gender-female" style="font-size: 48px; color: #e91e63;"></i>
                            </div>
                            <div class="fw-bold fs-4">49%</div>
                            <div class="text-muted">
                                <?php echo number_format($chartStats['sex_distribution']['female']); ?> Female
                            </div>
                        </div>
                    </div>
                    <div class="text-center mt-3">
                        <div class="text-muted">Total:
                            <?php echo number_format($chartStats['sex_distribution']['total'] / 1000000, 1); ?>M
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Population Breakdown -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-bold mb-3"><i class="bi bi-pie-chart-fill me-2 text-primary"></i>Population Breakdown
                    </h5>
                    <div class="d-flex align-items-center justify-content-center">
                        <div class="position-relative" style="width: 200px; height: 200px;">
                            <canvas id="chartPopulationBreakdown"></canvas>
                            <div class="position-absolute top-50 start-50 translate-middle text-center">
                                <i class="bi bi-people" style="font-size: 24px;"></i>
                                <div class="fw-bold mt-1">Population</div>
                                <div class="fw-bold">
                                    <?php echo number_format($chartStats['population_breakdown']['total'] / 1000000, 1); ?>M
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #4caf50;">
                                </div>
                                <span>Rightsholder (Inside):
                                    <?php echo number_format($chartStats['population_breakdown']['rightsholder_inside']); ?>
                                    (<?php echo round(($chartStats['population_breakdown']['rightsholder_inside'] / max($chartStats['population_breakdown']['total'], 1)) * 100); ?>%)</span>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #2196f3;">
                                </div>
                                <span>IP Migrant:
                                    <?php echo number_format($chartStats['population_breakdown']['ip_migrant']); ?>
                                    (<?php echo round(($chartStats['population_breakdown']['ip_migrant'] / max($chartStats['population_breakdown']['total'], 1)) * 100); ?>%)</span>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #9e9e9e;">
                                </div>
                                <span>Non-IP:
                                    <?php echo number_format($chartStats['population_breakdown']['non_ip']); ?>
                                    (<?php echo round(($chartStats['population_breakdown']['non_ip'] / max($chartStats['population_breakdown']['total'], 1)) * 100); ?>%)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- NCIP Instrument -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-bold mb-3"><i class="bi bi-file-earmark-medical me-2 text-primary"></i>NCIP Instrument
                    </h5>
                    <div class="d-flex align-items-center justify-content-center">
                        <div class="position-relative" style="width: 200px; height: 200px;">
                            <canvas id="chartNcipInstrument"></canvas>
                            <div class="position-absolute top-50 start-50 translate-middle text-center">
                                <div class="fw-bold">NCIP Instrument</div>
                                <div class="fw-bold">
                                    <?php echo number_format($chartStats['ncip_instrument']['total']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #4caf50;">
                                </div>
                                <span>CADT: <?php echo number_format($chartStats['ncip_instrument']['cadt']); ?>
                                    (<?php echo round(($chartStats['ncip_instrument']['cadt'] / max($chartStats['ncip_instrument']['total'], 1)) * 100); ?>%)</span>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #2196f3;">
                                </div>
                                <span>CRADC: <?php echo number_format($chartStats['ncip_instrument']['cradc']); ?>
                                    (<?php echo round(($chartStats['ncip_instrument']['cradc'] / max($chartStats['ncip_instrument']['total'], 1)) * 100); ?>%)</span>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #9e9e9e;">
                                </div>
                                <span>NONE: <?php echo number_format($chartStats['ncip_instrument']['none']); ?>
                                    (<?php echo round(($chartStats['ncip_instrument']['none'] / max($chartStats['ncip_instrument']['total'], 1)) * 100); ?>%)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Age Distribution -->
    <div class="card" style="margin-bottom: var(--section-spacing);">
        <div class="card-body">
            <h5 class="fw-bold mb-3"><i class="bi bi-bar-chart-fill me-2 text-primary"></i>Age Distribution</h5>
            <div style="height: 300px;">
                <canvas id="chartAgeDistribution"></canvas>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-4" style="margin-bottom: var(--section-spacing);">
        <div class="col-md-4">
            <div class="kpi-tile">
                <div class="kpi-label">FPIC Compliance</div>
                <div class="kpi-value"><?php echo number_format($fpicTotal); ?></div>
                <i class="bi bi-file-earmark-text-fill kpi-icon"></i>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kpi-tile">
                <div class="kpi-label">Total Investments</div>
                <div class="kpi-value">₱<?php
                $billions = $fpicInvestment / 1000000000;
                echo number_format($billions, 1);
                ?> B</div>
                <i class="bi bi-currency-exchange kpi-icon"></i>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kpi-tile">
                <div class="kpi-label">Total Benefits</div>
                <div class="kpi-value">₱<?php
                $millions = $fpicBenefits / 1000000;
                echo number_format($millions, 1);
                ?> M</div>
                <i class="bi bi-gift-fill kpi-icon"></i>
            </div>
        </div>
    </div>

    <!-- FPIC Projects -->
    <div class="row g-4" style="margin-bottom: var(--section-spacing);">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-bold mb-3"><i class="bi bi-diagram-2-fill me-2 text-primary"></i>FPIC Projects - Type
                        Distribution</h5>
                    <div class="d-flex align-items-center justify-content-center">
                        <div style="width: 300px; height: 300px;">
                            <canvas id="chartFpicType"></canvas>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #2e7d32;">
                                </div>
                                <span>Government Basic Services: <?php echo number_format($fpicTypes['government']); ?>
                                    (<?php echo $fpicTotal > 0 ? round(($fpicTypes['government'] / $fpicTotal) * 100) : 0; ?>%)</span>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #ffc107;">
                                </div>
                                <span>JDP: <?php echo number_format($fpicTypes['jdp']); ?>
                                    (<?php echo $fpicTotal > 0 ? round(($fpicTypes['jdp'] / $fpicTotal) * 100) : 0; ?>%)</span>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #9e9e9e;">
                                </div>
                                <span>Large Scale Projects: <?php echo number_format($fpicTypes['large_scale']); ?>
                                    (<?php echo $fpicTotal > 0 ? round(($fpicTypes['large_scale'] / $fpicTotal) * 100) : 0; ?>%)</span>
                            </div>
                        </div>
                        <?php if ($fpicTypes['small_scale'] > 0): ?>
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #ff9800;">
                                    </div>
                                    <span>Small Scale Projects: <?php echo number_format($fpicTypes['small_scale']); ?>
                                        (<?php echo $fpicTotal > 0 ? round(($fpicTypes['small_scale'] / $fpicTotal) * 100) : 0; ?>%)</span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-bold mb-3"><i class="bi bi-stack me-2 text-primary"></i>FPIC Projects - Class
                        Distribution</h5>
                    <div class="d-flex align-items-center justify-content-center">
                        <div style="width: 300px; height: 300px;">
                            <canvas id="chartFpicClass"></canvas>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #2e7d32;">
                                </div>
                                <span>Access to Farm to Market roads and bridge projects:
                                    <?php echo number_format($fpicClasses['farm_market_roads']); ?>
                                    (<?php echo $fpicClassTotal > 0 ? round(($fpicClasses['farm_market_roads'] / $fpicClassTotal) * 100) : 0; ?>%)</span>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #ffc107;">
                                </div>
                                <span>Agro-Industrial & Tourism Projects:
                                    <?php echo number_format($fpicClasses['agro_tourism']); ?>
                                    (<?php echo $fpicClassTotal > 0 ? round(($fpicClasses['agro_tourism'] / $fpicClassTotal) * 100) : 0; ?>%)</span>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #c8e6c9;">
                                </div>
                                <span>Commercial Sand and Gravel Permit:
                                    <?php echo number_format($fpicClasses['sand_gravel']); ?>
                                    (<?php echo $fpicClassTotal > 0 ? round(($fpicClasses['sand_gravel'] / $fpicClassTotal) * 100) : 0; ?>%)</span>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #2196f3;">
                                </div>
                                <span>Community Based Forest Management Agreement:
                                    <?php echo number_format($fpicClasses['forest_management']); ?>
                                    (<?php echo $fpicClassTotal > 0 ? round(($fpicClasses['forest_management'] / $fpicClassTotal) * 100) : 0; ?>%)</span>
                            </div>
                        </div>
                        <?php if ($fpicClasses['others'] > 0): ?>
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <div class="rounded me-2" style="width: 20px; height: 20px; background-color: #9e9e9e;">
                                    </div>
                                    <span>Others: <?php echo number_format($fpicClasses['others']); ?>
                                        (<?php echo $fpicClassTotal > 0 ? round(($fpicClasses['others'] / $fpicClassTotal) * 100) : 0; ?>%)</span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI Tiles (RSG) - placeholder panel -->
    <div class="row g-4 d-none" style="margin-bottom: var(--section-spacing);" id="dashPanelRsg">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-people"></i> Rights to Self Governance and Empowerment</h5>
                </div>
                <div class="card-body text-muted">
                    This section is a UI placeholder (no dataset yet). Connect it to your SG/EPR datasets when ready.
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
    (function () {
        // Chart data from PHP
        const chartData = {
            adRightsHolders: {
                inside: <?php echo $chartStats['ad_rightsholders']['inside']; ?>,
                outside: <?php echo $chartStats['ad_rightsholders']['outside']; ?>
            },
            populationBreakdown: {
                rightsholder: <?php echo $chartStats['population_breakdown']['rightsholder_inside']; ?>,
                ipMigrant: <?php echo $chartStats['population_breakdown']['ip_migrant']; ?>,
                nonIp: <?php echo $chartStats['population_breakdown']['non_ip']; ?>
            },
            ncipInstrument: {
                cadt: <?php echo $chartStats['ncip_instrument']['cadt']; ?>,
                cradc: <?php echo $chartStats['ncip_instrument']['cradc']; ?>,
                none: <?php echo $chartStats['ncip_instrument']['none']; ?>
            },
            ageDistribution: {
                '0_14': <?php echo $chartStats['age_distribution']['0_14']; ?>,
                '15_30': <?php echo $chartStats['age_distribution']['15_30']; ?>,
                '31_69': <?php echo $chartStats['age_distribution']['31_69']; ?>,
                '60_plus': <?php echo $chartStats['age_distribution']['60_plus']; ?>
            },
            fpicType: {
                government: <?php echo $fpicTypes['government']; ?>,
                jdp: <?php echo $fpicTypes['jdp']; ?>,
                largeScale: <?php echo $fpicTypes['large_scale']; ?>,
                smallScale: <?php echo $fpicTypes['small_scale']; ?>
            },
            fpicClass: {
                farmMarketRoads: <?php echo $fpicClasses['farm_market_roads']; ?>,
                agroTourism: <?php echo $fpicClasses['agro_tourism']; ?>,
                sandGravel: <?php echo $fpicClasses['sand_gravel']; ?>,
                forestManagement: <?php echo $fpicClasses['forest_management']; ?>,
                others: <?php echo $fpicClasses['others']; ?>
            }
        };

        // AD RightsHolders Chart
        const ctx1 = document.getElementById('chartAdRightsHolders');
        if (ctx1) {
            new Chart(ctx1, {
                type: 'doughnut',
                data: {
                    labels: ['Inside', 'Outside'],
                    datasets: [{
                        data: [chartData.adRightsHolders.inside, chartData.adRightsHolders.outside],
                        backgroundColor: ['#4caf50', '#9e9e9e'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    cutout: '70%',
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            enabled: true
                        }
                    }
                }
            });
        }

        // Population Breakdown Chart
        const ctx2 = document.getElementById('chartPopulationBreakdown');
        if (ctx2) {
            new Chart(ctx2, {
                type: 'doughnut',
                data: {
                    labels: ['Rightsholder (Inside)', 'IP Migrant', 'Non-IP'],
                    datasets: [{
                        data: [chartData.populationBreakdown.rightsholder, chartData.populationBreakdown.ipMigrant, chartData.populationBreakdown.nonIp],
                        backgroundColor: ['#4caf50', '#2196f3', '#9e9e9e'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    cutout: '70%',
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            enabled: true
                        }
                    }
                }
            });
        }

        // NCIP Instrument Chart
        const ctx3 = document.getElementById('chartNcipInstrument');
        if (ctx3) {
            new Chart(ctx3, {
                type: 'doughnut',
                data: {
                    labels: ['CADT', 'CRADC', 'NONE'],
                    datasets: [{
                        data: [chartData.ncipInstrument.cadt, chartData.ncipInstrument.cradc, chartData.ncipInstrument.none],
                        backgroundColor: ['#4caf50', '#2196f3', '#9e9e9e'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    cutout: '70%',
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            enabled: true
                        }
                    }
                }
            });
        }

        // Age Distribution Chart (Horizontal Bar)
        const ctx4 = document.getElementById('chartAgeDistribution');
        if (ctx4) {
            new Chart(ctx4, {
                type: 'bar',
                data: {
                    labels: ['0-14 Years', '15-30 Years', '31-69 Years', '60+ Years'],
                    datasets: [{
                        label: 'Percentage',
                        data: [
                            chartData.ageDistribution['0_14'],
                            chartData.ageDistribution['15_30'],
                            chartData.ageDistribution['31_69'],
                            chartData.ageDistribution['60_plus']
                        ],
                        backgroundColor: ['#2196f3', '#4caf50', '#ff9800', '#f44336'],
                        borderWidth: 0
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return context.parsed.x + '%';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: function (value) {
                                    return value + '%';
                                }
                            }
                        }
                    }
                }
            });
        }

        // FPIC Type Distribution Chart
        const ctx5 = document.getElementById('chartFpicType');
        if (ctx5) {
            const fpicTypeData = [
                chartData.fpicType.government,
                chartData.fpicType.jdp,
                chartData.fpicType.largeScale
            ];
            const fpicTypeLabels = ['Government Basic Services', 'JDP', 'Large Scale Projects'];
            const fpicTypeColors = ['#2e7d32', '#ffc107', '#9e9e9e'];

            if (chartData.fpicType.smallScale > 0) {
                fpicTypeData.push(chartData.fpicType.smallScale);
                fpicTypeLabels.push('Small Scale Projects');
                fpicTypeColors.push('#ff9800');
            }

            new Chart(ctx5, {
                type: 'pie',
                data: {
                    labels: fpicTypeLabels,
                    datasets: [{
                        data: fpicTypeData,
                        backgroundColor: fpicTypeColors,
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            enabled: true
                        }
                    }
                }
            });
        }

        // FPIC Class Distribution Chart
        const ctx6 = document.getElementById('chartFpicClass');
        if (ctx6) {
            const fpicClassData = [
                chartData.fpicClass.farmMarketRoads,
                chartData.fpicClass.agroTourism,
                chartData.fpicClass.sandGravel,
                chartData.fpicClass.forestManagement
            ];
            const fpicClassLabels = [
                'Access to Farm to Market roads and bridge projects',
                'Agro-Industrial & Tourism Projects',
                'Commercial Sand and Gravel Permit',
                'Community Based Forest Management Agreement'
            ];
            const fpicClassColors = ['#2e7d32', '#ffc107', '#c8e6c9', '#2196f3'];

            if (chartData.fpicClass.others > 0) {
                fpicClassData.push(chartData.fpicClass.others);
                fpicClassLabels.push('Others');
                fpicClassColors.push('#9e9e9e');
            }

            new Chart(ctx6, {
                type: 'pie',
                data: {
                    labels: fpicClassLabels,
                    datasets: [{
                        data: fpicClassData,
                        backgroundColor: fpicClassColors,
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            enabled: true
                        }
                    }
                }
            });
        }
    })();
</script>

<?php require_once 'includes/footer.php'; ?>