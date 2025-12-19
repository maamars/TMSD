<?php
/**
 * Import barangays from data/region_ix_hierarchy.json into ph_barangays.
 *
 * This makes the Barangay dropdown work offline (no PSGC calls needed at runtime).
 *
 * Usage:
 *   C:\xampp\php\php.exe scripts/import_region_ix_barangays_to_db.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function fail(string $msg, int $code = 1): void {
    fwrite(STDERR, $msg . PHP_EOL);
    exit($code);
}

$jsonPath = __DIR__ . '/../data/region_ix_hierarchy.json';
if (!file_exists($jsonPath)) {
    fail("Missing file: {$jsonPath}");
}

$raw = file_get_contents($jsonPath);
if (!is_string($raw) || $raw === '') {
    fail("Failed reading: {$jsonPath}");
}

$data = json_decode($raw, true);
if (!is_array($data)) {
    fail("Invalid JSON: {$jsonPath}");
}

$conn = getDBConnection();

// Resolve Region IX in DB (ph_regions.code = R09 from our schema)
$regionRes = $conn->query("SELECT id FROM ph_regions WHERE code='R09' LIMIT 1");
$regionId = (int)($regionRes ? ($regionRes->fetch_assoc()['id'] ?? 0) : 0);
if ($regionId <= 0) {
    fail("Region dataset not initialized in DB (missing ph_regions.code='R09'). Run the app once to auto-create tables.");
}

// Province ids by name
$provIdByName = [];
$stmt = $conn->prepare("SELECT id, name FROM ph_provinces WHERE region_id = ?");
$stmt->bind_param("i", $regionId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $provIdByName[$row['name']] = (int)$row['id'];
}
$stmt->close();

$selLgu = $conn->prepare("SELECT id FROM ph_lgus WHERE region_id = ? AND province_id = ? AND name = ? LIMIT 1");
$selCity = $conn->prepare("SELECT id FROM ph_lgus WHERE region_id = ? AND lgu_type='independent_city' AND name = ? LIMIT 1");
$insB = $conn->prepare("INSERT IGNORE INTO ph_barangays (lgu_id, name) VALUES (?, ?)");

$inserted = 0;
$missingLgus = 0;
$missingNames = [];

// Provinces → LGUs → Barangays
foreach (($data['provinces'] ?? []) as $prov) {
    $provName = (string)($prov['name'] ?? '');
    if ($provName === '') continue;
    $provId = $provIdByName[$provName] ?? 0;
    if ($provId <= 0) continue;

    foreach (($prov['lgus'] ?? []) as $lgu) {
        $lguName = (string)($lgu['name'] ?? '');
        if ($lguName === '') continue;

        $lguId = 0;
        $selLgu->bind_param("iis", $regionId, $provId, $lguName);
        $selLgu->execute();
        $r = $selLgu->get_result();
        if ($row = $r->fetch_assoc()) $lguId = (int)$row['id'];

        if ($lguId <= 0) {
            $missingLgus++;
            $missingNames[] = "{$provName} → {$lguName}";
            continue;
        }

        foreach (($lgu['barangays'] ?? []) as $b) {
            $bName = (string)$b;
            if ($bName === '') continue;
            $insB->bind_param("is", $lguId, $bName);
            $insB->execute();
            $inserted += (int)$insB->affected_rows;
        }
    }
}

// Independent cities (Zamboanga City) → Barangays
foreach (($data['independent_cities'] ?? []) as $city) {
    $cityName = (string)($city['name'] ?? '');
    if ($cityName === '') continue;

    $cityId = 0;
    $selCity->bind_param("is", $regionId, $cityName);
    $selCity->execute();
    $r = $selCity->get_result();
    if ($row = $r->fetch_assoc()) $cityId = (int)$row['id'];

    if ($cityId <= 0) {
        $missingLgus++;
        $missingNames[] = "Independent City → {$cityName}";
        continue;
    }

    foreach (($city['barangays'] ?? []) as $b) {
        $bName = (string)$b;
        if ($bName === '') continue;
        $insB->bind_param("is", $cityId, $bName);
        $insB->execute();
        $inserted += (int)$insB->affected_rows;
    }
}

$selLgu->close();
$selCity->close();
$insB->close();

echo "Imported barangays.\n";
echo "Inserted: {$inserted}\n";
echo "LGUs not found (skipped): {$missingLgus}\n";
if ($missingLgus > 0) {
    $missingNames = array_values(array_unique($missingNames));
    sort($missingNames, SORT_NATURAL | SORT_FLAG_CASE);
    echo "Missing LGU names:\n";
    foreach ($missingNames as $n) {
        echo "- {$n}\n";
    }
}


