<?php
/**
 * Build COMPLETE administrative hierarchy for Region IX (PSGC official):
 * Region → Province → City/Municipality → Barangay
 *
 * Coverage:
 * - Provinces: Zamboanga del Norte, Zamboanga del Sur, Zamboanga Sibugay, Sulu
 * - Independent city (HUC): Zamboanga City (not under any province)
 *
 * Outputs:
 * - data/region_ix_hierarchy.json (nested, import-ready)
 * - data/region_ix_hierarchy.txt  (tree format)
 *
 * Usage (Windows / XAMPP):
 *   C:\xampp\php\php.exe scripts/build_region_ix_hierarchy.php
 */

declare(strict_types=1);

function psgc(string $path): array {
    $base = 'https://psgc.gitlab.io/api/';
    $url = $base . ltrim($path, '/');

    $ctx = stream_context_create([
        'http' => [
            'timeout' => 45,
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
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_USERAGENT => 'TMSD-System',
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
    }

    if (!is_string($raw) || $raw === '') {
        throw new RuntimeException("Failed to fetch: {$url}");
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        throw new RuntimeException("Invalid JSON from: {$url}");
    }
    return $decoded;
}

function normalizeProvince(string $name): string {
    $name = trim($name);
    $map = [
        'Zamboanga Del Norte' => 'Zamboanga del Norte',
        'Zamboanga Del Sur' => 'Zamboanga del Sur',
        'Zamboanga Sibugay' => 'Zamboanga Sibugay',
        'Sulu' => 'Sulu',
    ];
    return $map[$name] ?? $name;
}

function normalizeLgu(string $name): string {
    $name = trim($name);
    if (stripos($name, 'City of ') === 0) {
        $core = trim(substr($name, strlen('City of ')));
        $name = $core . ' City';
    }

    $fix = [
        'Pres. Manuel a. Roxas' => 'President Manuel A. Roxas',
        'Sergio osmeña Sr.' => 'Sergio Osmeña Sr.',
        'Bacungan' => 'Leon B. Postigo',
        'City of Zamboanga' => 'Zamboanga City',
    ];
    return $fix[$name] ?? $name;
}

function treeLine(int $depth, string $label): string {
    if ($depth <= 0) return $label;
    return str_repeat('   ', $depth - 1) . "└─ " . $label;
}

$psgcRegionCode = '090000000';     // Region IX in PSGC
$psgcZamboCityCode = '097332000';  // City of Zamboanga (HUC) in PSGC
$psgcSuluProvinceCode = '156600000'; // Sulu province in PSGC (currently under BARMM in PSGC)

$outJson = __DIR__ . '/../data/region_ix_hierarchy.json';
$outTxt  = __DIR__ . '/../data/region_ix_hierarchy.txt';

$region = psgc("regions/{$psgcRegionCode}/");

$allProvinces = psgc("regions/{$psgcRegionCode}/provinces/");
$wantedProvinceCodes = [];
foreach ($allProvinces as $p) {
    $pname = normalizeProvince((string)($p['name'] ?? ''));
    if (in_array($pname, ['Zamboanga del Norte', 'Zamboanga del Sur', 'Zamboanga Sibugay'], true)) {
        $wantedProvinceCodes[] = (string)($p['code'] ?? '');
    }
}
$wantedProvinceCodes = array_values(array_filter($wantedProvinceCodes, fn($c) => $c !== ''));
sort($wantedProvinceCodes);

$hierarchy = [
    'region' => [
        'psgc_code' => (string)($region['code'] ?? $psgcRegionCode),
        'name' => 'Region IX – Zamboanga Peninsula',
    ],
    'provinces' => [],
    'independent_cities' => [],
];

foreach ($wantedProvinceCodes as $provCode) {
    $prov = psgc("provinces/{$provCode}/");
    $provName = normalizeProvince((string)($prov['name'] ?? ''));

    $cities = psgc("provinces/{$provCode}/cities/");
    $municipalities = psgc("provinces/{$provCode}/municipalities/");

    $lguNodes = [];

    foreach ($cities as $c) {
        $code = (string)($c['code'] ?? '');
        if ($code === '') continue;
        // PSGC sometimes lists "City of Zamboanga" under Zamboanga del Sur; treat as HUC (independent) and list separately.
        if ($code === $psgcZamboCityCode) continue;
        $name = normalizeLgu((string)($c['name'] ?? ''));
        if ($name === 'Zamboanga City') continue;
        $barangays = psgc("cities/{$code}/barangays/");
        $bList = [];
        foreach ($barangays as $b) {
            $bName = (string)($b['name'] ?? '');
            if ($bName !== '') $bList[] = $bName;
        }
        sort($bList, SORT_NATURAL | SORT_FLAG_CASE);
        $lguNodes[] = [
            'psgc_code' => $code,
            'name' => $name,
            'type' => 'city',
            'barangays' => $bList,
        ];
    }

    foreach ($municipalities as $m) {
        $code = (string)($m['code'] ?? '');
        if ($code === '') continue;
        $name = normalizeLgu((string)($m['name'] ?? ''));
        $barangays = psgc("municipalities/{$code}/barangays/");
        $bList = [];
        foreach ($barangays as $b) {
            $bName = (string)($b['name'] ?? '');
            if ($bName !== '') $bList[] = $bName;
        }
        sort($bList, SORT_NATURAL | SORT_FLAG_CASE);
        $lguNodes[] = [
            'psgc_code' => $code,
            'name' => $name,
            'type' => 'municipality',
            'barangays' => $bList,
        ];
    }

    usort($lguNodes, fn($a, $b) => strcasecmp($a['name'], $b['name']));

    $hierarchy['provinces'][] = [
        'psgc_code' => (string)($prov['code'] ?? $provCode),
        'name' => $provName,
        'lgus' => $lguNodes,
    ];
}

// Add Sulu as the 4th province for this system, even though PSGC currently lists it under BARMM.
try {
    $provCode = $psgcSuluProvinceCode;
    $prov = psgc("provinces/{$provCode}/");
    $provName = normalizeProvince((string)($prov['name'] ?? 'Sulu'));

    $municipalities = psgc("provinces/{$provCode}/municipalities/");
    $lguNodes = [];
    foreach ($municipalities as $m) {
        $code = (string)($m['code'] ?? '');
        if ($code === '') continue;
        $name = normalizeLgu((string)($m['name'] ?? ''));
        $barangays = psgc("municipalities/{$code}/barangays/");
        $bList = [];
        foreach ($barangays as $b) {
            $bName = (string)($b['name'] ?? '');
            if ($bName !== '') $bList[] = $bName;
        }
        sort($bList, SORT_NATURAL | SORT_FLAG_CASE);
        $lguNodes[] = [
            'psgc_code' => $code,
            'name' => $name,
            'type' => 'municipality',
            'barangays' => $bList,
        ];
    }
    usort($lguNodes, fn($a, $b) => strcasecmp($a['name'], $b['name']));

    $hierarchy['provinces'][] = [
        'psgc_code' => (string)($prov['code'] ?? $provCode),
        'name' => $provName,
        'lgus' => $lguNodes,
    ];
} catch (Throwable $e) {
    // If PSGC is unreachable, keep output for the other provinces.
}

// Independent city (HUC): Zamboanga City
try {
    $zamboCity = psgc("cities/{$psgcZamboCityCode}/");
    $barangays = psgc("cities/{$psgcZamboCityCode}/barangays/");
    $bList = [];
    foreach ($barangays as $b) {
        $bName = (string)($b['name'] ?? '');
        if ($bName !== '') $bList[] = $bName;
    }
    sort($bList, SORT_NATURAL | SORT_FLAG_CASE);
    $hierarchy['independent_cities'][] = [
        'psgc_code' => (string)($zamboCity['code'] ?? $psgcZamboCityCode),
        'name' => 'Zamboanga City',
        'type' => 'independent_city',
        'barangays' => $bList,
    ];
} catch (Throwable $e) {
    // Keep province hierarchy intact if PSGC changes.
}

$json = json_encode($hierarchy, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if (!is_string($json)) {
    throw new RuntimeException('Failed to encode JSON');
}
file_put_contents($outJson, $json);

$lines = [];
$lines[] = 'Region IX – Zamboanga Peninsula';
foreach ($hierarchy['provinces'] as $prov) {
    $lines[] = treeLine(1, $prov['name']);
    foreach ($prov['lgus'] as $lgu) {
        $lines[] = treeLine(2, $lgu['name']);
        foreach ($lgu['barangays'] as $b) {
            $lines[] = treeLine(3, $b);
        }
    }
}
foreach ($hierarchy['independent_cities'] as $city) {
    $lines[] = treeLine(1, $city['name'] . ' (Highly Urbanized City)');
    foreach ($city['barangays'] as $b) {
        $lines[] = treeLine(2, $b);
    }
}
file_put_contents($outTxt, implode(PHP_EOL, $lines) . PHP_EOL);

echo "Wrote:\n- {$outJson}\n- {$outTxt}\n";


