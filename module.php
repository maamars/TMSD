<?php
require_once 'config/config.php';
requireLogin();

$m = $_GET['m'] ?? 'module';
$item = $_GET['item'] ?? null;
$map = [
    'self-governance' => 'Rights to Self-Governance and Empowerment',
    'social-justice' => 'Rights to Social Justice and Human Rights',
    'cultural-integrity' => 'Rights to Cultural Integrity',
    'reports' => 'Reports',
    'proponents' => 'Proponents (FPIC)',
];

$itemMap = [
    'ips' => 'IPS',
    'ipo' => 'IPO',
    'coc' => 'COC',
    'tribal-barangay' => 'Tribal Barangay',
    'ipmr' => 'IPMR',
];

$pageTitle = $map[$m] ?? 'Module';
if ($item && isset($itemMap[$item])) {
    $pageTitle = $itemMap[$item] . ' - ' . ($map[$m] ?? 'Module');
}
require_once 'includes/header.php';
?>

<div class="container-fluid">
    <h2 class="mb-4"><i class="bi bi-grid"></i> <?php echo htmlspecialchars($pageTitle); ?></h2>

    <div class="card">
        <div class="card-header border-bottom">
            Coming soon
        </div>
        <div class="card-body">
            <p class="mb-0 text-muted">
                <?php if ($item && isset($itemMap[$item])): ?>
                    The <?php echo htmlspecialchars($itemMap[$item]); ?> module is currently under development and will be available soon.
                <?php else: ?>
                    This section is prepared in the sidebar layout. Next step is to connect it to real data and pages.
                <?php endif; ?>
            </p>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>


