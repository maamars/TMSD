<?php
require_once 'config/config.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$conn = getDBConnection();

// Identify Region IX (R09)
$regionRes = $conn->query("SELECT id FROM ph_regions WHERE code='R09' LIMIT 1");
$regionId = (int)($regionRes ? ($regionRes->fetch_assoc()['id'] ?? 0) : 0);

$action = $_GET['action'] ?? '';

function jsonOut($data, int $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function normalizePlaceName(string $s): string {
    $s = trim($s);
    $s = mb_strtolower($s, 'UTF-8');
    $s = str_replace(['ñ', 'Ñ'], ['n', 'n'], $s);
    $s = str_replace(['city of ', 'municipality of '], ['', ''], $s);
    // unify President abbreviations
    $s = str_replace(['president '], ['pres '], $s);
    // remove common suffix/prefix noise
    $s = preg_replace('/\((.*?)\)/', ' ', $s); // remove (Pob.) etc
    $s = preg_replace('/[^a-z0-9]+/u', ' ', $s);
    // normalize "City" suffix/prefix differences (e.g., "Dipolog City" vs "City of Dipolog")
    $s = preg_replace('/\bcity\b/u', ' ', $s);
    $s = preg_replace('/\s+/u', ' ', $s);
    return trim($s);
}

function psgcFetchJson(string $path): ?array {
    $base = 'https://psgc.gitlab.io/api/';
    $url = $base . ltrim($path, '/');
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 20,
            'header' => "User-Agent: TMSD-System\r\n",
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);

    $raw = @file_get_contents($url, false, $ctx);
    if (($raw === false || $raw === '') && function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_USERAGENT => 'TMSD-System',
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
    }
    if ($raw === false || $raw === '') return null;
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

/**
 * Auto-import barangays for an LGU from PSGC API (cached into ph_barangays).
 * This makes the dropdown "work" out of the box even if the barangay table starts empty.
 */
function tryAutoImportBarangays(mysqli $conn, int $regionId, int $lguId): int {
    // Resolve LGU from our DB
    $stmt = $conn->prepare("SELECT id, name, lgu_type, province_id FROM ph_lgus WHERE id = ? AND region_id = ? LIMIT 1");
    $stmt->bind_param("ii", $lguId, $regionId);
    $stmt->execute();
    $res = $stmt->get_result();
    $lgu = $res->fetch_assoc();
    $stmt->close();
    if (!$lgu) return 0;

    $lguNameNorm = normalizePlaceName($lgu['name']);

    // Known alias mismatches between our UI naming and PSGC naming
    $aliasNorm = [
        // PSGC sometimes lists "Bacungan" (old) for Leon B. Postigo
        'leon b postigo' => 'bacungan',
        'leon postigo' => 'bacungan',
    ];
    if (isset($aliasNorm[$lguNameNorm])) $lguNameNorm = $aliasNorm[$lguNameNorm];

    $psgcRegionCode = '090000000'; // Region IX on PSGC API
    $psgcSuluProvinceCode = '156600000'; // Sulu on PSGC API (currently under BARMM)

    // Zamboanga City (HUC) on PSGC API is "City of Zamboanga" (code: 097332000)
    if ($lgu['lgu_type'] === 'independent_city' && $lguNameNorm === 'zamboanga') {
        $cityCode = '097332000';
        $barangays = psgcFetchJson("cities/{$cityCode}/barangays/");
        if (!is_array($barangays) || !count($barangays)) return 0;
        $ins = $conn->prepare("INSERT IGNORE INTO ph_barangays (lgu_id, name) VALUES (?, ?)");
        $inserted = 0;
        foreach ($barangays as $b) {
            $bname = $b['name'] ?? '';
            if ($bname === '') continue;
            $ins->bind_param("is", $lguId, $bname);
            $ins->execute();
            $inserted += (int)$ins->affected_rows;
        }
        $ins->close();
        return $inserted;
    }

    // Province-linked LGUs: find PSGC province code by matching province name
    $provinceId = (int)($lgu['province_id'] ?? 0);
    if ($provinceId <= 0) return 0;

    $stmt = $conn->prepare("SELECT name FROM ph_provinces WHERE id = ? AND region_id = ? LIMIT 1");
    $stmt->bind_param("ii", $provinceId, $regionId);
    $stmt->execute();
    $res = $stmt->get_result();
    $prov = $res->fetch_assoc();
    $stmt->close();
    if (!$prov) return 0;

    $provNameNorm = normalizePlaceName($prov['name']);
    $psgcProvinceCode = null;
    if ($provNameNorm === 'sulu') {
        $psgcProvinceCode = $psgcSuluProvinceCode;
    } else {
        $psgcProvinces = psgcFetchJson("regions/{$psgcRegionCode}/provinces/");
        if (!is_array($psgcProvinces)) return 0;
        foreach ($psgcProvinces as $p) {
            if (normalizePlaceName($p['name'] ?? '') === $provNameNorm) {
                $psgcProvinceCode = $p['code'] ?? null;
                break;
            }
        }
    }
    if (!$psgcProvinceCode) return 0;

    // Find PSGC code for this LGU
    $psgcListPath = ($lgu['lgu_type'] === 'component_city') ? "provinces/{$psgcProvinceCode}/cities/" : "provinces/{$psgcProvinceCode}/municipalities/";
    $psgcList = psgcFetchJson($psgcListPath);
    if (!is_array($psgcList)) return 0;

    $psgcLguCode = null;
    foreach ($psgcList as $item) {
        $apiNameNorm = normalizePlaceName($item['name'] ?? '');
        if ($apiNameNorm === $lguNameNorm) {
            $psgcLguCode = $item['code'] ?? null;
            break;
        }
        // Try also matching against oldName (when available)
        $oldNameNorm = normalizePlaceName($item['oldName'] ?? '');
        if ($oldNameNorm !== '' && $oldNameNorm === $lguNameNorm) {
            $psgcLguCode = $item['code'] ?? null;
            break;
        }
    }
    if (!$psgcLguCode) return 0;

    $barangayPath = ($lgu['lgu_type'] === 'component_city') ? "cities/{$psgcLguCode}/barangays/" : "municipalities/{$psgcLguCode}/barangays/";
    $barangays = psgcFetchJson($barangayPath);
    if (!is_array($barangays) || !count($barangays)) return 0;

    $ins = $conn->prepare("INSERT IGNORE INTO ph_barangays (lgu_id, name) VALUES (?, ?)");
    $inserted = 0;
    foreach ($barangays as $b) {
        $bname = $b['name'] ?? '';
        if ($bname === '') continue;
        $ins->bind_param("is", $lguId, $bname);
        $ins->execute();
        $inserted += (int)$ins->affected_rows;
    }
    $ins->close();
    return $inserted;
}

if ($regionId <= 0) {
    jsonOut(['error' => 'Region dataset not initialized.'], 500);
}

if ($action === 'provinces') {
    $stmt = $conn->prepare("SELECT id, name, capital FROM ph_provinces WHERE region_id = ? ORDER BY name");
    $stmt->bind_param("i", $regionId);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    $stmt->close();
    jsonOut(['provinces' => $rows]);
}

if ($action === 'independent_cities') {
    // Defensive de-dup for independent cities (historical DB seeds could create duplicates due to NULL province_id)
    $stmt = $conn->prepare("
        SELECT MIN(id) AS id, name, MAX(classification) AS classification
        FROM ph_lgus
        WHERE region_id = ? AND lgu_type = 'independent_city'
        GROUP BY name
        ORDER BY name
    ");
    $stmt->bind_param("i", $regionId);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    $stmt->close();
    jsonOut(['independent_cities' => $rows]);
}

if ($action === 'lgus') {
    $provinceId = isset($_GET['province_id']) ? intval($_GET['province_id']) : 0;
    if ($provinceId <= 0) jsonOut(['lgus' => []]);

    $stmt = $conn->prepare("
        SELECT id, name, lgu_type, classification
        FROM ph_lgus
        WHERE region_id = ? AND province_id = ?
        ORDER BY name
    ");
    $stmt->bind_param("ii", $regionId, $provinceId);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    $stmt->close();
    jsonOut(['lgus' => $rows]);
}

if ($action === 'districts') {
    $lguId = isset($_GET['lgu_id']) ? intval($_GET['lgu_id']) : 0;
    if ($lguId <= 0) jsonOut(['districts' => []]);

    $stmt = $conn->prepare("SELECT name FROM ph_lgu_districts WHERE lgu_id = ? ORDER BY sort_order, name");
    $stmt->bind_param("i", $lguId);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r['name'];
    $stmt->close();
    jsonOut(['districts' => $rows]);
}

if ($action === 'barangays') {
    $lguId = isset($_GET['lgu_id']) ? intval($_GET['lgu_id']) : 0;
    if ($lguId <= 0) jsonOut(['barangays' => []]);

    $stmt = $conn->prepare("SELECT id, name FROM ph_barangays WHERE lgu_id = ? ORDER BY name");
    $stmt->bind_param("i", $lguId);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    $stmt->close();

    // If empty, auto-import once from PSGC API and re-query
    if (count($rows) === 0) {
        tryAutoImportBarangays($conn, $regionId, $lguId);
        $stmt = $conn->prepare("SELECT id, name FROM ph_barangays WHERE lgu_id = ? ORDER BY name");
        $stmt->bind_param("i", $lguId);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($r = $res->fetch_assoc()) $rows[] = $r;
        $stmt->close();
    }

    jsonOut(['barangays' => $rows]);
}

jsonOut(['error' => 'Unknown action'], 400);


