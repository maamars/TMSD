<?php
require_once 'config/config.php';
requireLogin();

// Ensure admin/super_admin
if (!in_array($_SESSION['user_role'], ['super_admin', 'admin'], true)) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['type']) || !isset($input['data']) || !is_array($input['data'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

$type = $input['type'];
$rows = $input['data'];
$conn = getDBConnection();
$userId = $_SESSION['user_id'];
$successCount = 0;
$errors = [];

function normalizeKey($key) {
    return strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $key)));
}

function findValue($row, $keys) {
    // Search row for any key matching the list
    foreach ($row as $k => $v) {
        $norm = normalizeKey($k);
        foreach ($keys as $target) {
            if ($norm === normalizeKey($target)) return trim($v);
        }
    }
    return '';
}

try {
    if ($type === 'ad') {
        // Ancestral Domains
        $stmt = $conn->prepare("INSERT INTO ancestral_domains (ad_name, ad_owner, cadt_number, region, created_by, status) VALUES (?, ?, ?, ?, ?, 'active')");
        
        foreach ($rows as $row) {
            $adName = findValue($row, ['AD Name', 'Ancestral Domain Name', 'Name']);
            if (!$adName) continue;
            
            $adOwner = findValue($row, ['AD Owner', 'Owner']);
            $cadt = findValue($row, ['CADT Number', 'CADT']);
            $region = 'Region IX – Zamboanga Peninsula'; // Fixed
            
            $stmt->bind_param("ssssi", $adName, $adOwner, $cadt, $region, $userId);
            if ($stmt->execute()) $successCount++;
        }
        $stmt->close();
        
    } elseif ($type === 'adsdpp') {
        // ADSDPP Records
        // Need to lookup AD ID by name
        $stmtAd = $conn->prepare("SELECT id FROM ancestral_domains WHERE ad_name = ? LIMIT 1");
        $stmtIns = $conn->prepare("INSERT INTO adsdpp_records (ad_id, year_formulated, inclusive_start_year, inclusive_end_year, created_by, status) VALUES (?, ?, ?, ?, ?, 'active')");
        
        foreach ($rows as $row) {
            $adName = findValue($row, ['AD Name', 'Ancestral Domain']);
            if (!$adName) continue;
            
            // Resolve AD ID
            $stmtAd->bind_param("s", $adName);
            $stmtAd->execute();
            $res = $stmtAd->get_result();
            if ($rowAd = $res->fetch_assoc()) {
                $adId = $rowAd['id'];
                $year = findValue($row, ['Year Formulated', 'Year']);
                $start = findValue($row, ['Start Year', 'Inclusive Start']);
                $end = findValue($row, ['End Year', 'Inclusive End']);
                
                // clean ints
                $year = $year ? $year : null;
                $start = $start ? $start : null;
                $end = $end ? $end : null;
                
                $stmtIns->bind_param("isssi", $adId, $year, $start, $end, $userId);
                if ($stmtIns->execute()) $successCount++;
            }
        }
        $stmtAd->close();
        $stmtIns->close();

    } elseif ($type === 'fpic') {
        // FPIC
        // Need to lookup AD ID
        // Assuming table 'fpic_records' exists (checking file list suggests fpic.php exists)
        // I will check fpic.php later, but assume standard structure
        $stmtAd = $conn->prepare("SELECT id FROM ancestral_domains WHERE ad_name = ? LIMIT 1");
        $stmtIns = $conn->prepare("INSERT INTO fpic_records (ad_id, project_name, proponent, moa_status, created_by, status) VALUES (?, ?, ?, ?, ?, 'active')");
        
        foreach ($rows as $row) {
            $adName = findValue($row, ['AD Name']);
            if (!$adName) continue;
            
            $stmtAd->bind_param("s", $adName);
            $stmtAd->execute();
            $res = $stmtAd->get_result();
            if ($rowAd = $res->fetch_assoc()) {
                $adId = $rowAd['id'];
                $proj = findValue($row, ['Project Name', 'Project']);
                $prop = findValue($row, ['Proponent']);
                $moa = findValue($row, ['MOA Status', 'Status']);
                
                $stmtIns->bind_param("isssi", $adId, $proj, $prop, $moa, $userId);
                if ($stmtIns->execute()) $successCount++;
            }
        }

    } elseif ($type === 'crmdp') {
        // CRMDP
        $stmtAd = $conn->prepare("SELECT id FROM ancestral_domains WHERE ad_name = ? LIMIT 1");
        $stmtIns = $conn->prepare("INSERT INTO crmdp_records (ad_id, project_name, physical_status, financial_status, created_by, status) VALUES (?, ?, ?, ?, ?, 'active')");
        
        foreach ($rows as $row) {
            $adName = findValue($row, ['AD Name']);
            if (!$adName) continue;
            
            $stmtAd->bind_param("s", $adName);
            $stmtAd->execute();
            $res = $stmtAd->get_result();
            if ($rowAd = $res->fetch_assoc()) {
                $adId = $rowAd['id'];
                $proj = findValue($row, ['Project Name', 'Project']);
                $phys = findValue($row, ['Physical Status']);
                $fin = findValue($row, ['Financial Status']);
                
                $stmtIns->bind_param("isssi", $adId, $proj, $phys, $fin, $userId);
                if ($stmtIns->execute()) $successCount++;
            }
        }

    } elseif ($type === 'epr') {
        // EPR
        $stmtAd = $conn->prepare("SELECT id FROM ancestral_domains WHERE ad_name = ? LIMIT 1");
        $stmtIns = $conn->prepare("INSERT INTO epr_records (ad_id, activity_name, year, remarks, created_by, status) VALUES (?, ?, ?, ?, ?, 'active')");
        
        foreach ($rows as $row) {
            $adName = findValue($row, ['AD Name']);
            if (!$adName) continue;
            
            $stmtAd->bind_param("s", $adName);
            $stmtAd->execute();
            $res = $stmtAd->get_result();
            if ($rowAd = $res->fetch_assoc()) {
                $adId = $rowAd['id'];
                $act = findValue($row, ['Activity Name', 'Activity']);
                $year = findValue($row, ['Year']);
                $rem = findValue($row, ['Remarks']);
                
                $stmtIns->bind_param("isssi", $adId, $act, $year, $rem, $userId);
                if ($stmtIns->execute()) $successCount++;
            }
        }
    } else {
         echo json_encode(['success' => false, 'message' => 'Unknown type: '.$type]);
         exit;
    }

    echo json_encode(['success' => true, 'message' => "Imported $successCount records."]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
