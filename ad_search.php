<?php
require_once 'config/config.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$conn = getDBConnection();

$q = sanitizeInput($_GET['q'] ?? '');
$limit = isset($_GET['limit']) ? max(10, min(100, intval($_GET['limit']))) : 10;
$app = sanitizeInput($_GET['app'] ?? '');

$appWhere = '';
if ($app === 'for_processing') {
    $appWhere = " AND LOWER(application_status) LIKE '%for processing%'";
} elseif ($app === 'on_process') {
    $appWhere = " AND LOWER(application_status) LIKE '%on process%'";
} elseif ($app === 'no_status') {
    $appWhere = " AND (application_status IS NULL OR TRIM(application_status)='')";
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

ob_start();
if ($domains && $domains->num_rows > 0) {
    while ($d = $domains->fetch_assoc()) {
        $qsOpen = http_build_query([
            'q' => $q,
            'limit' => $limit,
            'app' => $app,
            'view' => $d['id'],
        ]);
        ?>
        <tr>
            <td>
                <div class="fw-semibold"><?php echo htmlspecialchars($d['ad_name']); ?></div>
                <div class="text-muted" style="font-size:0.95rem;">
                    <?php echo htmlspecialchars(trim(($d['municipality'] ?? '') . ' ' . ($d['province'] ?? '') . ' ' . ($d['region'] ?? ''))); ?>
                </div>
            </td>
            <td><?php echo $d['population'] !== null ? number_format((int)$d['population']) : '—'; ?></td>
            <td><?php echo $d['land_area_ha'] !== null ? number_format((float)$d['land_area_ha'], 2) : '—'; ?></td>
            <td><?php echo date('M d, Y h:i A', strtotime($d['created_at'])); ?></td>
            <td class="text-end">
                <a class="btn btn-sm btn-outline-primary" href="ad.php?<?php echo $qsOpen; ?>#adList">View</a>
            </td>
        </tr>
        <?php
    }
} else {
    ?>
    <tr>
        <td colspan="5" class="text-center text-muted">No ancestral domains found.</td>
    </tr>
    <?php
}
$html = ob_get_clean();

echo json_encode(['html' => $html], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);


