<?php
/**
 * Quick check: ensure Region IX has only one independent city row per name.
 *
 * Usage:
 *   C:\xampp\php\php.exe scripts/check_independent_city_dupes.php
 */

require_once __DIR__ . '/../config/database.php';

$conn = getDBConnection();

$regionRes = $conn->query("SELECT id FROM ph_regions WHERE code='R09' LIMIT 1");
$regionId = (int)($regionRes ? ($regionRes->fetch_assoc()['id'] ?? 0) : 0);
if ($regionId <= 0) {
    echo "Region R09 not found.\n";
    exit(1);
}

$res = $conn->query("
    SELECT name, COUNT(*) AS c
    FROM ph_lgus
    WHERE region_id = {$regionId} AND lgu_type = 'independent_city'
    GROUP BY name
    ORDER BY name
");

while ($row = $res->fetch_assoc()) {
    echo $row['name'] . ': ' . $row['c'] . PHP_EOL;
}


